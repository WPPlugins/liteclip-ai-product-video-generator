/* Library actions, style presets and copy buttons. */
(function ($) {
	'use strict';

	var prefix = 'aipvg_';
	var i18n = AIPVG.i18n;

	function post(action, data) {
		return $.post(AIPVG.ajax_url, $.extend({ action: prefix + action, nonce: AIPVG.nonce }, data));
	}

	function messageFrom(resp) {
		return (resp && resp.data && resp.data.message) || (resp && resp.responseJSON && resp.responseJSON.data && resp.responseJSON.data.message) || i18n.error;
	}

	// The old way still works on plain-http admin screens and when the browser refuses the API.
	function copyFallback(text) {
		var $area = $('<textarea style="position:fixed;opacity:0" />').val(text).appendTo('body');
		$area[0].select();
		var ok = document.execCommand('copy');
		$area.remove();
		return ok;
	}

	function copyText(text) {
		var done = $.Deferred();
		var finish = function () {
			if (copyFallback(text)) { done.resolve(); } else { done.reject(); }
		};
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(done.resolve, finish);
		} else {
			finish();
		}
		return done.promise();
	}

	$(function () {
		// Copy buttons: a shortcode in the library, the report on System Status.
		$(document).on('click', '.aipvg-copy', function () {
			var $btn = $(this);
			var from = $btn.data('copy-from');
			var text = from ? $(from).val() : $btn.attr('data-copy-text');
			var label = $btn.data('label') || $btn.text();
			$btn.data('label', label);
			copyText(text).done(function () {
				$btn.text(i18n.copied);
				setTimeout(function () { $btn.text(label); }, 1800);
			});
		});

		// Style presets fill the prompt box next to them.
		$(document).on('click', '.aipvg-style-chip', function () {
			var $chip = $(this);
			var $row = $chip.closest('.aipvg-style-chips');
			$($row.data('target')).val($chip.attr('data-prompt')).trigger('input');
			$row.find('.aipvg-style-chip').removeClass('is-active');
			$chip.addClass('is-active');
		});
		// Editing the text means it is no longer that preset.
		$('.aipvg-style-chips').each(function () {
			var $row = $(this);
			$($row.data('target')).on('keyup', function () { $row.find('.aipvg-style-chip').removeClass('is-active'); });
		});

		// Library: retry a failed video.
		$(document).on('click', '.aipvg-retry-video', function () {
			var $btn = $(this);
			var $item = $btn.closest('.aipvg-library-item');
			$btn.prop('disabled', true).text(i18n.generating);
			post('retry_video', { id: $item.data('id') }).done(function (resp) {
				if (resp && resp.success) { window.location.reload(); return; }
				window.alert(messageFrom(resp));
				$btn.prop('disabled', false).text(i18n.retry);
			}).fail(function (xhr) {
				window.alert(messageFrom(xhr));
				$btn.prop('disabled', false).text(i18n.retry);
			});
		});

		// Library: delete every failed video.
		$(document).on('click', '#aipvg-clear-failed', function () {
			if (!window.confirm(i18n.confirm_clear_failed)) { return; }
			post('clear_failed').done(function () { window.location.reload(); });
		});
	});
})(jQuery);
