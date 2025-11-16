<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class TestDriveConfirmation extends Notification
{
    //use Queueable;

    private $orderNumber;
    public function __construct($orderNumber)
    {
        $this->orderNumber = $orderNumber;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->greeting('Hello '.$notifiable->name)
            ->line('Your test drive order number: #'.$this->orderNumber)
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
