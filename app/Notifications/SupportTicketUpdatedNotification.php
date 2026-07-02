<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SupportTicketUpdatedNotification extends Notification
{
    use Queueable;

    public $ticket;
    public $updateType; // 'status' or 'reply'

    public function __construct(SupportTicket $ticket, $updateType = 'reply')
    {
        $this->ticket = $ticket;
        $this->updateType = $updateType;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $message = $this->updateType === 'reply' 
            ? 'Support has replied to your ticket.' 
            : "Your ticket status changed to {$this->ticket->status}.";

        return [
            'title' => "Ticket #{$this->ticket->id} Updated",
            'message' => $message,
            'link' => '#', // Since users don't have a dedicated ticket view page right now
            'type' => 'info'
        ];
    }
}
