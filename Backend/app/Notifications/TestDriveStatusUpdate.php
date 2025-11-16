<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class TestDriveStatusUpdate extends Notification
{
    //use Queueable;

    private $orderNumber;
    private $status;
    public function __construct($orderNumber, $status)
    {
        $this->orderNumber = $orderNumber;
        $this->status = $status;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        if(strtolower($this->status) == 'processing'){
            $message = 'Your test drive #' . $this->orderNumber. ' is being processing.';
        } else {
            $message = 'Your test drive #' . $this->orderNumber. ' has been '.$this->status;
        }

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
