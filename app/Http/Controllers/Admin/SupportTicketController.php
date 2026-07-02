<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use App\Notifications\SupportTicketUpdatedNotification;

class SupportTicketController extends Controller
{
    public function index(Request $request): Response
    {
        $query = SupportTicket::with('user');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        return Inertia::render('Admin/Support', [
            'tickets' => $query->latest()->paginate(20),
            'filters' => $request->only('status'),
        ]);
    }

    public function show(SupportTicket $ticket): Response
    {
        return Inertia::render('Admin/SupportDetail', [
            'ticket' => $ticket->load('user', 'repliedBy'),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => 'required|string|max:5000',
        ]);

        $ticket->update([
            'admin_reply' => $validated['admin_reply'],
            'replied_by' => Auth::id(),
            'status' => 'resolved',
        ]);

        if ($ticket->user) {
            $ticket->user->notify(new SupportTicketUpdatedNotification($ticket, 'reply'));
        }

        return redirect()->back()->with('success', 'Reply sent successfully.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
        ]);

        $ticket->update(['status' => $validated['status']]);

        if ($ticket->user) {
            $ticket->user->notify(new SupportTicketUpdatedNotification($ticket, 'status'));
        }

        return redirect()->back()->with('success', 'Ticket status updated.');
    }
}
