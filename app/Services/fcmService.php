<?php

namespace App\Services;

use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FcmService
{
    protected $messaging;

    public function __construct()
    {

        $this->messaging = app('firebase.messaging');
    }


    public function sendPush($token, $title, $body, $data = [])
    {

        if (!$token) {
            \Log::warning("try to send notification without fcm token  ");
            return false;
        }

        try {

            $notification = Notification::create($title, $body);


            $message = CloudMessage::withTarget('token', $token)
                ->withNotification($notification)
                ->withData($data);


            $this->messaging->send($message);

            return true;
        } catch (\Exception $e) {

            \Log::error("FCM Send Error: " . $e->getMessage());
            return false;
        }
    }
}
