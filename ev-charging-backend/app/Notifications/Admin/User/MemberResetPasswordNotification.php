<?php

namespace App\Notifications\Admin\User;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemberResetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(private string $token) {}

    /**
     * Get the notification's delivery channels.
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
        // Reuse the setup-password page
        $url = rtrim(config('app.frontend_url'), '/') . '/auth/member-reset-password/' . $this->token . '?email=' . urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('Password Reset Request')
            ->greeting('Hi ' . $notifiable->full_name . ',')
            ->line('An administrator has requested a password reset for your account.')
            ->line('Please click the button below to set a new password.')
            ->action('Reset Password', $url) 
            ->line('This link is valid for 60 minutes.')
            ->line('If you did not request this change, please contact support immediately.');
    }
}
