<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Services\FcmService;

class BookingNotification extends Notification
{
    use Queueable;

    protected $details;

    public function __construct($details)
    {
        $this->details = $details;
    }

    public function via($notifiable)
    {

        return ['database'];
    }

    public function toArray($notifiable)
    {

        $this->sendPushNotification($notifiable);


        return [
            'booking_id' => $this->details['booking_id'] ?? null,
            'title'      => $this->details['title'] ?? 'update of booking ',
            'message'    => $this->details['message'] ?? '',
            'status'     => $this->details['status'] ?? 'pending',
            'type'       => 'booking',
            'action_time' => now()->format('Y-m-d H:i:s'),
        ];
    }


    private function sendPushNotification($notifiable)
    {
        if ($notifiable->fcm_token) {
            $fcm = new FcmService();

            $title = $this->details['title'] ?? 'update of booking ';
            $body  = $this->details['message'] ?? '';


            $extraData = [
                'type'       => 'booking',
                'booking_id' => (string)($this->details['booking_id'] ?? '')
            ];

            $fcm->sendPush($notifiable->fcm_token, $title, $body, $extraData);
        }
    }
}
