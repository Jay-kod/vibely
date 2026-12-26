<?php

namespace App\Mail;

use App\Models\User;
use App\Models\WorkspaceInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WorkspaceInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public WorkspaceInvitation $invitation,
        public User $inviter
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Invitation to join {$this->invitation->workspace->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.workspace-invitation',
            with: [
                'workspaceName' => $this->invitation->workspace->name,
                'inviterName' => $this->inviter->name,
                'role' => $this->invitation->role,
                'acceptUrl' => route('user.workspaces.invitations.show', $this->invitation->token),
                'rejectUrl' => route('user.workspaces.invitations.show', $this->invitation->token),
            ],
        );
    }
}
