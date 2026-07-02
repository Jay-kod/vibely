<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewSupportTicketNotification extends Notification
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
            'title' => 'New Support Ticket',
            'message' => "Ticket #{$this->ticket->id}: {$this->ticket->subject}",
            'link' => route('admin.support.show', $this->ticket->id),
            'type' => 'warning'
        ];
    }
}
