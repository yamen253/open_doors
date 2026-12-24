<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{

public function index()
{

    $notifications = auth()->user()->notifications()->paginate(15);


    $notifications->getCollection()->transform(function ($n) {
        $data = $n->data;

        $type = 'booking';
        if (isset($data['type'])) {
            $type = $data['type'];
        } elseif (str_contains($n->type, 'MessageNotification')) {
            $type = 'chat';
        }

        return [
            'id'          => $n->id,
            'type'        => $type,
            'title'       => $data['title']   ?? 'new notification ',
            'message'     => $data['message'] ?? ($data['content'] ?? ''),
            'booking_id'  => $data['booking_id'] ?? null,
            'sender_id'   => $data['sender_id']  ?? null,
            'status'      => $data['status']     ?? null,
            'read_at'     => $n->read_at,
            'created_at'  => $n->created_at->diffForHumans(),
        ];
    });

    return response()->json([
        'status' => 'success',
        'data'   => $notifications
    ]);
}



public function markAsRead($id)
{

    $notification = auth()->user()->notifications()->where('id', $id)->first();

    if (!$notification) {
        return response()->json(['message' => 'the notification is not found '], 404);
    }

    $notification->markAsRead();

    return response()->json([
        'status'  => 'success',
        'message' => 'the notification is update to be read '
    ]);
}



    public function markAllAsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();

        return response()->json([
            'status'  => 'success',
            'message' => 'all notifications are read now '
        ]);
    }


    public function unreadCount()
    {
        return response()->json([
            'unread_count' => auth()->user()->unreadNotifications->count()
        ]);
    }



public function destroy($id)
{

    $notification = auth()->user()->notifications()->where('id', $id)->first();

    if (!$notification) {
        return response()->json(['message' => 'the notification is not exites '], 404);
    }

    $notification->delete();

    return response()->json([
        'status'  => 'success',
        'message' => 'the notification is deleted succesfully '
    ]);
}

}
