<?php

namespace Tests\Unit;

use App\Support\MascotMood;
use PHPUnit\Framework\TestCase;

class MascotMoodTest extends TestCase
{
    public function test_happy_when_all_habits_done_even_at_night(): void
    {
        $this->assertSame('happy', MascotMood::for(3, 3, 2, 23)['mood']);
    }

    public function test_sleepy_at_night(): void
    {
        $this->assertSame('sleepy', MascotMood::for(3, 1, 0, 23)['mood']);
        $this->assertSame('sleepy', MascotMood::for(0, 0, 0, 3)['mood']);
    }

    public function test_worried_when_tasks_overdue(): void
    {
        $this->assertSame('worried', MascotMood::for(3, 0, 1, 14)['mood']);
    }

    public function test_cheer_shows_progress(): void
    {
        $result = MascotMood::for(4, 1, 0, 14);
        $this->assertSame('cheer', $result['mood']);
        $this->assertStringContainsString('1 dari 4', $result['message']);
    }

    public function test_idle_defaults_and_no_habits_is_not_happy(): void
    {
        $this->assertSame('idle', MascotMood::for(0, 0, 0, 9)['mood']);
        $this->assertSame('idle', MascotMood::for(0, 0, 0, 15)['mood']);
    }
}
