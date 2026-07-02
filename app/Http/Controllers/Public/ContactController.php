<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\User;
use App\Notifications\NewSupportTicketNotification;
use Illuminate\Support\Facades\Notification;

class ContactController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Public/Contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        $ticket = SupportTicket::create([
            'user_id' => auth()->id(),
            ...$validated,
        ]);

        $admins = User::whereIn('role', ['admin', 'super_admin'])->get();
        Notification::send($admins, new NewSupportTicketNotification($ticket));

        return redirect()->back()->with('success', 'Your message has been sent! We will get back to you soon.');
    }
}
