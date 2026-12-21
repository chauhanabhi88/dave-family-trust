/*
 * Photo manager of one album. Files are uploaded one at a time so that a large selection stays
 * inside the host's upload limits. Plain XMLHttpRequest, for the progress bar.
 */
jQuery(function () {
    var root = document.getElementById('photo-manager');
    if (!root) {
        return;
    }

    var messages = JSON.parse(root.dataset.messages);
    var maxBytes = parseInt(root.dataset.maxBytes, 10);
    var grid = jQuery('#photo-grid');
    var queue = [];
    var busy = false;
    var total = 0;
    var done = 0;
    var failed = 0;

    function text(key, replace) {
        var message = messages[key] || '';
        Object.keys(replace || {}).forEach(function (name) {
            message = message.replace(':' + name, replace[name]);
        });

        return message;
    }

    function refreshEmpty() {
        jQuery('#photo-empty').toggleClass('d-none', grid.children('li').length > 0);
    }

    function send(method, url, data) {
        return jQuery.ajax({
            url: url,
            method: method,
            data: data,
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': root.dataset.csrf, 'Accept': 'application/json' }
        }).fail(function (xhr) {
            alert((xhr.responseJSON && xhr.responseJSON.message) || text('action_failed'));
        });
    }

    function addTile(photo) {
        var html = document.getElementById('photo-tile').innerHTML.split('__ID__').join(photo.id);
        var tile = jQuery(html.trim());
        tile.find('img').attr('src', photo.thumb_url);
        grid.append(tile);
        refreshEmpty();
    }

    function upload(job, attempt) {
        var xhr = new XMLHttpRequest();
        var form = new FormData();
        form.append('file', job.file);
        form.append('_token', root.dataset.csrf);

        xhr.open('POST', root.dataset.uploadUrl);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.upload.onprogress = function (event) {
            if (event.lengthComputable) {
                job.bar.css('width', Math.round(event.loaded / event.total * 100) + '%');
            }
        };

        xhr.onload = function () {
            var body = null;
            try {
                body = JSON.parse(xhr.responseText);
            } catch (error) {
                body = null;
            }

            if (xhr.status === 201 && body && body.id) {
                addTile(body);
                finish(job, null);
            } else if (xhr.status === 401 || xhr.status === 419 || !body) {
                finish(job, text('session'));
            } else {
                finish(job, body.message || text('network'));
            }
        };

        xhr.onerror = function () {
            if (attempt === 1) {
                upload(job, 2);
            } else {
                finish(job, text('network'));
            }
        };

        xhr.send(form);
    }

    function finish(job, error) {
        if (error) {
            failed++;
            job.bar.addClass('bg-danger').css('width', '100%');
            job.status.addClass('text-danger').text(error);
        } else {
            done++;
            job.bar.addClass('bg-success').css('width', '100%');
            job.status.addClass('text-success').text('✓');
        }
        busy = false;
        next();
    }

    function next() {
        var summary = text('done', { done: done, total: total });
        if (failed > 0) {
            summary += ' (' + text('failed', { failed: failed }) + ')';
        }
        jQuery('#photo-summary').text(summary);

        if (busy || queue.length === 0) {
            return;
        }
        busy = true;
        upload(queue.shift(), 1);
    }

    function enqueue(files) {
        // A new batch after the last one finished starts a new count.
        if (!busy && queue.length === 0) {
            total = done = failed = 0;
            jQuery('#photo-queue').empty();
        }

        Array.prototype.forEach.call(files, function (file) {
            var row = jQuery('<li class="list-group-item py-2"><div class="d-flex justify-content-between"><span class="name"></span><span class="status"></span></div><div class="progress mt-1"><div class="progress-bar" style="width:0"></div></div></li>');
            row.find('.name').text(file.name);
            jQuery('#photo-queue').append(row);
            var job = { file: file, bar: row.find('.progress-bar'), status: row.find('.status') };
            total++;

            var error = null;
            if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) {
                error = text('wrong_type');
            } else if (file.size > maxBytes) {
                error = text('too_large', { size: root.dataset.maxSize });
            }

            if (error) {
                failed++;
                job.bar.addClass('bg-danger').css('width', '100%');
                job.status.addClass('text-danger').text(error);
            } else {
                queue.push(job);
            }
        });

        next();
    }

    jQuery('#photo-files').on('change', function () {
        enqueue(this.files);
        this.value = '';
    });

    jQuery('#photo-drop')
        .on('dragover dragenter', function (event) {
            event.preventDefault();
            jQuery(this).addClass('is-over');
        })
        .on('dragleave drop', function () {
            jQuery(this).removeClass('is-over');
        })
        .on('drop', function (event) {
            event.preventDefault();
            enqueue(event.originalEvent.dataTransfer.files);
        });

    window.addEventListener('beforeunload', function (event) {
        if (busy) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    if (root.dataset.canSort === '1') {
        grid.sortable({
            cancel: 'input, button, label',
            tolerance: 'pointer',
            update: function () {
                var ids = grid.children('li').map(function () { return jQuery(this).attr('data-id'); }).get();
                send('POST', root.dataset.sortUrl, { ids: ids });
            }
        });
    }

    grid.on('change', '.js-caption', function () {
        var input = jQuery(this);
        send('POST', input.closest('li').data('caption-url'), { caption: input.val() }).done(function (response) {
            input.val(response.caption);
        });
    });

    grid.on('click', '.js-cover', function () {
        var tile = jQuery(this).closest('li');
        send('POST', tile.data('cover-url')).done(function () {
            grid.children('li').removeClass('is-cover');
            tile.addClass('is-cover');
        });
    });

    grid.on('click', '.js-delete', function () {
        var tile = jQuery(this).closest('li');
        if (!window.confirm(text('confirm_delete'))) {
            return;
        }
        send('DELETE', tile.data('delete-url')).done(function () {
            tile.remove();
            refreshEmpty();
        });
    });

    jQuery('#photo-select-all').on('change', function () {
        grid.find('.js-select').prop('checked', this.checked);
    });

    jQuery('#photo-delete-selected').on('click', function () {
        var tiles = grid.find('.js-select:checked').closest('li');
        if (tiles.length === 0) {
            alert(text('none_selected'));

            return;
        }
        if (!window.confirm(text('confirm_delete_selected'))) {
            return;
        }
        var ids = tiles.map(function () { return jQuery(this).attr('data-id'); }).get();
        send('DELETE', root.dataset.massDeleteUrl, { ids: ids }).done(function () {
            tiles.remove();
            jQuery('#photo-select-all').prop('checked', false);
            refreshEmpty();
        });
    });
});
