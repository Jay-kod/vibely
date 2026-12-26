<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ActionAlertFlashTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_and_error_flash_messages_are_shared_with_inertia_pages(): void
    {
        $this->withSession([
            'success' => 'Saved successfully.',
            'error' => 'The action failed.',
        ])->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('flash.success', 'Saved successfully.')
            ->where('flash.error', 'The action failed.')
        );
    }
}
