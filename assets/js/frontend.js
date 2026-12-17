jQuery(function ($) {

    /* =========================
     * SAFETY GUARD
     * ========================= */
    if (typeof SB === 'undefined' || !SB.ajax) {
        console.warn('Site Brain: SB object not found');
        return;
    } 

    /* =========================
     * UTILITIES
     * ========================= */
    function collectFilters(selector) {
        return $(selector + ':checked').map(function () {
            return this.value;
        }).get();
    }

    function showSuccessToast() {
        if (typeof bootstrap !== 'undefined' && document.getElementById('sbToast')) {
            new bootstrap.Toast(document.getElementById('sbToast')).show();
        } else {
            alert('Success');
        }
    }

    /* =========================
     * ZIP UPLOAD (ADMIN)
     * ========================= */
    $(document).on('submit', '#sb-upload-form', function (e) {
        e.preventDefault();

        let data = new FormData(this);
        data.append('action', 'sb_upload_zip');
        data.append('nonce', SB.nonce);

        let $progress = $('.sb-progress');
        let $bar = $('.sb-progress-bar');

        $.ajax({
            url: SB.ajax,
            type: 'POST',
            data: data,
            processData: false,
            contentType: false,

            xhr: function () {
                let xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function (e) {
                    if (e.lengthComputable) {
                        let percent = Math.round((e.loaded / e.total) * 100);
                        $progress.show();
                        $bar.css('width', percent + '%').text(percent + '%');
                    }
                });
                return xhr;
            },

            success: function () {
                showSuccessToast();
                setTimeout(() => location.reload(), 1200);
            },

            error: function () {
                alert('Upload failed');
            }
        });
    });

    /* =========================
     * DELETE ZIP (ADMIN)
     * ========================= */
    $(document).on('click', '.sb-delete-zip', function () {

        if (!confirm('Delete this file?')) return;

        $.post(SB.ajax, {
            action: 'sb_delete_zip',
            nonce: SB.nonce,
            post_id: $(this).data('post'),
            file: $(this).data('file')
        }).done(function () {
            location.reload();
        }).fail(function () {
            alert('Delete failed');
        });

    });

    /* =========================
     * ARCHIVE FILTER + PAGINATION
     * ========================= */
if ($('#sb-results').length) {

    const sbMode        = SB.mode === 'pages' ? 'pages' : 'scroll';
    const sbPerPage      = parseInt(SB.perPage, 10) || 10;
    const sbScrollBatch = parseInt(SB.scrollBatch, 10) || 3;
    const SB_SCROLL_DELAY = 400; // lets the user register that scrolling triggered a new load

    let sbLoaded    = parseInt($('#sb-results').data('loaded'), 10) || 0;
    let sbFound     = parseInt($('#sb-results').data('found'), 10) || (SB.found || 0);
    let sbCurrentPage = 1;
    let sbLoading   = false;

    function sbSkeleton(n) {
        let html = '';
        for (let i = 0; i < n; i++) {
            html += `<div class="col-lg-4 col-md-6 mb-4 sb-scroll-skeleton">
                <div class="sb-skeleton"></div>
            </div>`;
        }
        return html;
    }

    function sbRenderPagination() {
        const $nav = $('#sb-pagination');

        if (sbMode !== 'pages') {
            $nav.empty();
            return;
        }

        const totalPages = Math.max(1, Math.ceil(sbFound / sbPerPage));

        if (totalPages <= 1) {
            $nav.empty();
            return;
        }

        let html = '<ul class="pagination">';

        for (let p = 1; p <= totalPages; p++) {
            html += `<li class="page-item${p === sbCurrentPage ? ' active' : ''}">
                <a href="#" class="page-link sb-page-link" data-page="${p}">${p}</a>
            </li>`;
        }

        html += '</ul>';

        $nav.html(html);
    }

    function sbFetch(opts) {
        const { offset, limit, replace, page } = opts;

        if (replace) {
            $('#sb-results').html(sbSkeleton(Math.min(limit, 6)));
        } else {
            $('#sb-results').append(sbSkeleton(limit));
        }

        $.post(SB.ajax, {
            action: 'sb_filter',
            nonce: SB.nonce,
            offset: offset,
            limit: limit,
            sort: $('#sb-sort').val(),
            categories: collectFilters('.sb-category'),
            tags: collectFilters('.sb-tag'),
            years: collectFilters('.sb-year'),
        }, function (response) {
            $('#sb-results .sb-scroll-skeleton').remove();

            const data = response && response.data ? response.data : { html: '', found: sbFound };

            if (replace) {
                $('#sb-results').html(data.html);
                sbLoaded = offset + $('#sb-results').children().length;
            } else {
                if ($.trim(data.html) !== '') {
                    $('#sb-results').append(data.html);
                }
                sbLoaded = $('#sb-results').children().length;
            }

            sbFound = data.found;
            if (typeof page === 'number') sbCurrentPage = page;

            if (sbMode === 'scroll') {
                $('#sb-scroll-status').toggleClass('d-none', sbLoaded < sbFound);
            }

            sbRenderPagination();
            sbLoading = false;
        }).fail(function () {
            $('#sb-results .sb-scroll-skeleton').remove();
            sbLoading = false;
        });
    }

    function sbReset() {
        if (sbLoading) return;
        sbLoading = true;
        sbCurrentPage = 1;
        $('#sb-scroll-status').addClass('d-none');
        sbFetch({ offset: 0, limit: sbPerPage, replace: true, page: 1 });
    }

    function sbGoToPage(page) {
        if (sbLoading || page === sbCurrentPage) return;
        sbLoading = true;
        sbFetch({ offset: (page - 1) * sbPerPage, limit: sbPerPage, replace: true, page: page });
    }

    function sbLoadMoreOnScroll() {
        if (sbLoading || sbLoaded >= sbFound) return;
        sbLoading = true;

        // small pause so the skeleton appearing reads as "your scroll just triggered this"
        setTimeout(function () {
            sbFetch({ offset: sbLoaded, limit: sbScrollBatch, replace: false });
        }, SB_SCROLL_DELAY);
    }

    $('#sb-sort, .sb-filter').on('change', sbReset);

    $(document).on('click', '.sb-page-link', function (e) {
        e.preventDefault();
        sbGoToPage(parseInt($(this).data('page'), 10));
        $('html, body').animate({ scrollTop: $('#sb-results').offset().top - 100 }, 300);
    });

    if (sbMode === 'scroll') {
        $(window).on('scroll', function () {
            if ($(window).scrollTop() + $(window).height() > $(document).height() - 550) {
                sbLoadMoreOnScroll();
            }
        });
    } else {
        sbRenderPagination();
    }
}




jQuery(document).on('click', '.sb-filter-header', function () {
    const body = jQuery(this).next('.sb-filter-body');
    const toggle = jQuery(this).find('.sb-toggle');

    body.slideToggle(200);
    toggle.text(toggle.text() === '+' ? '−' : '+');
});



});





