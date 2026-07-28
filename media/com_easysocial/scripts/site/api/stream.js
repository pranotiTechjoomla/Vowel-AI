EasySocial.module('site/api/stream', function($) {

var module = this;

/*========================================================================
 * Capture events from the story form and trigger it on the stream.
 * This allows us to inject stuffs on the stream on trigger level
 *======================================================================== */
$(document)
	.on('create', '[data-story]', function(event, identifier, html, ids) {

		// Get the stream controller
		var selector = "[data-es-streams]";

		if (identifier !== undefined && identifier) {
			selector = "[data-es-streams][data-identifier='" + identifier + "']"
		}

		var stream = $(selector);

		if (stream.length <= 0) {
			return;
		}

		var controller = stream.controller();

		if (ids != '') {
			controller.updateExcludeIds(ids);
		}

		controller.insertItem(html);
	});

$(document)
	.on('update', '[data-story]', function(event, html, id, preview, backgroundId, locationPreview, privacyHtml, gif) {

		// Get the stream item
		var streamItem = $('[data-stream-list], [data-stream-sticky-list]').find('[data-id='+ id +']');
		var contents = streamItem.find('[data-contents]');
		var editor = streamItem.find('[data-editor]');

		contents.html(html);

		streamItem.removeClass('is-editing');

		if (backgroundId) {
			contents.switchClass('es-story--bg-' + backgroundId, 'es-story--bg-');
		} else {
			contents.switchClass('es-story--bg-0',  'es-story--bg-');
		}

		// Remove the editor form
		editor.empty();

		// Show the contents
		contents.removeClass('t-hidden');

		// update preview if there is any
		if (preview != undefined && preview.length > 0) {
			var previewEle = streamItem.find('[data-preview]');
			if (previewEle.length > 0) {

				if (previewEle.hasClass('t-hidden')) {
					previewEle.removeClass('t-hidden')
				}

				previewEle.html(preview);
			}
		}

		if (gif != undefined) {
			// Remove the old GIF
			var oldGifItem = streamItem.find('[data-giphy-item-preview-placeholder]');
			oldGifItem.remove();

			// Update the GIF to the latest for this stream item
			if (gif) {
				var newGifItem = streamItem.find('[data-gif]');

				newGifItem.html(gif);
			}
		}

		if (locationPreview != undefined && locationPreview.length > 0) {
			var previewEle = streamItem.find('[data-location-preview]');

			if (previewEle.length > 0) {
				previewEle.html(locationPreview);
			}
		}

		if (privacyHtml != undefined && privacyHtml.length > 0) {
			var privacyForm = streamItem.find('[data-es-privacy-form]');

			if (privacyForm.length > 0) {
				$(privacyForm).replaceWith($(privacyHtml));
			}
		}

	});


module.resolve();

});
