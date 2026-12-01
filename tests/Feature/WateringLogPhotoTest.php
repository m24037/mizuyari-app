<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use App\Models\WateringLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class WateringLogPhotoTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['leaves.jpg', 'image/jpeg'])]
    #[TestWith(['leaves.png', 'image/png'])]
    public function test_uploaded_photo_is_saved_privately_and_appears_in_growth_records(string $filename, string $mimeType): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-17 12:34:56', 'Asia/Tokyo'));
        $disk = Storage::fake('local');
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();

        $response = $this->actingAs($owner)->post(route('plants.watering-logs.store', $plant), [
            'watered_at' => '2026-11-17T12:34',
            'amount_ml' => 175,
            'photo' => UploadedFile::fake()->image($filename),
        ]);

        $response->assertRedirect(route('plants.show', $plant));
        $record = $plant->wateringLogs()->sole();
        $disk->assertExists($record->photo_path);
        $photoUrl = route('plants.watering-logs.photo', [$plant, $record]);
        $this->get(route('plants.show', $plant))
            ->assertOk()
            ->assertSeeInOrder(['成長記録', $photoUrl]);
        $this->get($photoUrl)->assertOk()->assertHeader('Content-Type', $mimeType)->assertStreamed();
    }

    #[TestWith(['leaves.gif', 10, 'JPEGまたはPNGの写真を選んでください。'])]
    #[TestWith(['leaves.png', 5121, '写真は5MB以内にしてください。'])]
    public function test_invalid_photo_leaves_no_file_or_record(string $filename, int $kilobytes, string $message): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-17 12:34:56', 'Asia/Tokyo'));
        $disk = Storage::fake('local');
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();

        $response = $this->actingAs($owner)->post(route('plants.watering-logs.store', $plant), [
            'watered_at' => '2026-11-17T12:34',
            'amount_ml' => 175,
            'photo' => UploadedFile::fake()->image($filename)->size($kilobytes),
        ]);

        $response->assertRedirect(route('plants.watering-logs.create', $plant))
            ->assertSessionHasErrors(['photo' => $message])
            ->assertSessionHasInput('amount_ml', 175);
        $this->assertDatabaseMissing('watering_logs', ['plant_id' => $plant->id]);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_failed_record_save_removes_the_uploaded_photo(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-17 12:34:56', 'Asia/Tokyo'));
        $disk = Storage::fake('local');
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();
        WateringLog::created(static function () {
            throw new RuntimeException('Simulated record save failure');
        });

        $response = $this->actingAs($owner)->post(route('plants.watering-logs.store', $plant), [
            'watered_at' => '2026-11-17T12:34',
            'amount_ml' => 175,
            'photo' => UploadedFile::fake()->image('leaves.png'),
        ]);

        $response->assertServerError();
        $this->assertDatabaseMissing('watering_logs', ['plant_id' => $plant->id]);
        $this->assertSame([], $disk->allFiles());
    }

    #[TestWith(['local'])]
    #[TestWith(['public'])]
    public function test_deleting_a_watering_record_removes_its_photo(string $diskName): void
    {
        $disk = Storage::fake($diskName);
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();
        $path = $disk->putFile('watering-logs', UploadedFile::fake()->image('leaves.png'));
        $record = WateringLog::factory()->for($plant)->create(['photo_path' => $path]);

        $this->actingAs($owner)->delete(route('plants.watering-logs.destroy', [$plant, $record]))
            ->assertRedirect(route('plants.watering-logs.index', $plant));

        $this->assertModelMissing($record);
        $disk->assertMissing($path);
    }

    public function test_deleting_a_plant_removes_the_photos_of_its_watering_records(): void
    {
        $disk = Storage::fake('local');
        $owner = User::factory()->create();
        $plant = Plant::factory()->for($owner)->create();
        $path = $disk->putFile('watering-logs', UploadedFile::fake()->image('leaves.png'));
        $record = WateringLog::factory()->for($plant)->create(['photo_path' => $path]);

        $this->actingAs($owner)->delete(route('plants.destroy', $plant))
            ->assertRedirect(route('plants.index'));

        $this->assertModelMissing($record);
        $disk->assertMissing($path);
    }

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
