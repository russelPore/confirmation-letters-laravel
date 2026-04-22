<?php
// File: app/Notifications/LetterRejected.php

namespace App\Notifications;

use App\Models\ConfirmationLetter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LetterRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ConfirmationLetter $letter,
        public string $reason
    ) {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirmation Letter Requires Revision')
            ->line("Your confirmation letter for {$this->letter->employee->full_name} requires revision.")
            ->line("Reference: {$this->letter->reference_number}")
            ->line("**Reason:** {$this->reason}")
            ->action('View Letter', route('letters.show', $this->letter))
            ->line('Please make the necessary changes and resubmit.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'letter_id'        => $this->letter->id,
            'reference_number' => $this->letter->reference_number,
            'employee_name'    => $this->letter->employee->full_name,
            'message'          => 'Letter rejected: ' . $this->reason,
            'action_url'       => route('letters.show', $this->letter),
        ];
    }
}