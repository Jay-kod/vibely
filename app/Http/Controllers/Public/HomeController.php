<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $announcement = Announcement::where('is_active', true)->latest()->first();

        return Inertia::render('Public/Home', [
            'announcement' => $announcement,
        ]);
    }
}
