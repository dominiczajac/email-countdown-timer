/* Native WordPress Media Library, editor only. No public network or storage API. */
(function () {
    'use strict';
    var tools = document.querySelector('[data-ect-end-tools]');
    var input = document.getElementById('ect-expiry_image_id');
    var choose = document.getElementById('ect-end-choose');
    var remove = document.getElementById('ect-end-remove');
    var status = document.getElementById('ect-end-status');
    if (!tools || !input || !choose || !remove || !status || !window.wp || !wp.media) return;
    var frame;
    tools.hidden = false;
    function selected(id, message) {
        input.value = String(id);
        input.dispatchEvent(new Event('input', {bubbles: true}));
        input.dispatchEvent(new Event('change', {bubbles: true}));
        status.textContent = status.getAttribute(message);
        if (wp.a11y && wp.a11y.speak) wp.a11y.speak(status.textContent);
        choose.focus();
    }
    choose.addEventListener('click', function () {
        if (!frame) {
            frame = wp.media({title: choose.getAttribute('data-title'), button: {text: choose.getAttribute('data-select')}, library: {type: 'image'}, multiple: false});
            frame.on('select', function () {
                var attachment = frame.state().get('selection').first();
                var id = attachment ? Number(attachment.get('id')) : 0;
                if (Number.isSafeInteger(id) && id > 0) selected(id, 'data-selected');
            });
            frame.on('close', function () { choose.focus(); });
        }
        frame.open();
    });
    remove.addEventListener('click', function () { selected(0, 'data-removed'); });
}());

/* Use a separate media selection for each text editor, independent of the end image. */
(() => {
    const label = document.getElementById('ect-end-choose')?.dataset.addImage;
    if (!label || !window.wp?.media || !window.jQuery) return;
    const ids = ['ect-website_prefix', 'ect-website_suffix'];
    function choose(insert) {
        const picker = wp.media({title: label, button: {text: label}, library: {type: 'image'}, multiple: false});
        picker.on('select', () => {
            const image = picker.state().get('selection').first()?.toJSON();
            if (!image?.url) return;
            const tag = document.createElement('img');
            tag.src = image.url;
            tag.alt = image.alt || '';
            tag.width = image.width;
            tag.height = image.height;
            insert(tag.outerHTML);
        });
        picker.open();
    }
    window.jQuery(document).on('tinymce-editor-setup.ect', (event, editor) => {
        if (!ids.includes(editor.id)) return;
        editor.addButton('ect_website_image', {icon: 'image', tooltip: label, onclick() {
            const caret = editor.selection.getBookmark(2, true);
            choose(html => {
                editor.focus();
                editor.selection.moveToBookmark(caret);
                editor.insertContent(html);
            });
        }});
    });
    window.QTags?.addButton('ect_website_image', label, (button, textarea) => {
        if (!ids.includes(textarea.id)) return;
        const {selectionStart, selectionEnd} = textarea;
        choose(html => {
            textarea.focus();
            textarea.setRangeText(html, selectionStart, selectionEnd, 'end');
            textarea.dispatchEvent(new Event('input', {bubbles: true}));
        });
    }, '', '', label, 55);
})();
