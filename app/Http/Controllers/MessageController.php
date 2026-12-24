<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{

    public function index()
    {
        $currentUserId = Auth::id();

        $chats = Message::where('sender_id', $currentUserId)
            ->orWhere('receiver_id', $currentUserId)
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy(function ($message) use ($currentUserId) {

                return $message->sender_id === $currentUserId ? $message->receiver_id : $message->sender_id;
            })
            ->map(function ($group) use ($currentUserId) {
                $lastMessage = $group->first();
                $otherUser = $lastMessage->sender_id === $currentUserId ? $lastMessage->receiver : $lastMessage->sender;

                return [
                    'other_user_id' => $otherUser->id,
                    'other_user_first_name' => $otherUser->first_name,
                    'other_user_last_name' => $otherUser->last_name,
                    'other_user_type' => $otherUser->user_type,
                    'last_message' => $lastMessage->content,
                    'last_message_time' => $lastMessage->created_at->diffForHumans(),
                    'unread_count' => $group->where('receiver_id', $currentUserId)->where('is_read', false)->count(),
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $chats->values()
        ]);
    }


    public function show($otherUserId)
    {
        $currentUserId = Auth::id();

        $messages = Message::where(function ($query) use ($currentUserId, $otherUserId) {
            $query->where('sender_id', $currentUserId)->where('receiver_id', $otherUserId);
        })->orWhere(function ($query) use ($currentUserId, $otherUserId) {
            $query->where('sender_id', $otherUserId)->where('receiver_id', $currentUserId);
        })
        ->orderBy('created_at', 'asc')
        ->get();


        Message::where('receiver_id', $currentUserId)
               ->where('sender_id', $otherUserId)
               ->where('is_read', false)
               ->update(['is_read' => true]);

        return response()->json([
            'status' => 'success',
            'data' => $messages
        ]);
    }



public function store(Request $request)
{

    $request->validate([
        'receiver_id' => 'required|exists:users,id',
        'content'     => 'required|string',
    ]);

    $sender = auth()->user();
    $receiver = \App\Models\User::find($request->receiver_id);


    if ($sender->id === (int) $request->receiver_id) {
        return response()->json([
            'status' => 'error',
            'message' => 'sorry , you cannot message yourself '
        ], 400);
    }


    if ($sender->user_type === $receiver->user_type) {
        $errorMsg = ($sender->user_type === 'tenant')
            ? 'if you tenant you have message owners only '
            : 'if you owner you have message tenants only';

        return response()->json([
            'status' => 'error',
            'message' => $errorMsg
        ], 403);
    }

    try {

        $message = \App\Models\Message::create([
            'sender_id'   => $sender->id,
            'receiver_id' => $receiver->id,
            'content'     => $request->content,
            'is_read'     => false,
        ]);


        $receiver->notify(new \App\Notifications\MessageNotification([
            'sender_id'   => $sender->id,
            'sender_name' => $sender->first_name . ' ' . $sender->last_name,
            'content'     => \Illuminate\Support\Str::limit($request->content, 60),
        ]));


        return response()->json([
            'status' => 'success',
            'message' => 'the message is send succesfully ',
            'data' => $message
        ], 201);

    } catch (\Exception $e) {

        return response()->json([
            'status' => 'error',
            'message' => 'you have an erore during send message ' . $e->getMessage()
        ], 500);
    }
}


    public function destroy($id)
    {
        $message = Message::where('id', $id)
                          ->where('sender_id', Auth::id())
                          ->first();

        if (!$message) {
            return response()->json(['message' => 'the message is not exites , or you cannot delete this message '], 404);
        }

        $message->delete();

        return response()->json(['message' => 'the message is deleted succesfully ']);
    }


    public function unreadCount()
    {
        $count = Message::where('receiver_id', Auth::id())
                        ->where('is_read', false)
                        ->count();

        return response()->json(['unread_total' => $count]);
    }


public function deleteConversation($otherUserId)
{
    $currentUserId = Auth::id();


    Message::where(function ($query) use ($currentUserId, $otherUserId) {
        $query->where('sender_id', $currentUserId)->where('receiver_id', $otherUserId);
    })->orWhere(function ($query) use ($currentUserId, $otherUserId) {
        $query->where('sender_id', $otherUserId)->where('receiver_id', $currentUserId);
    })->delete();

    return response()->json([
        'status' => 'success',
        'message' => 'the conversation is deleted succesfully '
    ]);
}
}