jQuery(function ($) {

    const dropzone = $('.sb-dropzone');
    const input = $('#sb-upload-input');
    const progressWrap = $('#sb-upload-progress');
    const progressBar = progressWrap.find('.progress-bar');
    const status = $('.sb-upload-status');

    dropzone.on('click', () => input.trigger('click'));

    dropzone.on('dragover', e => {
        e.preventDefault();
        dropzone.addClass('sb-dragover');
    });

    dropzone.on('dragleave drop', e => {
        e.preventDefault();
        dropzone.removeClass('sb-dragover');
    });

    dropzone.on('drop', e => {
        input[0].files = e.originalEvent.dataTransfer.files;
        uploadFile();
    });

    input.on('change', uploadFile);

    function uploadFile() {

        let file = input[0].files[0];
        if (!file) return;

        let postId = $('.sb-upload-box').data('post');

        let data = new FormData();
        data.append('action', 'sb_upload_zip');
        data.append('nonce', SB.nonce);
        data.append('post_id', postId);
        data.append('zip', file);

        progressWrap.removeClass('d-none');
        progressBar.css('width', '0%');

        $.ajax({
            url: SB.ajax,
            type: 'POST',
            data,
            contentType: false,
            processData: false,
            xhr: function () {
                let xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', e => {
                    if (e.lengthComputable) {
                        let percent = Math.round((e.loaded / e.total) * 100);
                        progressBar.css('width', percent + '%').text(percent + '%');
                    }
                });
                return xhr;
            },
            success: function () {
                status.html('<span class="text-success">Upload complete</span>');
                setTimeout(() => location.reload(), 1200);
            },
            error: function () {
                status.html('<span class="text-danger">Upload failed</span>');
            }
        });
    }

});

