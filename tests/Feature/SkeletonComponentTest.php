<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SkeletonComponentTest extends TestCase
{
    public function test_skeleton_parts_are_reusable_and_use_the_pastel_token(): void
    {
        $textLine = Blade::render('<x-skeleton.text-line width="w-1/2" height="h-5" />');
        $card = Blade::render('<x-skeleton.card><x-skeleton.list-item with-action /></x-skeleton.card>');

        $this->assertStringContainsString('bg-primary-100', $textLine);
        $this->assertStringContainsString('animate-pulse', $textLine);
        $this->assertStringContainsString('skeleton-card', $card);
        $this->assertStringContainsString('skeleton-list-item', $card);
        $this->assertStringContainsString('w-24', $card);
    }

    public function test_navigation_skeleton_covers_dashboard_and_primary_lists(): void
    {
        $html = Blade::render('<x-skeleton.navigation />');

        foreach (['dashboard', 'tasks', 'habits', 'money', 'search', 'generic'] as $page) {
            $this->assertStringContainsString("data-skeleton-for=\"{$page}\"", $html);
        }

        $this->assertStringContainsString('data-navigation-skeleton-screen', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }
}
