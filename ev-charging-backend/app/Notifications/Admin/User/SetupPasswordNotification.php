<?php

namespace App\Notifications\Admin\User;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SetupPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     * @param string $token The password reset token.
     */
    public function __construct(private string $token)
    {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $setupUrl = rtrim(config('app.frontend_url'), '/') . '/auth/setup-password/' . $this->token . '?email=' . urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('Welcome! Setup Your Password')
            ->greeting('Hello ' . $notifiable->full_name . ',')
            ->line('An administrator has created an account for you.')
            ->line('Please click the button below to set up your password and activate your account.')
            ->action('Setup Password', $setupUrl)
            ->line('This link will expire in 60 minutes.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
