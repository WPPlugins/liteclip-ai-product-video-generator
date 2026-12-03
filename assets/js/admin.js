(function ($) {
	'use strict';

	function setStatus($el, message, kind) {
		$el.removeClass('is-success is-error');
		if (kind) { $el.addClass('is-' + kind); }
		$el.text(message || '');
	}

	$(function () {
		// Activity chart on dashboard.
		var $chart = $('#aipvg-activity-chart');
		if ($chart.length && window.Chart) {
			var raw = $chart.data('series') || {};
			var labels = Object.keys(raw);
			var data = labels.map(function (l) { return raw[l]; });
			new window.Chart($chart[0].getContext('2d'), {
				type: 'bar',
				data: {
					labels: labels,
					datasets: [{
						label: AIPVG.i18n.chart_label,
						data: data,
						backgroundColor: 'rgba(18,165,107,0.65)',
						borderColor: '#07714B',
						borderWidth: 1,
						borderRadius: 6
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { display: false } },
					scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
				}
			});
		}

		// Test connection.
		$(document).on('click', '.aipvg-test-connection', function () {
			var $btn = $(this);
			var provider = $btn.data('provider');
			var $status = $('.aipvg-status[data-provider="' + provider + '"]');
			var $input = $btn.closest('.aipvg-input-group').find('input[type=password], input[type=text]');
			setStatus($status, AIPVG.i18n.testing, '');
			$btn.prop('disabled', true);
			$.post(AIPVG.ajax_url, {
				action: 'aipvg_test_connection',
				nonce: AIPVG.nonce,
				provider: provider,
				api_key: $input.val()
			}).done(function (resp) {
				if (resp && resp.success) {
					setStatus($status, AIPVG.i18n.connected, 'success');
				} else {
					setStatus($status, (resp && resp.data && resp.data.message) || AIPVG.i18n.failed, 'error');
				}
			}).fail(function () {
				setStatus($status, AIPVG.i18n.failed, 'error');
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});

		// Eye-icon: toggle password visibility for the API key field.
		$(document).on('click', '.aipvg-toggle-visibility', function () {
			var $btn = $(this);
			var $input = $btn.closest('.aipvg-input-group').find('input.aipvg-api-input');
			if (!$input.length) { $input = $btn.siblings('input').first(); }
			var $icon = $btn.find('.dashicons');
			if ($input.attr('type') === 'password') {
				$input.attr('type', 'text');
				$icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
			} else {
				$input.attr('type', 'password');
				$icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
			}
		});

		// Generate form.
		var $form = $('#aipvg-generate-form');
		var $productInput = $('#aipvg-product');
		var $productId = $('#aipvg-product-id');
		var $suggest = $('#aipvg-product-suggestions');
		var typeaheadTimer = null;

		$productInput.on('input', function () {
			var term = $(this).val();
			// Editing the text drops the earlier pick, so a stale product is never generated.
			$productId.val('');
			clearTimeout(typeaheadTimer);
			if (!term || term.length < 2) {
				$suggest.removeClass('is-open').empty();
				return;
			}
			typeaheadTimer = setTimeout(function () {
				$.get(AIPVG.ajax_url, {
					action: 'aipvg_search_products',
					nonce: AIPVG.nonce,
					term: term
				}).done(function (resp) {
					if (!resp || !resp.success) return;
					$suggest.empty();
					(resp.data || []).forEach(function (item) {
						$('<li />').attr('data-id', item.id).text(item.name).appendTo($suggest);
					});
					$suggest.toggleClass('is-open', resp.data && resp.data.length > 0);
				});
			}, 220);
		});

		$(document).on('click', '#aipvg-product-suggestions li', function () {
			$productId.val($(this).data('id'));
			$productInput.val($(this).text());
			$suggest.removeClass('is-open');
		});
		$(document).on('click', function (e) {
			if (!$(e.target).closest('.aipvg-field').length) {
				$suggest.removeClass('is-open');
			}
		});

		$form.on('submit', function (e) {
			e.preventDefault();
			if (window.AIPVGMicroUI && window.AIPVGMicroUI.mode() === 'template') { return; }
			var $status = $('#aipvg-generate-status');
			setStatus($status, AIPVG.i18n.generating, '');
			$.post(AIPVG.ajax_url, {
				action: 'aipvg_generate_video',
				nonce: AIPVG.nonce,
				product_id: $productId.val(),
				prompt: $('#aipvg-prompt').val()
			}).done(function (resp) {
				if (resp && resp.success) {
					setStatus($status, AIPVG.i18n.queued, 'success');
				} else {
					setStatus($status, (resp && resp.data && resp.data.message) || AIPVG.i18n.error, 'error');
				}
			}).fail(function () {
				setStatus($status, AIPVG.i18n.error, 'error');
			});
		});

		// Library — delete.
		$(document).on('click', '.aipvg-delete-video', function () {
			if (!window.confirm(AIPVG.i18n.confirm_delete)) return;
			var $item = $(this).closest('.aipvg-library-item');
			$.post(AIPVG.ajax_url, {
				action: 'aipvg_delete_video',
				nonce: AIPVG.nonce,
				id: $item.data('id')
			}).done(function (resp) {
				if (resp && resp.success) {
					$item.fadeOut(150, function () { $(this).remove(); });
				}
			});
		});
	});
})(jQuery);
