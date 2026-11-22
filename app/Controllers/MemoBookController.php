<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\MemoBook;
use App\Models\Salesman;

/** Memo Book Management: issue receipt books to salesmen and trace any page number. */
final class MemoBookController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $track = trim(mb_substr($request->string('track'), 0, 30));
        $search = trim(mb_substr($request->string('q'), 0, 60));
        View::render('memo/index', [
            'title' => 'Memo books',
            'user' => $user,
            'organization' => $org,
            'salesmen' => Salesman::options((int) $org['id']),
            'track' => $track,
            'found' => $track !== '' ? MemoBook::track((int) $org['id'], $track) : null,
            'books' => MemoBook::all((int) $org['id'], $search),
            'search' => $search,
            'issued' => (int) $request->string('issued'),
            'editing' => (int) $request->string('edit') > 0 ? MemoBook::find((int) $org['id'], (int) $request->string('edit')) : null,
            'breadcrumbs' => [['label' => 'Memo books']],
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $in = [
            'salesman_id' => $request->string('salesman_id'),
            'whatsapp' => $request->string('whatsapp'),
            'book_number' => $request->string('book_number'),
            'start_page' => $request->string('start_page'),
            'capacity' => $request->string('capacity'),
        ];
        $result = MemoBook::issue((int) $org['id'], (int) $user['id'], $in);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $in);
            Session::toast('error', 'Please check the highlighted fields.');
            redirect('/memo-books');
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], 'memo_book.issued', ['id' => $result['id'], 'book' => $in['book_number']], $request->ip);
        Session::toast('success', 'Book ' . $in['book_number'] . ' issued.');
        redirect('/memo-books?issued=' . (int) $result['id']);
    }

    /** Corrects an issued book (the voucher shows the new details). */
    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $in = [
            'salesman_id' => $request->string('salesman_id'),
            'whatsapp' => $request->string('whatsapp'),
            'book_number' => $request->string('book_number'),
            'start_page' => $request->string('start_page'),
            'capacity' => $request->string('capacity'),
        ];
        $result = MemoBook::update((int) $org['id'], (int) $user['id'], $id, $in);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $in);
            Session::toast('error', 'Please check the highlighted fields.');
            redirect('/memo-books?edit=' . $id);
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], 'memo_book.updated', ['id' => $id], $request->ip);
        Session::toast('success', 'Book ' . $in['book_number'] . ' updated.');
        redirect('/memo-books?issued=' . $id);
    }

    /** Stamp printed on the memo book issue vouchers, uploaded on this page. */
    public function stamp(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        if ($request->string('remove') === '1') {
            \App\Core\Uploader::deleteStamp($org['memo_stamp_path'] ?? null);
            \App\Core\Database::pdo()->prepare('UPDATE organizations SET memo_stamp_path = NULL, memo_stamp_mime = NULL WHERE id = ?')->execute([(int) $org['id']]);
            Session::toast('success', 'Voucher stamp removed.');
            redirect('/memo-books');
        }
        $file = $request->file('stamp');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::toast('error', 'Choose an image of the stamp.');
            redirect('/memo-books');
        }
        $stored = \App\Core\Uploader::storeStamp($file, (int) $org['id']);
        if (!$stored['ok']) {
            Session::toast('error', $stored['error']);
            redirect('/memo-books');
        }
        \App\Core\Uploader::deleteStamp($org['memo_stamp_path'] ?? null);
        \App\Core\Database::pdo()->prepare('UPDATE organizations SET memo_stamp_path = ?, memo_stamp_mime = ? WHERE id = ?')->execute([$stored['path'], $stored['mime'], (int) $org['id']]);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'memo_book.stamp', [], $request->ip);
        Session::toast('success', 'Voucher stamp saved.');
        redirect('/memo-books');
    }

    /** Custody receipt voucher (English) with a QR code; ?pdf=1 downloads it as PDF, ?print=1 prints it. */
    public function voucher(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $book = MemoBook::find((int) $org['id'], (int) $request->string('id'));
        if (!$book) {
            Session::toast('error', 'Book not found.');
            redirect('/memo-books');
        }
        View::render('memo/voucher', [
            'title' => 'Voucher ' . $book['voucher_number'],
            'organization' => $org,
            'book' => $book,
            'isPdf' => $request->string('pdf') === '1',
            'autoPrint' => $request->string('print') === '1',
        ], null);
    }

    public function delete(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        MemoBook::delete((int) $org['id'], $id);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'memo_book.deleted', ['id' => $id], $request->ip);
        Session::toast('success', 'Book removed from the list.');
        redirect('/memo-books');
    }
}
