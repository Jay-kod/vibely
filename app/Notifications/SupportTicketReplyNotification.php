<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SupportTicketReplyNotification extends Notification
{
    use Queueable;

    public $ticket;

    public function __construct(SupportTicket $ticket)
    {
        $this->ticket = $ticket;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => "New Reply on Ticket #{$this->ticket->id}",
            'message' => "The user has added a new reply to their ticket.",
            'link' => route('admin.support.show', $this->ticket->id),
            'type' => 'info'
        ];
    }
}
