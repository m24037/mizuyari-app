<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LineSettingTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_ID = 'U1234567890abcdef1234567890abcdef';

    public function test_line_user_id_can_be_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/settings/line', ['line_user_id' => self::VALID_ID])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame(self::VALID_ID, $user->refresh()->line_user_id);
    }

    public function test_invalid_line_user_id_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/settings/line', ['line_user_id' => 'abc'])
            ->assertSessionHasErrorsIn('lineSettings', 'line_user_id');

        $this->assertNull($user->refresh()->line_user_id);
    }

    public function test_empty_value_unlinks_line(): void
    {
        $user = User::factory()->create(['line_user_id' => self::VALID_ID]);

        $this->actingAs($user)
            ->patch('/settings/line', ['line_user_id' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->line_user_id);
    }

    public function test_test_notification_is_sent_to_linked_user(): void
    {
        // 本物のLINEには送らず、送ろうとしたことだけ確認する
        config(['services.line.token' => 'dummy-token']);
        Http::fake(['api.line.me/*' => Http::response([], 200)]);

        $user = User::factory()->create(['line_user_id' => self::VALID_ID]);

        $this->actingAs($user)
            ->post('/settings/line/test')
            ->assertSessionHas('status', 'line-test-sent');

        Http::assertSent(fn ($request) => $request['to'] === self::VALID_ID);
    }

    public function test_test_notification_requires_linked_account(): void
    {
        Http::fake();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/settings/line/test')
            ->assertSessionHas('status', 'line-not-linked');

        Http::assertNothingSent();
    }
}
