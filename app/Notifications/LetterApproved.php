<?php
// File: app/Notifications/LetterApproved.php

namespace App\Notifications;

use App\Models\ConfirmationLetter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LetterApproved extends Notification implements ShouldQueue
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
            ->subject('Confirmation Letter Approved')
            ->line("Your confirmation letter for {$this->letter->employee->full_name} has been approved!")
            ->line("Reference: {$this->letter->reference_number}")
            ->action('View Letter', route('letters.show', $this->letter))
            ->line('The letter is now ready for signing.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'letter_id'        => $this->letter->id,
            'reference_number' => $this->letter->reference_number,
            'employee_name'    => $this->letter->employee->full_name,
            'message'          => 'Letter approved',
            'action_url'       => route('letters.show', $this->letter),
        ];
    }
}