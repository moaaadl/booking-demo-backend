<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesOrganisateur;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class OrganizerNotificationController extends Controller
{
    use ResolvesOrganisateur;
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $notifications = Notification::where('user_id', $userId)
            ->orderBy('lu', 'asc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $data = $notifications->map(fn ($n) => [
            'id' => $n->id,
            'titre' => $n->titre,
            'message' => $n->message,
            'type' => $n->type,
            'lu' => $n->lu,
            'created_at' => $n->created_at->diffForHumans(),
        ]);

        return response()->json([
            'data' => $data,
            'unread_count' => Notification::where('user_id', $userId)->where('lu', false)->count(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function unreadCount(Request $request)
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->where('lu', false)
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    public function markRead(Request $request, $id)
    {
        Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->update(['lu' => true]);

        return response()->json(['ok' => true]);
    }

    public function markAllRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)
            ->where('lu', false)
            ->update(['lu' => true]);

        return response()->json(['ok' => true]);
    }
}
