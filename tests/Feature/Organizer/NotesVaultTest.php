<?php

declare(strict_types=1);

namespace Tests\Feature\Organizer;

use App\Core\Actions\CreateHousehold;
use App\Core\Models\Household;
use App\Core\Models\HouseholdMember;
use App\Core\Support\HouseholdContext;
use App\Models\User;
use App\Modules\Finance\Models\TelegramLink;
use App\Modules\Finance\Services\TelegramBotService;
use App\Modules\Organizer\Enums\NoteType;
use App\Modules\Organizer\Livewire\Notes\Editor as NoteEditor;
use App\Modules\Organizer\Livewire\Notes\Index as NotesIndex;
use App\Modules\Organizer\Livewire\Notes\NoteMediaAttachments;
use App\Modules\Organizer\Models\Note;
use App\Modules\Organizer\Models\NoteCategory;
use App\Modules\Organizer\Models\NoteLink;
use App\Modules\Organizer\Services\NoteCategorySeeder;
use App\Modules\Organizer\Services\NoteLinkInspector;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

final class NotesVaultTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $partner;
    private Household $household;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('note_media');

        $this->user = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'email_verified_at' => now(),
            'password' => bcrypt('password123'),
        ]);

        $this->partner = User::create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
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

        HouseholdMember::create([
            'household_id' => $this->household->id,
            'user_id' => $this->partner->id,
            'role' => 'partner',
            'slot' => 2,
            'color' => '#28543e',
            'joined_at' => now(),
        ]);

        app(HouseholdContext::class)->use($this->household);
    }

    public function test_default_categories_seeded_and_crud_filtering_sorting_works(): void
    {
        $this->actingAs($this->user);

        Livewire::test(NotesIndex::class)
            ->assertSee('Tempat & Wisata')
            ->assertSee('Resep & Kuliner')
            ->set('newCategoryName', 'DIY Rumah')
            ->set('newCategoryColor', 'indigo')
            ->call('createCategory')
            ->assertSee('DIY Rumah');

        $this->assertDatabaseHas('org_note_categories', [
            'household_id' => $this->household->id,
            'name' => 'DIY Rumah',
            'slug' => 'diy-rumah',
        ]);

        $cat = NoteCategory::query()
            ->where('household_id', $this->household->id)
            ->where('slug', 'tempat-wisata')
            ->firstOrFail();

        $favNote = Note::create([
            'household_id' => $this->household->id,
            'category_id' => $cat->id,
            'created_by' => $this->user->id,
            'type' => NoteType::Text,
            'title' => 'Alfa Cafe',
            'is_favorite' => true,
        ]);

        $otherNote = Note::create([
            'household_id' => $this->household->id,
            'created_by' => $this->user->id,
            'type' => NoteType::Text,
            'title' => 'Zebra Note',
            'is_favorite' => false,
        ]);

        NoteLink::create([
            'household_id' => $this->household->id,
            'note_id' => $favNote->id,
            'url' => 'https://maps.app.goo.gl/abc123',
            'title' => 'Lokasi Alfa',
            'kind' => 'google_maps',
            'sort_order' => 1,
        ]);

        Livewire::test(NotesIndex::class)
            ->set('contentFilter', 'maps')
            ->assertSee('Alfa Cafe')
            ->assertDontSee('Zebra Note');

        Livewire::test(NotesIndex::class)
            ->set('contentFilter', 'favorites')
            ->assertSee('Alfa Cafe')
            ->assertDontSee('Zebra Note');

        Livewire::test(NotesIndex::class)
            ->set('search', 'Lokasi Alfa')
            ->assertSee('Alfa Cafe')
            ->assertDontSee('Zebra Note');

        Livewire::test(NotesIndex::class)
            ->set('sortBy', 'title_asc')
            ->assertSeeInOrder(['Alfa Cafe', 'Zebra Note']);

        $this->assertTrue($otherNote->exists);
    }

    public function test_link_inspector_detects_platforms_extracts_coords_and_rejects_bad_schemes(): void
    {
        $inspector = app(NoteLinkInspector::class);

        $maps = $inspector->inspect('https://www.google.com/maps/place/Monas/@-6.1753924,106.8249641,17z');
        $this->assertSame('google_maps', $maps['kind']);
        $this->assertEqualsWithDelta(-6.1753924, (float) $maps['latitude'], 0.0001);
        $this->assertEqualsWithDelta(106.8249641, (float) $maps['longitude'], 0.0001);

        $yt = $inspector->inspect('https://youtu.be/dQw4w9WgXcQ');
        $this->assertSame('youtube', $yt['kind']);

        $web = $inspector->inspect('https://example.com/artikel');
        $this->assertSame('web', $web['kind']);

        $this->expectException(InvalidArgumentException::class);
        $inspector->inspect('javascript:alert(1)');
    }

    public function test_note_media_upload_and_private_note_authorization(): void
    {
        $this->actingAs($this->user);

        $note = Note::create([
            'household_id' => $this->household->id,
            'created_by' => $this->user->id,
            'type' => NoteType::Text,
            'title' => 'Catatan Rahasia',
            'is_private' => true,
        ]);

        $image = UploadedFile::fake()->image('foto-rumah.jpg', 320, 240);
        $pdf = UploadedFile::fake()->createWithContent('dokumen.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");

        Livewire::test(NoteMediaAttachments::class, ['noteId' => $note->id])
            ->set('files', [$image, $pdf])
            ->assertSee('2 lampiran berhasil diunggah.');

        $mediaItems = $note->fresh('media')->getMedia('attachments');
        $this->assertCount(2, $mediaItems);

        $firstMedia = $mediaItems->first();
        $this->assertNotNull($firstMedia);

        // Creator can access private note media
        $this->get(route('organizer.notes.media.show', $firstMedia->id))->assertOk();

        // Partner in same household gets 403 on private note media
        $this->actingAs($this->partner)
            ->get(route('organizer.notes.media.show', $firstMedia->id))
            ->assertForbidden();

        // Trashed note media returns 404 even to creator
        $note->delete();
        $this->actingAs($this->user)
            ->get(route('organizer.notes.media.show', $firstMedia->id))
            ->assertNotFound();
    }

    public function test_recurring_note_reminder_schedules_cancels_and_rolls_forward(): void
    {
        $this->actingAs($this->user);

        $tomorrow = CarbonImmutable::now('Asia/Jakarta')->addDay()->toDateString();

        Livewire::test(NoteEditor::class)
            ->set('title', 'Cek Filter Air')
            ->set('body', 'Bersihkan cartridge filter dapur')
            ->set('reminder_enabled', true)
            ->set('reminder_date', $tomorrow)
            ->set('reminder_time', '08:00')
            ->set('reminder_rrule', 'FREQ=MONTHLY')
            ->call('save');

        /** @var Note $note */
        $note = Note::query()->where('title', 'Cek Filter Air')->firstOrFail();
        $this->assertTrue($note->reminder_enabled);
        $this->assertSame('FREQ=MONTHLY', $note->reminder_rrule);

        $this->assertDatabaseHas('reminders', [
            'household_id' => $this->household->id,
            'remindable_type' => $note->getMorphClass(),
            'remindable_id' => $note->id,
            'key' => 'note_reminder',
            'status' => 'scheduled',
        ]);

        // Simulate past due reminder and run roll command
        $pastUtc = CarbonImmutable::now('UTC')->subHour();
        $note->reminder_next_at = $pastUtc;
        $note->save();

        $this->artisan('organizer:roll-note-reminders')->assertSuccessful();

        $note->refresh();
        $this->assertNotNull($note->reminder_next_at);
        $this->assertTrue($note->reminder_next_at->greaterThan(CarbonImmutable::now('UTC')));

        // Archiving cancels the reminder
        Livewire::test(NotesIndex::class)->call('archive', $note->id);

        $this->assertDatabaseHas('reminders', [
            'remindable_id' => $note->id,
            'key' => 'note_reminder',
            'status' => 'cancelled',
        ]);
    }

    public function test_templates_quick_fields_and_convert_to_task_and_event(): void
    {
        $this->actingAs($this->user);

        Livewire::test(NoteEditor::class)
            ->call('applyTemplate', 'info')
            ->assertSet('title', 'Info Penting')
            ->set('newFieldLabel', 'PIN Gerbang')
            ->set('newFieldValue', '1234')
            ->set('newFieldSensitive', true)
            ->call('addQuickField')
            ->call('save')
            ->call('convertToTask')
            ->assertRedirect();

        /** @var Note $note */
        $note = Note::query()->where('title', 'Info Penting')->firstOrFail();
        $this->assertNotEmpty($note->quick_fields);
        $this->assertSame('PIN Gerbang', $note->quick_fields[3]['label']);

        $this->assertDatabaseHas('org_tasks', [
            'household_id' => $this->household->id,
            'title' => 'Info Penting',
        ]);

        Livewire::test(NoteEditor::class, ['id' => $note->id])
            ->call('convertToEvent')
            ->assertRedirect();

        $this->assertDatabaseHas('org_events', [
            'household_id' => $this->household->id,
            'title' => 'Info Penting',
        ]);
    }

    public function test_telegram_simpan_creates_note_with_google_maps_link(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        config(['telegram.bot_token' => 'fake-token', 'telegram.webhook_secret' => 'fake-secret']);

        app(NoteCategorySeeder::class)->ensureDefaults($this->household);

        TelegramLink::create([
            'household_id' => $this->household->id,
            'user_id' => $this->user->id,
            'telegram_chat_id' => '999888777',
            'telegram_username' => 'budi_test',
        ]);

        $bot = app(TelegramBotService::class);
        $res = $bot->handleUpdate([
            'update_id' => 10001,
            'message' => [
                'message_id' => 50,
                'chat' => ['id' => 999888777, 'type' => 'private'],
                'from' => ['id' => 999888777, 'username' => 'budi_test'],
                'text' => '/simpan Kopi Tuku Cipete https://maps.app.goo.gl/xyz789',
            ],
        ]);

        $this->assertSame('note_saved', $res['status']);

        $note = Note::withoutGlobalScope('privacy')
            ->where('household_id', $this->household->id)
            ->where('title', 'Kopi Tuku Cipete')
            ->firstOrFail();

        $this->assertSame('tempat-wisata', $note->category?->slug);
        $this->assertDatabaseHas('org_note_links', [
            'note_id' => $note->id,
            'kind' => 'google_maps',
            'url' => 'https://maps.app.goo.gl/xyz789',
        ]);
    }
}
