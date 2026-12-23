<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        $q = $r->user()->notifications();
        if ($r->query('filter') === 'unread') {
            $q = $r->user()->unreadNotifications();
        }
        return view('notifications.index', ['notifications' => $q->paginate(25)->withQueryString()]);
    }

    /** Opening an alert marks it read and goes to the record it is about. */
    public function read(Request $r, string $id)
    {
        $n = $r->user()->notifications()->findOrFail($id);
        $n->markAsRead();
        return redirect($n->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $r)
    {
        $r->user()->unreadNotifications->markAsRead();
        return back();
    }
}
