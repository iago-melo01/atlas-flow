<?php

namespace Tests\Feature\Habit;

use App\Enums\CadenceType;
use App\Models\Habits\Habit;
use App\Models\User;
use App\Services\Habit\HabitStreakCalculator;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitCheckInTest extends TestCase
{
    use RefreshDatabase;

    private function url(Habit $habit): string
    {
        return "/api/habit/{$habit->uuid}/checkin";
    }

    private function test_de_streak(): void {
        $habit = new Habit(['cadence_type' => CadenceType::DAILY]);
        $today = CarbonImmutable::parse('2026-12-16');
        $since = CarbonImmutable::parse('2026-01-04');

        $streak = (new HabitStreakCalculator())->calculate($habit,
        ['2026-12-14', '2026-12-15', '2026-12-16'],
        $today,
        $since,
        );

        $this->assertSame(3, $streak);
    }

}
