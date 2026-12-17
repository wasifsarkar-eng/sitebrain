jQuery(function ($) {

    /* ============================
     * SAFETY CHECK
     * ============================ */
    if (typeof SB === 'undefined' || !SB.ajax) {
        console.warn('Site Brain: SB.ajax missing');
        return;
    }

    const form = $('.sb-submit-form');
    if (!form.length) return;

    const progressWrap = form.find('.sb-upload-progress');
    const progressBar  = progressWrap.find('.progress-bar');

    /* ============================
     * DROPZONE HANDLING
     * ============================ */
    $('.sb-dropzone').each(function () {

        const zone  = $(this);
        const input = zone.next('input[type="file"]');

        // Click opens file dialog
        zone.on('click', function () {
            input.trigger('click');
        });

        // Drag states
        zone.on('dragover dragenter', function (e) {
            e.preventDefault();
            e.stopPropagation();
            zone.addClass('sb-dragging');
        });

        zone.on('dragleave dragend drop', function (e) {
            e.preventDefault();
            e.stopPropagation();
            zone.removeClass('sb-dragging');
        });

        // Drop files
        zone.on('drop', function (e) {
            const files = e.originalEvent.dataTransfer.files;
            if (!files || !files.length) return;

            input[0].files = files;
            previewFile(files[0], zone);
        });

        // Manual select
        input.on('change', function () {
            if (this.files && this.files[0]) {
                previewFile(this.files[0], zone);
            }
        });
    });

    function previewFile(file, zone) {

        // Image preview
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (e) {
                zone.find('.sb-preview')
                    .attr('src', e.target.result)
                    .show();
                zone.find('p, .sb-file-name').hide();
            };
            reader.readAsDataURL(file);
            return;
        }

        // ZIP / other file
        zone.find('.sb-file-name')
            .text(file.name)
            .show();
        zone.find('p').hide();
    }

    /* ============================
     * FORM SUBMIT (XHR + PROGRESS)
     * ============================ */
    form.on('submit', function (e) {
        e.preventDefault();

        const formData = new FormData(this);
        formData.append('action', 'sb_frontend_submit');

        progressWrap.removeClass('d-none');
        progressBar
            .css('width', '0%')
            .text('0%');

        $.ajax({
            url: SB.ajax,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function () {
                const xhr = new XMLHttpRequest();
                xhr.upload.addEventListener('progress', function (e) {
                    if (!e.lengthComputable) return;

                    const percent = Math.round((e.loaded / e.total) * 100);
                    progressBar
                        .css('width', percent + '%')
                        .text(percent + '%');
                });
                return xhr;
            },
            success: function (res) {

                if (res && res.success && res.data && res.data.redirect) {
                    progressBar.text('Completed');

                    setTimeout(function () {
                        window.location.href = res.data.redirect;
                    }, 600);

                } else {
                    alert('Upload failed. Please try again.');
                }
            },
            error: function () {
                alert('Server error during upload.');
            }
        });
    });

});




jQuery(function ($) {

    console.log('Site Brain submit.js loaded');

    /* =========================
     * ADD CATEGORY / TAG
     * ========================= */

    $(document).on('click', '.sb-add-term-btn', function () {

    const wrap = $(this).closest('.sb-add-term');
    const taxonomy = wrap.data('taxonomy');
    const input = wrap.find('.sb-new-term');
    const name = input.val().trim();

    console.log('Clicked add term', { taxonomy, name });

    if (!taxonomy) {
        console.error('Taxonomy missing on container');
        alert('Internal error: taxonomy missing');
        return;
    }

    if (!name) {
        alert('Please enter a name');
        return;
    }

    $.post(SB.ajax, {
        action: 'sb_add_term',
        nonce: SB.nonce,
        taxonomy,
        name
    }).done(function (res) {

        console.log('AJAX response:', res);

        if (!res.success) {
            alert(res.data || 'Failed to add term');
            return;
        }

       const group = wrap.closest('.mb-3').find('.sb-chip-group').first();

        if (!group.length) {
            console.error('Chip group not found');
            return;
        }

        group.append(`
            <label class="sb-chip">
                <input type="checkbox" name="${taxonomy}[]" value="${res.data.term_id}" checked>
                <span>${name}</span>
            </label>
        `);

        input.val('');

    }).fail(function () {
        alert('AJAX failed');
    });

});



});
