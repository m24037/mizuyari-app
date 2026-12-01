<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use App\Models\WateringLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_calendar_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('calendar.index'))
            ->assertOk()
            ->assertSee('水やりカレンダー')
            ->assertSee('watering-calendar', false);
    }

    public function test_calendar_events_include_own_watering_log_and_prediction(): void
    {
        $user = User::factory()->create();

        $plant = Plant::factory()->for($user)->create([
            'name' => 'test_plant',
            'is_demo' => false,
            'default_interval_days' => 7,
        ]);

        foreach ([
            '2026-11-01 09:00:00',
            '2026-11-04 09:00:00',
            '2026-11-07 09:00:00',
        ] as $wateredAt) {
            WateringLog::factory()->for($plant)->create([
                'watered_at' => CarbonImmutable::parse($wateredAt, 'Asia/Tokyo'),
                'amount_ml' => 200,
            ]);
        }

        $response = $this->actingAs($user)
            ->getJson(route('calendar.events', [
                'start' => '2026-11-01',
                'end' => '2026-12-01',
            ]));

        $response->assertOk();

        // 水やり記録
        $response->assertJsonFragment([
            'title' => 'test_plant：200ml',
        ]);

        // 予測日
        $response->assertJsonFragment([
            'title' => 'test_plant：水やり予測',
        ]);
    }

    public function test_calendar_events_do_not_include_other_users_or_demo_plants(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $myPlant = Plant::factory()->for($user)->create([
            'name' => '自分の植物',
            'is_demo' => false,
        ]);

        $demoPlant = Plant::factory()->for($user)->create([
            'name' => 'デモ用植物',
            'is_demo' => true,
        ]);

        $otherPlant = Plant::factory()->for($otherUser)->create([
            'name' => '他人の植物',
            'is_demo' => false,
        ]);

        foreach ([$myPlant, $demoPlant, $otherPlant] as $plant) {
            WateringLog::factory()->for($plant)->create([
                'watered_at' => CarbonImmutable::parse(
                    '2026-11-10 09:00:00',
                    'Asia/Tokyo'
                ),
                'amount_ml' => 150,
            ]);
        }

        $response = $this->actingAs($user)
            ->getJson(route('calendar.events', [
                'start' => '2026-11-01',
                'end' => '2026-12-01',
            ]));

        $response->assertOk();

        $response->assertJsonFragment([
            'title' => '自分の植物：150ml',
        ]);

        $response->assertJsonMissing([
            'title' => 'デモ用植物：150ml',
        ]);

        $response->assertJsonMissing([
            'title' => '他人の植物：150ml',
        ]);
    }

    public function test_guest_is_redirected_from_calendar(): void
    {
        $this->get(route('calendar.index'))
            ->assertRedirect(route('login'));
    }
}