<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\Item;

/** Items page: the products / services that are suggested in document lines. */
final class ItemController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = mb_substr($request->string('q'), 0, 100);
        View::render('items/index', [
            'title' => 'Products & Services',
            'user' => $user,
            'organization' => $org,
            'items' => Item::all((int) $org['id'], $search),
            'search' => $search,
            'breadcrumbs' => [['label' => 'Products & Services']],
        ]);
    }

    public function store(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $added = 0;
        // One item per line, so several can be added at once.
        foreach (preg_split('/\r\n|\r|\n/', (string) $request->input('names', '')) ?: [] as $name) {
            $added += Item::create((int) $org['id'], (string) $name) ? 1 : 0;
        }
        Session::toast($added ? 'success' : 'error', $added ? sprintf('%d item(s) added.', $added) : 'Type an item name that is not in the list yet.');
        redirect('/items');
    }

    public function update(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        Item::rename((int) $org['id'], (int) $request->string('id'), $request->string('name'));
        Session::toast('success', 'Item saved.');
        redirect('/items');
    }

    public function delete(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        Item::delete((int) $org['id'], (int) $request->string('id'));
        Session::toast('success', 'Item removed.');
        redirect('/items');
    }
}
