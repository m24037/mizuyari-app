<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use App\Models\WateringLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotifyDuePlantsTest extends TestCase
{
    use RefreshDatabase;

    private const LINE_ID = 'U1234567890abcdef1234567890abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        // 2026/12/1 8:00（日本時間）に実行した想定
        $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00:00', 'Asia/Tokyo'));
        config(['services.line.token' => 'dummy-token']);
        Http::fake(['api.line.me/*' => Http::response([], 200)]);
    }

    /** 最後の水やりから何日たったか・既定の間隔を指定して植物を作る */
    private function plantFor(User $user, array $attributes, int $daysSinceWatered): Plant
    {
        $plant = Plant::factory()->for($user)->create($attributes);
        WateringLog::factory()->for($plant)->create([
            'watered_at' => now()->subDays($daysSinceWatered),
        ]);

        return $plant;
    }

    public function test_due_plants_are_sent_to_owner(): void
    {
        $user = User::factory()->create(['line_user_id' => self::LINE_ID]);
        // 5日前に水やり・既定3日 → 予測日は2日前（通知する）
        $this->plantFor($user, ['name' => 'ポトス', 'location' => '教室の棚', 'default_interval_days' => 3], 5);
        // 1日前に水やり・既定7日 → 予測日は6日後（通知しない）
        $this->plantFor($user, ['name' => 'サボテン', 'default_interval_days' => 7], 1);

        $this->artisan('line:notify-due')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $text = $request['messages'][0]['text'];

            return $request['to'] === self::LINE_ID
                && str_contains($text, 'ポトス（教室の棚） 予測日 11/29（2日過ぎています）')
                && ! str_contains($text, 'サボテン');
        });
    }

    public function test_plant_due_today_is_marked_as_today(): void
    {
        $user = User::factory()->create(['line_user_id' => self::LINE_ID]);
        // 3日前に水やり・既定3日 → 予測日は今日
        $this->plantFor($user, ['name' => 'バジル', 'location' => null, 'default_interval_days' => 3], 3);

        $this->artisan('line:notify-due')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['text'], 'バジル 予測日 12/1（今日）'));
    }

    public function test_demo_plants_are_not_notified(): void
    {
        $user = User::factory()->create(['line_user_id' => self::LINE_ID]);
        $this->plantFor($user, ['name' => 'デモ用ポトス', 'is_demo' => true, 'default_interval_days' => 3], 5);

        $this->artisan('line:notify-due')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_users_without_line_id_are_skipped(): void
    {
        $user = User::factory()->create(['line_user_id' => null]);
        $this->plantFor($user, ['name' => 'ポトス', 'default_interval_days' => 3], 5);

        $this->artisan('line:notify-due')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_dry_run_does_not_send(): void
    {
        $user = User::factory()->create(['line_user_id' => self::LINE_ID]);
        $this->plantFor($user, ['name' => 'ポトス', 'default_interval_days' => 3], 5);

        $this->artisan('line:notify-due --dry-run')
            ->expectsOutputToContain('ポトス')
            ->assertSuccessful();

        Http::assertNothingSent();
    }
}
