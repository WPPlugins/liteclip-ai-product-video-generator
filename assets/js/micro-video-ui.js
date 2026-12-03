/* Generate screen and background work for micro videos. */
(function ($) {
	'use strict';

	var cfg = window.AIPVG_MICRO, engine = window.AIPVGMicro;
	if (!cfg || !engine) { return; }

	var prefix = 'aipvg_micro_';
	var i18n = cfg.i18n;
	var sample = null, previewData = null, selected = null, stopPreview = null, working = false;

	function say(format) {
		var args = Array.prototype.slice.call(arguments, 1), index = 0;
		return String(format).replace(/%(\d\$)?[ds]|%%/g, function (m, pos) {
			if ('%%' === m) { return '%'; }
			return pos ? args[parseInt(pos, 10) - 1] : args[index++];
		});
	}

	function pretty(bytes) {
		if (bytes >= 1048576) { return (bytes / 1048576).toFixed(1) + ' MB'; }
		return Math.round(bytes / 1024) + ' KB';
	}

	function post(action, data) {
		return $.post(AIPVG.ajax_url, $.extend({ action: prefix + action, nonce: AIPVG.nonce }, data)).then(function (resp) {
			if (resp && resp.success) { return resp.data; }
			return $.Deferred().reject(new Error((resp && resp.data && resp.data.message) || i18n.failed)).promise();
		}, function (xhr) {
			var message = xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
			return $.Deferred().reject(new Error(message || i18n.failed)).promise();
		});
	}

	function upload(action, blob, fields) {
		var form = new FormData();
		form.append('action', prefix + action);
		form.append('nonce', AIPVG.nonce);
		Object.keys(fields).forEach(function (key) { form.append(key, fields[key]); });
		form.append('video', blob, 'video.mp4');
		return fetch(AIPVG.ajax_url, { method: 'POST', body: form, credentials: 'same-origin' }).then(function (r) {
			return r.json().catch(function () {
				throw new Error(i18n.failed + ' (HTTP ' + r.status + ')');
			});
		}).then(function (resp) {
			if (resp && resp.success) { return resp.data; }
			throw new Error((resp && resp.data && resp.data.message) || i18n.failed);
		});
	}

	function templateById(id) {
		for (var k = 0; k < cfg.templates.length; k++) {
			if (cfg.templates[k].id === id) { return cfg.templates[k]; }
		}
		return null;
	}

	function makeProduct(id) {
		return Promise.resolve(post('product', { product_id: id })).then(function (data) { return engine.prepare(data); });
	}

	function make(product, template, options, onProgress) {
		return engine.render(template, product, options, onProgress).then(function (out) {
			return upload('save', out.blob, { product_id: product.id, template: template.id });
		});
	}

	// A drawn stand-in, so the gallery shows something before a product is picked.
	function sampleData() {
		if (sample) { return Promise.resolve(sample); }
		var pics = [['#f6d365', '#fda085'], ['#a1c4fd', '#c2e9fb'], ['#d4fc79', '#96e6a1']].map(function (colors, i) {
			var c = document.createElement('canvas');
			c.width = c.height = 600;
			var x = c.getContext('2d'), g = x.createLinearGradient(0, 0, 600, 600);
			g.addColorStop(0, '#ffffff');
			g.addColorStop(1, '#eef1f4');
			x.fillStyle = g;
			x.fillRect(0, 0, 600, 600);
			g = x.createLinearGradient(160, 120, 440, 480);
			g.addColorStop(0, colors[0]);
			g.addColorStop(1, colors[1]);
			x.fillStyle = g;
			x.beginPath();
			if (0 === i) {
				x.moveTo(300, 110);
				x.lineTo(470, 300);
				x.lineTo(300, 490);
				x.lineTo(130, 300);
			} else if (1 === i) {
				x.arc(300, 300, 190, 0, Math.PI * 2);
			} else {
				x.rect(135, 135, 330, 330);
			}
			x.fill();
			return c;
		});
		sample = {
			name: cfg.sample.name,
			price: cfg.sample.price,
			cta: cfg.sample.cta,
			pics: pics
		};
		return Promise.resolve(sample);
	}

	$(function () {
		runBackgroundWork();
		bindLighter();
		var $studio = $('#aipvg-studio');
		var $wrap = $('.aipvg-wrap').first();
		var $modes = $('input[name="aipvg_mode"]');
		if (!$modes.length) { return; }

		function mode() { return $modes.filter(':checked').val() || 'template'; }
		window.AIPVGMicroUI = { mode: mode };
		function applyMode() { $wrap.attr('data-aipvg-mode', mode()); }
		$modes.on('change', function () { applyMode(); paintAll(); playSelected(); });
		applyMode();
		if (!$studio.length) { return; }

		var $grid = $('#aipvg-template-grid'), $status = $('#aipvg-micro-status'), $result = $('#aipvg-micro-result'), $log = $('#aipvg-micro-log');
		var $progress = $('#aipvg-micro-progress'), $bar = $progress.find('.aipvg-progress__bar'), $go = $('#aipvg-micro-go');
		var preview = document.getElementById('aipvg-micro-preview');

		function options() {
			return {
				duration: cfg.defaults.duration,
				quality: $('#aipvg-micro-quality').val(),
				shape: $('#aipvg-micro-shape').val(),
				name: $('#aipvg-micro-name').is(':checked'),
				price: $('#aipvg-micro-price').is(':checked'),
				badge: $('#aipvg-micro-badge').is(':checked'),
				outro: $('#aipvg-micro-outro').is(':checked')
			};
		}

		function setStatus(message, kind) {
			$status.removeClass('is-success is-error');
			if (kind) { $status.addClass('is-' + kind); }
			$status.text(message || '');
		}

		function setProgress(q) {
			$progress.prop('hidden', q === null);
			$bar.css('width', q === null ? 0 : Math.round(q * 100) + '%');
		}

		function updateEstimate() {
			var o = options(), q = engine.QUALITY[o.quality];
			// Measured renders land at about 60-90% of the bitrate budget.
			$('#aipvg-micro-estimate').text(say(i18n.estimate, pretty(q.kbps * 125 * o.duration * 0.8)));
		}

		// Tiles are painted a few at a time, so opening the page never freezes it.
		var paintRun = 0;
		function paintAll() {
			var run = ++paintRun, tiles = $grid.children('.aipvg-template').toArray(), o = options(), data = previewData || sample;
			if (!data || 'template' !== mode()) { return; }
			var next = function () {
				if (run !== paintRun) { return; }
				tiles.splice(0, 4).forEach(function (tile) {
					engine.frame($(tile).find('canvas')[0], templateById($(tile).data('id')), data, o);
				});
				if (tiles.length) { engine.breathe().then(next); }
			};
			next();
		}

		function playSelected() {
			if (stopPreview) { stopPreview(); stopPreview = null; }
			var data = previewData || sample;
			if (!data || !selected || 'template' !== mode()) { return; }
			stopPreview = engine.animate(preview, selected, data, options());
		}

		function selectTemplate(id) {
			selected = templateById(id) || cfg.templates[0];
			$grid.children().removeClass('is-selected').attr('aria-pressed', 'false');
			$grid.children('[data-id="' + selected.id + '"]').addClass('is-selected').attr('aria-pressed', 'true');
			playSelected();
		}

		// Gallery.
		var $cats = $('#aipvg-template-cats');
		$('<button type="button" class="aipvg-chip is-active" data-cat="" />').text(i18n.all_cat + ' (' + cfg.templates.length + ')').appendTo($cats);
		Object.keys(cfg.categories).forEach(function (cat) {
			var count = cfg.templates.filter(function (t) { return t.cat === cat; }).length;
			if (count) { $('<button type="button" class="aipvg-chip" />').attr('data-cat', cat).text(cfg.categories[cat] + ' (' + count + ')').appendTo($cats); }
		});
		cfg.templates.forEach(function (t) {
			var $tile = $('<button type="button" class="aipvg-template" aria-pressed="false" />').attr({ 'data-id': t.id, 'data-cat': t.cat, title: t.name });
			$('<canvas width="196" height="196" />').appendTo($tile);
			$('<span class="aipvg-template__name" />').text(t.name).appendTo($tile);
			$grid.append($tile);
		});
		$cats.on('click', '.aipvg-chip', function () {
			var cat = $(this).attr('data-cat');
			$cats.children().removeClass('is-active');
			$(this).addClass('is-active');
			$grid.children().each(function () {
				this.hidden = !!cat && this.getAttribute('data-cat') !== cat;
			});
		});
		$grid.on('click', '.aipvg-template', function () { selectTemplate($(this).data('id')); });
		// Hovering a tile plays it.
		var stopHover = null;
		$grid.on('mouseenter', '.aipvg-template', function () {
			var data = previewData || sample;
			if (stopHover) { stopHover(); }
			if (data) { stopHover = engine.animate($(this).find('canvas')[0], templateById($(this).data('id')), data, options()); }
		}).on('mouseleave', '.aipvg-template', function () {
			if (stopHover) { stopHover(); stopHover = null; }
			var data = previewData || sample;
			if (data) { engine.frame($(this).find('canvas')[0], templateById($(this).data('id')), data, options()); }
		});

		$('#aipvg-micro-quality, #aipvg-micro-shape, #aipvg-micro-name, #aipvg-micro-price, #aipvg-micro-badge, #aipvg-micro-outro').on('change', function () {
			updateEstimate();
			paintAll();
			playSelected();
		});

		// Show the chosen product in the previews.
		var previewRequest = 0;
		function showProduct(id) {
			var request = ++previewRequest;
			if (!id) { previewData = null; paintAll(); playSelected(); return; }
			setStatus(i18n.loading, '');
			makeProduct(id).then(function (data) {
				if (request !== previewRequest) { return; }
				previewData = data;
				setStatus('', '');
				paintAll();
				playSelected();
			}).catch(function (e) {
				if (request === previewRequest) { setStatus(e.message, 'error'); }
			});
		}
		var $productId = $('#aipvg-product-id');
		var lastProduct = $productId.val();
		setInterval(function () {
			if ($productId.val() !== lastProduct) {
				lastProduct = $productId.val();
				showProduct(parseInt(lastProduct, 10) || 0);
			}
		}, 300);

		function setWorking(on) {
			if (on !== working) { busy(on); }
			working = on;
			$go.prop('disabled', on);
		}

		function makeSingle() {
			var id = parseInt($productId.val(), 10) || 0;
			if (!id) { setStatus(i18n.pick_product, 'error'); return; }
			var o = options();
			setWorking(true);
			$result.empty();
			$log.empty();
			setProgress(0);
			setStatus(i18n.loading, '');
			makeProduct(id).then(function (product) {
				return make(product, selected, o, function (q) {
					setProgress(q);
					setStatus(say(i18n.rendering, Math.round(q * 100)), '');
				});
			}).then(function (saved) {
				setProgress(null);
				setStatus(say(i18n.done, saved.size), 'success');
				$('<video controls muted loop playsinline />').attr('src', saved.url).appendTo($result);
				$('<a target="_blank" rel="noopener" class="aipvg-button aipvg-button--small" />').attr('href', saved.product_url).text(i18n.view_product).appendTo($result);
			}).catch(function (e) {
				setProgress(null);
				setStatus(e && e.message && 'unsupported' !== e.message ? e.message : i18n.unsupported, 'error');
			}).then(function () {
				setWorking(false);
			});
		}

		$go.on('click', function () {
			if (working || !selected) { return; }
			makeSingle();
		});

		// Enter in a product box should not do anything surprising.
		$('#aipvg-generate-form').on('submit', function (e) { if ('template' === mode()) { e.preventDefault(); } });

		engine.supported().then(function (ok) {
			if (!ok) {
				$('#aipvg-micro-unsupported').prop('hidden', false).find('p').text(i18n.unsupported);
				$go.prop('disabled', true);
			}
		});

		updateEstimate();
		var firstId = templateById(cfg.defaults.template) ? cfg.defaults.template : (cfg.templates[0] && cfg.templates[0].id);
		sampleData().then(function () {
			selectTemplate(firstId);
			paintAll();
			var preselected = parseInt($productId.val(), 10) || 0;
			if (preselected) { showProduct(preselected); }
		});
	});

	function floating(message) {
		var $bar = $('.aipvg-micro-bar');
		if (!$bar.length) { $bar = $('<div class="aipvg-micro-bar" role="status" />').appendTo('body'); }
		$bar.text(message);
		return $bar;
	}

	// Anything in progress here is lost if the tab closes, so say so and ask before leaving.
	var busyCount = 0;
	function busy(on) {
		busyCount = Math.max(0, busyCount + (on ? 1 : -1));
		$('body').toggleClass('aipvg-is-busy', busyCount > 0);
	}
	window.addEventListener('beforeunload', function (e) {
		if (busyCount > 0) {
			e.preventDefault();
			e.returnValue = i18n.leave;
		}
	});

	// Videos from the AI service are made lighter here, on whichever plugin screen is open.
	function runBackgroundWork() {
		if (!$('.aipvg-wrap').length) { return; }
		Promise.resolve(post('pending', {})).then(function (work) {
			var total = work.light.length;
			if (!total) { return null; }
			return engine.supported().then(function (ok) {
				if (!ok) { return null; }
				var $bar = floating(say(i18n.waiting, total)).addClass('is-busy');
				busy(true);
				var chain = Promise.resolve();
				work.light.forEach(function (job) {
					chain = chain.then(function () {
						return engine.lighten(job.url, work.quality).then(function (out) {
							return upload('light_save', out.blob, { video_id: job.video_id });
						});
					}).catch(function () { return null; });
				});
				return chain.then(function () {
					busy(false);
					$bar.removeClass('is-busy').text(i18n.waiting_done + ' ');
					$('<a href="#" />').text(i18n.refresh).on('click', function (e) {
						e.preventDefault();
						window.location.reload();
					}).appendTo($bar);
				});
			});
		}).catch(function () { return null; });
	}

	function bindLighter() {
		$(document).on('click', '.aipvg-make-lighter', function () {
			var $btn = $(this), $item = $btn.closest('.aipvg-library-item');
			if (!window.confirm(i18n.confirm_light)) { return; }
			$btn.prop('disabled', true).text(i18n.lightening);
			busy(true);
			engine.lighten($btn.attr('data-url'), cfg.defaults.quality).then(function (out) {
				return upload('light_save', out.blob, { video_id: $item.data('id') });
			}).then(function (saved) {
				$item.find('.aipvg-video-size').text(saved.after);
				$item.find('video source').attr('src', saved.url);
				var video = $item.find('video')[0];
				if (video) { video.load(); }
				$item.find('.aipvg-library-item__actions a[download]').attr('href', saved.url);
				$btn.replaceWith($('<span class="aipvg-meta" />').text(say(i18n.lightened, saved.before, saved.after)));
			}).catch(function (e) {
				$btn.prop('disabled', false).text(e && e.message ? e.message : i18n.failed);
			}).then(function () {
				busy(false);
			});
		});
	}
}(jQuery));
