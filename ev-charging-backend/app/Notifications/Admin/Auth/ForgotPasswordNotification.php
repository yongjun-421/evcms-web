<?php

namespace App\Notifications\Admin\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ForgotPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     * Accept the password reset token upon instantiation.
     */
    public function __construct(private string $token)
    {
        //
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

        // Construct the precise frontend password reset URL using the provided token.
        $resetUrl = rtrim(config('app.frontend_url'), '/') . '/auth/reset-password/' . $this->token . '?email=' . urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('Reset Your Password')
            ->greeting('Hello ' . $notifiable->full_name . ',')
            ->line('You are receiving this email because we received a password reset request for your account.')
            ->line('This password reset link will expire in 60 minutes.')
            ->action('Reset Password', $resetUrl)
            ->line('If you did not request a password reset, you can safely ignore this email. However, if you have security concerns, please contact our support team immediately.');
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
