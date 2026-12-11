<?php

namespace App\Notifications\Admin\User;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeMemberNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @param string $token The password reset token for account activation.
     */
    public function __construct(private string $token) {}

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
        $url = rtrim(config('app.frontend_url'), '/') . '/auth/member-setup-password/' . $this->token . '?email=' . urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('Welcome to EV Charging! Activate Your Account')
            ->greeting('Hi ' . $notifiable->full_name . '!')
            ->line('Welcome aboard! Your membership account has been successfully created.')
            ->line('To start charging and enjoying our services, please set up your password by clicking the button below.')
            ->action('Activate Account', $url)
            ->line('This link is valid for 60 minutes.')
            ->line('If you have any questions, feel free to reply to this email.');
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
