<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class TestDriveScheduleUpdate extends Notification
{
    //use Queueable;

    private $orderNumber;
    private $status;
    private $newDateTime;
    public function __construct($orderNumber, $status, $newDateTime)
    {
        $this->orderNumber = $orderNumber;
        $this->status = $status;
        $this->newDateTime = $newDateTime;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $message = 'Your test drive #' . $this->orderNumber. ' has been rescheduled on '.$this->newDateTime;

        return (new MailMessage)
            ->greeting('Hello '.$notifiable->name)
            ->line($message)
            ->line('Thank you!');
    }

    public function toArray($notifiable)
    {
        return [
            //
        ];
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return @$this->from($this->from_email, $this->site_title)->view('layouts.mail')->with('msg', $this->message);
    }
}
