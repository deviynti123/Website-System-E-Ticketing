<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Buka notifikasi: tandai sudah dibaca, lalu arahkan ke halaman terkait. */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        return redirect()->to($item->data['url'] ?? route('dashboard'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    /** Hapus semua notifikasi milik pengguna yang sedang login. */
    public function clear(Request $request): RedirectResponse
    {
        $request->user()->notifications()->delete();

        return back();
    }
}
