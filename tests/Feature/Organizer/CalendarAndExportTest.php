<?php

declare(strict_types=1);

namespace Tests\Feature\Organizer;

use App\Core\Actions\CreateHousehold;
use App\Core\Models\Household;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Organizer\Enums\EventKind;
use App\Modules\Organizer\Livewire\Calendar\Index as CalendarIndex;
use App\Modules\Organizer\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class CalendarAndExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'email_verified_at' => now(),
            'password' => bcrypt('password123'),
        ]);

        $this->household = app(CreateHousehold::class)->handle(
            $this->user,
            'Keluarga Budi',
            1,
            'Asia/Jakarta'
        );
        $this->household->onboarded_at = now();
        $this->household->save();

        app(HouseholdContext::class)->use($this->household);
    }

    public function test_calendar_index_renders_and_creates_quick_event(): void
    {
        $this->actingAs($this->user);

        Livewire::test(CalendarIndex::class)
            ->set('eventTitle', 'Ulang Tahun Ani')
            ->set('eventKind', 'birthday')
            ->set('eventStartDate', '2026-11-20')
            ->call('createQuickEvent');

        $this->assertDatabaseHas('org_events', [
            'household_id' => $this->household->id,
            'title' => 'Ulang Tahun Ani',
            'rrule' => 'FREQ=YEARLY',
        ]);
    }

    public function test_ics_export_returns_valid_icalendar_feed(): void
    {
        $this->actingAs($this->user);

        app(HouseholdContext::class)->runInContext($this->household, function () {
            Event::create([
                'household_id' => $this->household->id,
                'created_by' => $this->user->id,
                'kind' => EventKind::Event,
                'title' => 'Kontrol Rutin Dokter Anak',
                'all_day' => true,
                'start_date' => '2026-11-15',
                'end_date' => '2026-11-16',
                'location' => 'RSIA Bunda',
            ]);
        });

        $response = $this->get('/calendar/export?from=2026-11-01&to=2026-11-30');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $content = (string) $response->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $content);
        $this->assertStringContainsString('CALSCALE:GREGORIAN', $content);
        $this->assertStringContainsString('METHOD:PUBLISH', $content);
        $this->assertStringContainsString('X-WR-TIMEZONE:Asia/Jakarta', $content);
        $this->assertStringContainsString('SUMMARY:Kontrol Rutin Dokter Anak', $content);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20261115', $content);
        $this->assertStringContainsString('DTEND;VALUE=DATE:20261117', $content);
        $this->assertStringNotContainsString('TZID=Asia/Jakarta;VALUE=DATE', $content);
        $this->assertStringContainsString('END:VCALENDAR', $content);
    }

    public function test_ics_export_formats_timed_events_with_timezone(): void
    {
        $this->actingAs($this->user);

        app(HouseholdContext::class)->runInContext($this->household, function () {
            Event::create([
                'household_id' => $this->household->id,
                'created_by' => $this->user->id,
                'kind' => EventKind::Event,
                'title' => 'Rapat Sekolah',
                'all_day' => false,
                'start_date' => '2026-11-20',
                'end_date' => '2026-11-20',
                'start_at' => '2026-11-20 02:00:00',
                'end_at' => '2026-11-20 03:30:00',
            ]);
        });

        $response = $this->get('/calendar/export?from=2026-11-01&to=2026-11-30');

        $response->assertOk();
        $content = (string) $response->getContent();
        $this->assertStringContainsString('BEGIN:VTIMEZONE', $content);
        $this->assertStringContainsString('TZID:Asia/Jakarta', $content);
        $this->assertStringContainsString('DTSTART;TZID=Asia/Jakarta:20261120T090000', $content);
        $this->assertStringContainsString('DTEND;TZID=Asia/Jakarta:20261120T103000', $content);
    }

    public function test_public_calendar_feed_works_without_auth_and_rejects_invalid_or_revoked_token(): void
    {
        $token = str_repeat('aB12', 12);
        $this->household->calendar_feed_token = $token;
        $this->household->save();

        $eventDate = now('Asia/Jakarta')->addDays(5)->toDateString();

        app(HouseholdContext::class)->runInContext($this->household, function () use ($eventDate) {
            Event::create([
                'household_id' => $this->household->id,
                'created_by' => $this->user->id,
                'kind' => EventKind::Event,
                'title' => 'Arisan Keluarga',
                'all_day' => true,
                'start_date' => $eventDate,
                'end_date' => $eventDate,
            ]);
        });

        // Clear household context and ensure guest request succeeds
        app(HouseholdContext::class)->forget();

        $response = $this->get("/calendar/feed/{$token}.ics");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('SUMMARY:Arisan Keluarga', (string) $response->getContent());

        // Invalid token returns 404
        $this->get('/calendar/feed/'.str_repeat('z', 48).'.ics')->assertNotFound();

        // Revoked token returns 404
        $this->household->calendar_feed_token = null;
        $this->household->save();

        $this->get("/calendar/feed/{$token}.ics")->assertNotFound();
    }

    public function test_calendar_index_can_enable_regenerate_and_disable_feed_token(): void
    {
        $this->actingAs($this->user);

        Livewire::test(CalendarIndex::class)
            ->call('enableCalendarFeed');

        $this->household->refresh();
        $firstToken = $this->household->calendar_feed_token;
        $this->assertNotNull($firstToken);
        $this->assertSame(48, strlen($firstToken));

        Livewire::test(CalendarIndex::class)
            ->call('regenerateCalendarFeed');

        $this->household->refresh();
        $secondToken = $this->household->calendar_feed_token;
        $this->assertNotNull($secondToken);
        $this->assertNotSame($firstToken, $secondToken);

        Livewire::test(CalendarIndex::class)
            ->call('disableCalendarFeed');

        $this->household->refresh();
        $this->assertNull($this->household->calendar_feed_token);
    }
}
