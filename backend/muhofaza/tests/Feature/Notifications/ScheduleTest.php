<?php

namespace Tests\Feature\Notifications;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    public function test_exam_notifications_run_daily_at_eight_tashkent_time(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains((string) $e->command, 'exams:check-notifications'));

        $this->assertNotNull($event, 'exams:check-notifications rejalashtirilmagan');
        $this->assertSame('0 8 * * *', $event->expression);
        $this->assertSame('Asia/Tashkent', $event->timezone);
    }
}
