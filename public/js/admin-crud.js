/*
 * Single-page CRUD for the admin area.
 *
 * Mark up a page with <x-admin.crud> and give links these attributes:
 *   data-crud-panel    open the link's URL in the side panel
 *   data-crud-form     open the link's URL as a form in the modal
 *   data-crud-delete   send DELETE to data-url after a confirmation
 *                      (data-confirm = question, data-confirm-label = button)
 *
 * The server answers with { title, html } for fragments and { message } for
 * changes; see App\Http\Controllers\Admin\Concerns\RespondsToCrud.
 * Links keep real URLs, so opening one in a new tab also works.
 */
(function ($) {
    'use strict';

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    const escapeHtml = text => $('<i>').text(text).html();
    const spinner = '<div class="flex justify-center py-16 text-gray-400" role="status">'
        + '<i class="fas fa-spinner fa-spin text-2xl"></i><span class="sr-only">Loading</span></div>';

    /* ---------- Toasts ---------- */

    function toast(message, type) {
        const box = document.getElementById('toasts');
        const ok = type !== 'error';
        const $toast = $(
            '<div class="crud-toast flex items-start gap-3 w-80 max-w-full px-4 py-3 rounded-xl shadow-lg border bg-white text-sm text-gray-800 '
            + (ok ? 'border-green-200' : 'border-red-200') + '">'
            + '<i class="fas mt-0.5 ' + (ok ? 'fa-check-circle text-green-600' : 'fa-exclamation-circle text-red-600') + '"></i>'
            + '<span class="flex-1">' + escapeHtml(message) + '</span>'
            + '<button type="button" class="text-gray-400 hover:text-gray-700" aria-label="Dismiss"><i class="fas fa-times"></i></button></div>'
        );

        $toast.appendTo(box).find('button').on('click', () => $toast.remove());
        setTimeout(() => $toast.fadeOut(200, () => $toast.remove()), ok ? 4000 : 8000);

        // Re-opening the popover lifts it above any dialog that is open now
        if (box.showPopover) {
            if (box.matches(':popover-open')) box.hidePopover();
            box.showPopover();
        }
    }

    function failureMessage(xhr) {
        if (xhr.status === 0) return 'No connection to the server. Please try again.';
        if (xhr.status === 401 || xhr.status === 419) return 'Your session has expired. Reload the page and sign in again.';
        if (xhr.status === 403) return 'You do not have permission to do that.';
        if (xhr.status === 404) return 'That item no longer exists.';
        if (xhr.status < 500 && xhr.responseJSON && xhr.responseJSON.message) return xhr.responseJSON.message;
        return 'Something went wrong. Please try again.';
    }

    /* ---------- Confirm dialog: resolves to true or false ---------- */

    function ask(question, label) {
        const dialog = document.getElementById('crud-confirm');

        return new Promise(resolve => {
            $(dialog).find('[data-question]').text(question);
            $(dialog).find('[data-yes]').text(label || 'Delete');
            dialog.returnValue = '';
            $(dialog).off('close').one('close', () => resolve(dialog.returnValue === 'yes'));
            dialog.showModal();
        });
    }

    window.AdminUI = { toast, ask };

    /* ---------- CRUD page ---------- */

    const $page = $('[data-crud]');
    if (!$page.length) return;

    const indexUrl = $page.data('crud');
    const $list = $page.find('[data-crud-list]');
    const $filters = $page.find('[data-crud-filters]');
    const modal = document.getElementById('crud-modal');
    const panel = document.getElementById('crud-panel');
    let cleanForm = '';
    let saving = false;

    // List

    let listRequest = null;

    function loadList(url, remember) {
        if (listRequest) listRequest.abort();
        $list.attr('aria-busy', 'true').addClass('opacity-50');

        const request = listRequest = $.getJSON(url)
            .done(data => {
                $list.html(data.html);
                if (remember) history.pushState(null, '', url);
            })
            .fail(xhr => { if (xhr.statusText !== 'abort') toast(failureMessage(xhr), 'error'); })
            .always(() => {
                if (request === listRequest) $list.removeAttr('aria-busy').removeClass('opacity-50');
            });

        return request;
    }

    const reloadList = () => loadList(location.href);

    function applyFilters() {
        const query = $.param($filters.serializeArray().filter(field => field.value !== ''));
        loadList(indexUrl + (query ? '?' + query : ''), true);
    }

    function syncFilters() {
        const params = new URLSearchParams(location.search);
        $filters.find('[name]').each(function () {
            const fallback = this.tagName === 'SELECT' ? this.options[0].value : '';
            $(this).val(params.get(this.name) || fallback);
        });
    }

    let typing;
    $filters
        .on('submit', event => { event.preventDefault(); clearTimeout(typing); applyFilters(); })
        .on('change', 'select', applyFilters)
        .on('input', 'input', () => { clearTimeout(typing); typing = setTimeout(applyFilters, 300); });

    $page.on('click', '[data-crud-list] nav a[href], a[data-crud-filter]', function (event) {
        if (opensElsewhere(event)) return;
        event.preventDefault();
        loadList(this.href, true).done(syncFilters);
    });

    $(window).on('popstate', () => { syncFilters(); reloadList(); });

    // Modal and side panel

    const opensElsewhere = event => event.ctrlKey || event.metaKey || event.shiftKey || event.which === 2;

    function openIn(dialog, url) {
        const $body = $(dialog).find('[data-body]').html(spinner);
        $(dialog).find('[data-title]').text('');
        if (!dialog.open) dialog.showModal();

        const token = dialog.crudToken = {};

        return $.getJSON(url)
            .done(data => {
                if (dialog.crudToken !== token) return;
                $(dialog).find('[data-title]').text(data.title);
                $body.html(data.html);
                if (dialog === modal) {
                    cleanForm = snapshot();
                    $body.find('[autofocus], input:visible, textarea:visible').first().trigger('focus');
                }
            })
            .fail(xhr => {
                if (dialog.crudToken !== token) return;
                dialog.close();
                toast(failureMessage(xhr), 'error');
            });
    }

    function snapshot() {
        const form = modal.querySelector('form[data-crud-save]');
        if (!form) return '';
        return JSON.stringify([...new FormData(form)].map(([name, value]) =>
            [name, value instanceof File ? value.name + value.size : value]));
    }

    async function closeModal() {
        if (saving) return;
        if (snapshot() !== cleanForm && !await ask('Discard your unsaved changes?', 'Discard')) return;
        modal.close();
    }

    $(modal).add(panel).on('close', function () {
        this.crudToken = null;
        $(this).find('[data-body]').empty();
        cleanForm = '';
    });

    // Esc, the backdrop and the close buttons all go through the same check
    $(modal).on('cancel', event => {
        if (event.target !== modal) return;
        event.preventDefault();
        closeModal();
    });
    $(modal).on('click', '[data-close]', closeModal);
    $(panel).on('click', '[data-close]', () => panel.close());
    $(modal).add(panel).on('mousedown', function (event) {
        if (event.target === this) this === modal ? closeModal() : this.close();
    });

    $(document).on('click', 'a[data-crud-panel], a[data-crud-form]', function (event) {
        if (opensElsewhere(event)) return;
        event.preventDefault();
        const isForm = this.hasAttribute('data-crud-form');
        if (isForm && panel.open) panel.close();
        openIn(isForm ? modal : panel, this.href);
    });

    // Clicking anywhere on a row opens its details
    $list.on('click', '[data-crud-row]', function (event) {
        if ($(event.target).closest('a, button, input, label, select').length || String(getSelection())) return;
        $(this).find('a[data-crud-panel]')[0].click();
    });

    // Save

    function showErrors($form, errors) {
        const general = [];

        $.each(errors, (key, messages) => {
            // "tag_ids.0" belongs to the field named "tag_ids[]"
            const base = key.split('.')[0];
            const $field = $form.find('[name="' + base + '"], [name="' + base + '[]"]').not('[type=hidden]').first();
            if (!$field.length) return general.push(messages[0]);

            const id = 'error-' + base;
            if (document.getElementById(id)) return;
            const $wrap = $field.closest('[data-field]');
            $('<p class="crud-error mt-1 text-sm text-red-600">').attr('id', id).text(messages[0])
                .appendTo($wrap.length ? $wrap : $field.parent());
            $field.attr({ 'aria-invalid': 'true', 'aria-describedby': id });
        });

        if (general.length) {
            $('<p class="crud-error mb-4 px-4 py-3 rounded-lg bg-red-50 text-sm text-red-800" role="alert">')
                .text(general.join(' ')).prependTo($form.find('[data-fields]'));
        }
        $form.find('[aria-invalid]').first().trigger('focus');
    }

    function clearErrors($form) {
        $form.find('.crud-error').remove();
        $form.find('[aria-invalid]').removeAttr('aria-invalid aria-describedby');
    }

    // An error disappears as soon as its field is corrected
    $(modal).on('input change', '[aria-invalid]', function () {
        $(document.getElementById(this.getAttribute('aria-describedby'))).remove();
        $(this).removeAttr('aria-invalid aria-describedby');
    });

    $(modal).on('submit', 'form[data-crud-save]', function (event) {
        event.preventDefault();
        if (saving) return;

        const $form = $(this);
        const $button = $form.find('[type=submit]');
        const label = $button.html();

        clearErrors($form);
        saving = true;
        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i>Saving…');

        $.ajax({
            url: this.action,
            method: 'POST', // PUT travels as _method so that file uploads work
            data: new FormData(this),
            processData: false,
            contentType: false,
            dataType: 'json',
        }).done(data => {
            modal.close();
            toast(data.message);
            reloadList();
        }).fail(xhr => {
            if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) showErrors($form, xhr.responseJSON.errors);
            else toast(failureMessage(xhr), 'error');
        }).always(() => {
            saving = false;
            $button.prop('disabled', false).html(label);
        });
    });

    // Delete

    $(document).on('click', '[data-crud-delete]', async function () {
        const $button = $(this);
        if (!await ask($button.data('confirm'), $button.data('confirm-label'))) return;

        $button.prop('disabled', true);
        $.ajax({ url: $button.data('url'), method: 'DELETE', dataType: 'json' })
            .done(data => {
                if (panel.open) panel.close();
                toast(data.message);
                reloadList();
            })
            .fail(xhr => toast(failureMessage(xhr), 'error'))
            .always(() => $button.prop('disabled', false));
    });

    // ?open=create, ?open=show:key and ?open=edit:key come from direct visits

    const params = new URLSearchParams(location.search);
    const open = params.get('open');
    if (open) {
        params.delete('open');
        history.replaceState(null, '', location.pathname + (params.size ? '?' + params : ''));

        const [action, ...rest] = open.split(':');
        const key = encodeURIComponent(rest.join(':'));
        if (action === 'create') openIn(modal, indexUrl + '/create');
        if (action === 'edit' && key) openIn(modal, indexUrl + '/' + key + '/edit');
        if (action === 'show' && key) openIn(panel, indexUrl + '/' + key);
    }
})(jQuery);
