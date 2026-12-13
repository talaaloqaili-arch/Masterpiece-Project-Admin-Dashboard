<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);

        return view('dashboard.notifications', compact('notifications'));
    }

    /** Marks one notification read and follows its link. */
    public function open(Notification $notification)
    {
        $this->authorize('update', $notification);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        $url = $notification->data['url'] ?? null;

        // Only follow links that point back into this application.
        return $url && str_starts_with($url, url('/'))
            ? redirect()->to($url)
            : redirect()->route('notifications.index');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Notification $notification)
    {
        $this->authorize('delete', $notification);
        $notification->delete();

        return back()->with('success', 'Notification removed.');
    }
}
