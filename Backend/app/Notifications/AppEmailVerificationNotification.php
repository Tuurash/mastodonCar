<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class AppEmailVerificationNotification extends Notification
{
    //use Queueable;

    public function __construct()
    {
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->greeting('Hello '.$notifiable->name)
            ->line('Please enter the code:'.$notifiable->verification_code)
            ->line('Thank you for using our application!');



        $array['view'] = 'emails.app_verification';
        $array['subject'] = 'Email Verification';
        $array['content'] = 'Please enter the code:'.$notifiable->verification_code;


        /* return (new MailMessage)
            ->view('emails.app_verification', ['array' => $array])
            ->subject('Email Verification - ').env('APP_NAME'); */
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
