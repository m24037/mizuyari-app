<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_screen_creates_demo_plant_and_excludes_it_from_dashboard_and_summary(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('demo.index'));

        $response->assertOk();
        $response->assertSee('発表用シミュレーション（デモ画面）');
        $response->assertSee('デモ用ポトス（仮想植木鉢）');

        $this->assertDatabaseHas('plants', [
            'user_id' => $user->id,
            'is_demo' => true,
        ]);

        // 植物一覧・集計画面にデモ植物が混ざらないこと
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('デモ用ポトス（仮想植木鉢）');

        $this->actingAs($user)
            ->get(route('summary.index'))
            ->assertOk()
            ->assertDontSee('デモ用ポトス（仮想植木鉢）');
    }

    public function test_demo_water_records_log_and_updates_next_predicted_day(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('demo.index'));

        $demoPlant = Plant::where('user_id', $user->id)->where('is_demo', true)->firstOrFail();

        // 1回目：6日目に水やり（記録3件未満なので既定間隔5日 → 11日目予測）
        $res1 = $this->actingAs($user)->postJson(route('demo.water'), [
            'demo_day' => 6,
            'amount_ml' => 250,
        ]);
        $res1->assertOk()
            ->assertJson([
                'status' => 'ok',
                'watered_count' => 1,
                'total_water_ml' => 250,
                'next_predicted_day' => 11,
            ]);

        // 2回目：11日目に水やり（既定間隔5日 → 16日目予測）
        $this->actingAs($user)->postJson(route('demo.water'), [
            'demo_day' => 11,
            'amount_ml' => 250,
        ])->assertOk();

        // 3回目：17日目に水やり（間隔5日と6日の平均5.5→6日 → 23日目予測）
        $res3 = $this->actingAs($user)->postJson(route('demo.water'), [
            'demo_day' => 17,
            'amount_ml' => 250,
        ]);
        $res3->assertOk()
            ->assertJson([
                'status' => 'ok',
                'watered_count' => 3,
                'total_water_ml' => 750,
                'next_predicted_day' => 23,
            ]);

        $this->assertSame(3, $demoPlant->wateringLogs()->count());
    }

    public function test_demo_notify_and_reset_work_properly(): void
    {
        $user = User::factory()->create(['line_user_id' => 'U1234567890']);
        $this->actingAs($user)->get(route('demo.index'));

        // 渇き検知通知エンドポイントの応答確認
        $notifyRes = $this->actingAs($user)->postJson(route('demo.notify'), [
            'demo_day' => 5.1,
            'moisture' => 28,
        ]);
        $notifyRes->assertOk()
            ->assertJson([
                'status' => 'ok',
                'line_linked' => true, 'message' => '【渇き検知】デモ用ポトス（仮想植木鉢）の水分が28%に低下しました（LINE送信は未接続）',
            ]);

        // 水やり後にリセットを実行すると記録が0件に戻る
        $this->actingAs($user)->postJson(route('demo.water'), ['demo_day' => 6]);
        $resetRes = $this->actingAs($user)->postJson(route('demo.reset'));

        $resetRes->assertOk()
            ->assertJson([
                'status' => 'ok',
                'watered_count' => 0,
                'total_water_ml' => 0,
                'next_predicted_day' => 5,
            ]);

        $demoPlant = Plant::where('user_id', $user->id)->where('is_demo', true)->firstOrFail();
        $this->assertSame(0, $demoPlant->wateringLogs()->count());
    }
}
