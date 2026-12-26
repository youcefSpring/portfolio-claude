<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Responses for single-page CRUD screens driven by public/js/admin-crud.js.
 *
 * AJAX requests get JSON; ordinary requests keep working with redirects, so
 * bookmarks, new tabs and form posts without JavaScript are never dead ends.
 */
trait RespondsToCrud
{
    /**
     * A rendered fragment: the list, a form for the modal, or a details panel.
     */
    protected function fragment(string $view, array $data = [], string $title = ''): JsonResponse
    {
        // The full page and the fragment share a URL, so the browser must not
        // cache the JSON and show it when the user presses Back.
        return response()
            ->json(['title' => $title, 'html' => view($view, $data)->render()])
            ->header('Cache-Control', 'no-store')
            ->header('Vary', 'X-Requested-With');
    }

    /**
     * Send a direct visit to the list page, which then opens the given item.
     * $open is "create", "show:{key}" or "edit:{key}".
     */
    protected function openOnIndex(string $indexRoute, string $open): RedirectResponse
    {
        return redirect()->route($indexRoute, ['open' => $open]);
    }

    /**
     * The outcome of a create, update or delete.
     */
    protected function outcome(Request $request, string $indexRoute, string $message, bool $ok = true): JsonResponse|RedirectResponse
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message], $ok ? 200 : 409);
        }

        return redirect()->route($indexRoute)->with($ok ? 'success' : 'error', $message);
    }
}
