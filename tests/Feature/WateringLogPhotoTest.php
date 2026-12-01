<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use App\Models\WateringLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WateringLogPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_plant_detail_displays_the_latest_photo_and_growth_photos_in_record_order(): void
    {
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();
        $latestPhoto = WateringLog::factory()->for($plant)->create([
            'watered_at' => '2026-11-26 16:00:00',
            'memo' => '新芽が出た',
            'photo_path' => 'watering-logs/latest.jpg',
        ]);
        $olderPhoto = WateringLog::factory()->for($plant)->create([
            'watered_at' => '2026-11-20 01:00:00',
            'memo' => '鉢を窓際に置いた',
            'photo_path' => 'watering-logs/older.png',
        ]);
        WateringLog::factory()->for($plant)->create([
            'watered_at' => '2026-11-25 01:00:00',
            'memo' => '写真なしの水やり',
            'photo_path' => null,
        ]);

        $latestUrl = route('plants.watering-logs.photo', [$plant, $latestPhoto]);
        $olderUrl = route('plants.watering-logs.photo', [$plant, $olderPhoto]);

        $this->actingAs($owner)->get(route('plants.show', $plant))
            ->assertOk()
            ->assertSeeInOrder(['最新の記録', $latestUrl, '成長記録', '2026/11/27 01:00', '新芽が出た', $latestUrl, '鉢を窓際に置いた', $olderUrl])
            ->assertDontSee('写真なしの水やり');
    }

    public function test_plant_with_only_photo_free_records_shows_the_growth_record_empty_state(): void
    {
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();
        $record = WateringLog::factory()->for($plant)->create(['memo' => '写真なしの水やり']);

        $this->actingAs($owner)->get(route('plants.show', $plant))
            ->assertOk()
            ->assertSeeInOrder(['写真なしの水やり', '成長記録', '写真付きの水やり記録はまだありません。'])
            ->assertDontSee(route('plants.watering-logs.photo', [$plant, $record]));
    }

    public function test_owner_can_open_saved_images_from_either_existing_storage_disk(): void
    {
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();
        $this->actingAs($owner);

        foreach (['local' => 'image/jpeg', 'public' => 'image/png'] as $disk => $mimeType) {
            $filename = $disk === 'local' ? 'leaves.jpg' : 'leaves.png';
            $file = UploadedFile::fake()->image($filename, 24, 24);
            $path = Storage::fake($disk)->putFileAs('watering-logs', $file, $filename);
            $record = WateringLog::factory()->for($plant)->create(['photo_path' => $path]);

            $this->get(route('plants.watering-logs.photo', [$plant, $record]))
                ->assertOk()
                ->assertHeader('Content-Type', $mimeType)
                ->assertStreamed();
        }
    }

    public function test_photo_is_available_only_through_the_owning_plant(): void
    {
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();
        $anotherPlant = Plant::factory()->for($owner)->create();
        $record = WateringLog::factory()->for($plant)->create(['photo_path' => 'watering-logs/leaves.jpg']);

        $this->actingAs(User::factory()->create())
            ->get(route('plants.watering-logs.photo', [$plant, $record]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('plants.watering-logs.photo', [$anotherPlant, $record]))
            ->assertNotFound();

        $this->get(route('plants.watering-logs.photo', [$plant, $record]))
            ->assertNotFound();
    }
}
