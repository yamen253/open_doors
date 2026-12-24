<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Services\FcmService;

class MessageNotification extends Notification
{
    use Queueable;

    protected $messageData;

    public function __construct($messageData)
    {
        $this->messageData = $messageData;
    }

    public function via($notifiable)
    {

        return ['database'];
    }

    public function toArray($notifiable)
    {

        $this->sendPushNotification($notifiable);


        return [
            'sender_id'   => $this->messageData['sender_id'],
            'sender_name' => $this->messageData['sender_name'],
            'title'       => 'new message by : ' . $this->messageData['sender_name'],
            'message'     => $this->messageData['content'],
            'type'        => 'chat',
            'action_time' => now()->format('Y-m-d H:i:s'),
        ];
    }


    private function sendPushNotification($notifiable)
    {

        if ($notifiable->fcm_token) {
            $fcm = new FcmService();

            $title = 'new message by : ' . $this->messageData['sender_name'];
            $body  = $this->messageData['content'];


            $extraData = [
                'type'      => 'chat',
                'sender_id' => (string)$this->messageData['sender_id']
            ];

            $fcm->sendPush($notifiable->fcm_token, $title, $body, $extraData);
        }
    }
}
