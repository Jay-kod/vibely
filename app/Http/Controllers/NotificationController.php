<?php

namespace App\Http\Controllers;

use App\Notifications\NewUserRegisteredNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function userIndex(Request $request): Response
    {
        $notifications = $request->user()->notifications()
            ->where('type', '!=', NewUserRegisteredNotification::class)
            ->paginate(20);

        return Inertia::render('User/Notifications', [
            'notifications' => $notifications,
        ]);
    }

    public function adminIndex(Request $request): Response
    {
        return Inertia::render('Admin/Notifications', [
            'notifications' => $request->user()->notifications()->paginate(20),
        ]);
    }

    /**
     * Mark all unread notifications as read for the authenticated user.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['success' => true]);
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json(['success' => true]);
    }
}
