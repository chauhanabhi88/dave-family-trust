/*
 * Drag-and-drop ordering for the shared core::backend.partials.sortable-list view.
 * Needs jQuery and jQuery UI (both are on every backend page).
 */
$(function () {
    var $list = $('#sortable-list');
    var $status = $('#sortable-list-status');
    var messages = window.sortableListMessages || { saved: 'Order saved.', failed: 'The order could not be saved.' };

    if (!$list.length) {
        return;
    }

    $list.sortable({ axis: 'y', cursor: 'move' });

    $('#sortable-list-save').on('click', function () {
        var ids = $list.children('li').map(function () {
            return $(this).data('id');
        }).get();

        $.ajax({
            url: $list.data('save-url'),
            method: 'POST',
            data: { ids: ids, _token: $('meta[name="csrf-token"]').attr('content') },
            dataType: 'json'
        }).done(function () {
            $status.removeClass('text-danger').addClass('text-success').text(messages.saved);
        }).fail(function () {
            $status.removeClass('text-success').addClass('text-danger').text(messages.failed);
        });
    });
});
