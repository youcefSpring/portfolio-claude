/*
 * Single-page CRUD for the admin area.
 *
 * Mark up a page with <x-admin.crud> and give links these attributes:
 *   data-crud-panel    open the link's URL in the side panel
 *   data-crud-form     open the link's URL as a form in the modal
 *   data-crud-delete   send DELETE to data-url after a confirmation
 *                      (data-confirm = question, data-confirm-label = button)
 *   data-crud-action   send that method ("PUT", "POST") to data-url with the
 *                      JSON in data-values; data-close-after closes the panel
 *
 * Inside forms: <section data-tab="Name"> builds tabs, data-disables="field"
 * on a checkbox switches another field off, data-preview on a file input shows
 * the chosen pictures. Rows with [data-crud-check] get a bulk bar.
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

    // Messages left by a redirect, and ordinary forms that ask first

    const flash = document.getElementById('toasts').dataset;
    if (flash.success) toast(flash.success);
    if (flash.error) toast(flash.error, 'error');

    $(document).on('submit', 'form[data-confirm]:not([data-ids])', async function (event) {
        event.preventDefault();
        if (await ask(this.dataset.confirm)) this.submit();
    });

    /* ---------- CRUD page ---------- */

    const $page = $('[data-crud]');
    if (!$page.length) return;

    const indexUrl = $page.data('crud');
    const $list = $page.find('[data-crud-list]');
    const $filters = $page.find('[data-crud-filters]');
    const modal = document.getElementById('crud-modal');
    const panel = document.getElementById('crud-panel');
    let saving = false;

    // List

    let listRequest = null;

    function loadList(url, remember) {
        url = url.replace(/([?&])open=[^&]*&?/, '$1').replace(/[?&]$/, '');
        if (listRequest) listRequest.abort();
        $list.attr('aria-busy', 'true').addClass('opacity-50');

        const request = listRequest = $.getJSON(url)
            .done(data => {
                $list.html(data.html);
                showUnread();
                if (remember) history.pushState(null, '', url);
            })
            .fail(xhr => { if (xhr.statusText !== 'abort') toast(failureMessage(xhr), 'error'); })
            .always(() => {
                if (request === listRequest) $list.removeAttr('aria-busy').removeClass('opacity-50');
            });

        return request;
    }

    const reloadList = () => loadList(location.href);

    // The menu badge and the bell follow the count sent with the message list
    function showUnread() {
        const count = $list.find('[data-unread]').data('unread');
        if (count === undefined) return;
        $('[data-unread-count]').text(count > 99 ? '99+' : count).toggleClass('hidden', !count);
    }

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
        dialog.crudUrl = url;
        dialog.cleanForm = '';
        if (dialog === panel) showPosition();

        return $.getJSON(url)
            .done(data => {
                if (dialog.crudToken !== token) return;
                $(dialog).find('[data-title]').text(data.title);
                $body.html(data.html);
                prepareForm($body);
                dialog.cleanForm = snapshot(dialog);
                if (dialog === modal) $body.find('[autofocus], input:visible, textarea:visible').first().trigger('focus');
                if ($body.find('[data-crud-refresh]').length) reloadList();
            })
            .fail(xhr => {
                if (dialog.crudToken !== token) return;
                dialog.close();
                toast(failureMessage(xhr), 'error');
            });
    }

    function snapshot(dialog) {
        const form = dialog.querySelector('form[data-crud-save]');
        if (!form) return '';
        return JSON.stringify([...new FormData(form)].map(([name, value]) =>
            [name, value instanceof File ? value.name + value.size : value]));
    }

    const mayLeave = async dialog => !saving
        && (snapshot(dialog) === dialog.cleanForm || await ask('Discard your unsaved changes?', 'Discard'));

    async function dismiss(dialog) {
        if (await mayLeave(dialog)) dialog.close();
    }

    $(modal).add(panel)
        .on('close', function () {
            this.crudToken = null;
            this.cleanForm = '';
            $(this).find('[data-body]').empty();
        })
        // Esc, the backdrop and the close buttons all go through the same check
        .on('cancel', function (event) {
            if (event.target !== this) return;
            event.preventDefault();
            dismiss(this);
        })
        .on('click', '[data-close]', event => dismiss(event.delegateTarget))
        .on('mousedown', function (event) { if (event.target === this) dismiss(this); });

    // Previous / next item in the side panel

    const rowLinks = () => $list.find('[data-crud-row] a[data-crud-panel]').get().map(link => link.href);

    function showPosition() {
        const links = rowLinks(), index = links.indexOf(panel.crudUrl);
        $(panel).find('[data-steps]').toggleClass('hidden', index < 0 || links.length < 2)
            .find('[data-position]').text((index + 1) + ' of ' + links.length);
    }

    async function step(direction) {
        const links = rowLinks(), index = links.indexOf(panel.crudUrl);
        if (index < 0 || !await mayLeave(panel)) return;
        openIn(panel, links[(index + direction + links.length) % links.length]);
    }

    $(panel)
        .on('click', '[data-step]', function () { step(Number(this.dataset.step)); })
        .on('keydown', event => {
            if ($(event.target).is('input, textarea, select') || event.altKey || event.ctrlKey || event.metaKey) return;
            if (event.key === 'ArrowLeft') step(-1);
            if (event.key === 'ArrowRight') step(1);
        });

    // Form helpers

    function prepareForm($body) {
        const $sections = $body.find('[data-tab]');
        if ($sections.length > 1) {
            const $tabs = $('<div role="tablist" class="flex gap-1 px-4 border-b border-gray-100 overflow-x-auto shrink-0">');
            $sections.each(function (index) {
                this.id = 'crud-tab-' + index;
                $(this).attr('role', 'tabpanel');
                $('<button type="button" role="tab" class="px-3 py-3 text-sm font-medium whitespace-nowrap border-b-2 border-transparent text-gray-500 hover:text-gray-800 aria-selected:border-blue-600 aria-selected:text-blue-700">')
                    .attr('aria-controls', this.id).text(this.dataset.tab).appendTo($tabs);
            });
            $body.find('form').prepend($tabs);
            openTab($tabs.children().first());
        }
        $body.find('[data-disables]').each(syncDisabled);
    }

    function openTab($tab) {
        $tab.attr('aria-selected', 'true').siblings().attr('aria-selected', 'false');
        $tab.closest('form').find('[data-tab]').each(function () { this.hidden = this.id !== $tab.attr('aria-controls'); });
    }

    $(modal)
        .on('click', '[role=tab]', function () { openTab($(this)); })
        .on('keydown', '[role=tab]', function (event) {
            const $next = event.key === 'ArrowRight' ? $(this).next() : event.key === 'ArrowLeft' ? $(this).prev() : $();
            if ($next.length) { openTab($next); $next.trigger('focus'); }
        });

    function syncDisabled() {
        const $field = $(this.form).find('[name="' + this.dataset.disables + '"]').prop('disabled', this.checked);
        if (this.checked) $field.val('');
    }

    $(modal)
        .on('change', '[data-disables]', syncDisabled)
        .on('change', '[data-preview]', function () {
            const $box = $(this).closest('[data-field]').find('[data-previews]').empty();
            [...this.files].filter(file => file.type.startsWith('image/')).forEach(file => {
                const url = URL.createObjectURL(file);
                $('<img alt="" class="w-20 h-20 object-cover rounded-lg border border-gray-200">')
                    .attr('src', url).on('load', () => URL.revokeObjectURL(url)).appendTo($box);
            });
        })
        // Skill logos: pick one from the grid, or search it
        .on('click', '[data-logo]', function () {
            $(this).attr('aria-pressed', 'true').siblings().attr('aria-pressed', 'false');
            $(this.closest('form')).find('[name=simple_icon]').val(this.dataset.logo);
        })
        .on('input', '[data-logo-search]', function () {
            const term = this.value.trim().toLowerCase();
            $(modal).find('[data-logo]').each(function () { this.hidden = !this.dataset.logo.includes(term); });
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

        const $first = $form.find('[aria-invalid]').first();
        const section = $first.closest('[data-tab]')[0];
        if (section) openTab($form.find('[aria-controls="' + section.id + '"]'));
        $first.trigger('focus');
    }

    function clearErrors($form) {
        $form.find('.crud-error').remove();
        $form.find('[aria-invalid]').removeAttr('aria-invalid aria-describedby');
    }

    // An error disappears as soon as its field is corrected
    $(modal).add(panel).on('input change', '[aria-invalid]', function () {
        $(document.getElementById(this.getAttribute('aria-describedby'))).remove();
        $(this).removeAttr('aria-invalid aria-describedby');
    });

    $(modal).add(panel).on('submit', 'form[data-crud-save]', function (event) {
        event.preventDefault();
        const dialog = event.delegateTarget;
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
            // A form in the side panel stays open, with its values as the new baseline
            if (dialog === modal) modal.close();
            else dialog.cleanForm = snapshot(dialog);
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

    // Delete and one-click actions

    $(document).on('click', '[data-crud-delete], [data-crud-action]', async function () {
        const $button = $(this);
        const method = this.dataset.crudAction || 'DELETE';
        const inPanel = panel.contains(this);
        if (this.dataset.confirm && !await ask(this.dataset.confirm, this.dataset.confirmLabel)) return;

        $button.prop('disabled', true);
        $.ajax({
            url: this.dataset.url,
            method: method === 'DELETE' ? 'DELETE' : 'POST',
            data: method === 'DELETE' ? undefined : { ...$button.data('values'), _method: method },
            dataType: 'json',
        })
            .done(data => {
                if (inPanel && method !== 'DELETE' && this.dataset.closeAfter === undefined) openIn(panel, panel.crudUrl);
                else if (panel.open) panel.close();
                toast(data.message);
                reloadList();
            })
            .fail(xhr => toast(failureMessage(xhr), 'error'))
            .always(() => $button.prop('disabled', false));
    });

    // Bulk selection. The bar is part of the list, so a reload clears it.

    const $checks = () => $list.find('[data-crud-check]');

    $list
        .on('change', '[data-crud-check-all]', function () { $checks().prop('checked', this.checked); })
        .on('change', '[data-crud-check], [data-crud-check-all]', () => {
            const total = $checks().length, count = $checks().filter(':checked').length;
            $list.find('[data-crud-check-all]').prop({ checked: count === total, indeterminate: count > 0 && count < total });
            $list.find('[data-crud-bulk]').toggleClass('hidden', !count).find('[data-count]').text(count);
        })
        .on('submit', '[data-crud-bulk] form', async function (event) {
            event.preventDefault();
            const $form = $(this);
            const count = $checks().filter(':checked').length;
            if (this.dataset.confirm && !await ask(this.dataset.confirm.replace(':count', count))) return;

            const data = $form.serializeArray();
            $checks().filter(':checked').each(function () { data.push({ name: $form.data('ids') + '[]', value: this.value }); });
            const $button = $form.find('[type=submit]').prop('disabled', true);
            $.ajax({ url: this.action, method: 'POST', data: $.param(data), dataType: 'json' })
                .done(result => { toast(result.message); reloadList(); })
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
