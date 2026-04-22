<?php
// File: app/Notifications/LetterSubmittedForReview.php

namespace App\Notifications;

use App\Models\ConfirmationLetter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LetterSubmittedForReview extends Notification implements ShouldQueue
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
            ->subject('Confirmation Letter Pending Your Review')
            ->line("A new confirmation letter for {$this->letter->employee->full_name} is awaiting your review.")
            ->line("Reference: {$this->letter->reference_number}")
            ->action('Review Letter', route('letters.show', $this->letter))
            ->line('Please review and approve or reject this letter.');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'letter_id'        => $this->letter->id,
            'reference_number' => $this->letter->reference_number,
            'employee_name'    => $this->letter->employee->full_name,
            'message'          => 'Letter submitted for review',
            'action_url'       => route('letters.show', $this->letter),
        ];
    }
}