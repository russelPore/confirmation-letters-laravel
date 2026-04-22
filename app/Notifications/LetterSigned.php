<?php
// File: app/Notifications/LetterSigned.php

namespace App\Notifications;

use App\Models\ConfirmationLetter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LetterSigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ConfirmationLetter $letter)
    {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Confirmation Letter is Ready')
            ->line("Congratulations! Your employment confirmation letter has been signed and is now official.")
            ->line("Reference: {$this->letter->reference_number}")
            ->action('Download Letter', route('letters.download', $this->letter))
            ->line('You can download your signed confirmation letter using the button above.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'letter_id'        => $this->letter->id,
            'reference_number' => $this->letter->reference_number,
            'employee_name'    => $this->letter->employee->full_name,
            'message'          => 'Letter signed and ready',
            'action_url'       => route('letters.show', $this->letter),
        ];
    }
}