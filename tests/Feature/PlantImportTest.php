<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PlantImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "name,species,location,pot_size,daily_base_ml,default_interval_days\n";

    private function csv(string $body, string $header = self::HEADER): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('plants.csv', $header.$body);
    }

    public function test_正しい_cs_vを取り込める(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3\nポトス,ポトス,棚,中,50,6\n"),
        ])->assertRedirect(route('plants.index'))
            ->assertSessionHas('success');

        $this->assertSame(2, $user->plants()->count());
        $this->assertDatabaseHas('plants', ['user_id' => $user->id, 'name' => 'バジル', 'is_demo' => false]);
    }

    public function test_不正な行があると1件も保存されない(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3\nポトス,ポトス,棚,特大,50,6\n"),
        ])->assertSessionHas('import_errors');

        $this->assertSame(0, $user->plants()->count());
    }

    public function test_自分の植物と同名の行はエラーになる(): void
    {
        $user = User::factory()->create();
        Plant::factory()->for($user)->create(['name' => 'バジル']);

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3\n"),
        ])->assertSessionHas('import_errors');

        $this->assertSame(1, $user->plants()->count());
    }

    public function test_他人の植物と同名でも取り込める(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Plant::factory()->for($other)->create(['name' => 'バジル']);

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3\n"),
        ])->assertRedirect(route('plants.index'));

        $this->assertSame(1, $user->plants()->count());
    }

    public function test_cs_vにuser_id列があっても本人名義で作られる(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3,{$other->id}\n", "name,species,location,pot_size,daily_base_ml,default_interval_days,user_id\n"),
        ])->assertSessionHas('import_errors');

        $this->assertSame(0, Plant::where('user_id', $other->id)->count());
    }

    public function test_見出し行が違うと取り込めない(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,1\n", "name,foo\n"),
        ])->assertSessionHas('import_errors');
    }

    public function test_bo_m付き_ut_f8も取り込める(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3\n", "\xEF\xBB\xBF".self::HEADER),
        ])->assertRedirect(route('plants.index'));

        $this->assertSame(1, $user->plants()->count());
    }

    public function test_未ログインはログイン画面へ(): void
    {
        $this->post(route('plants.import.store'))->assertRedirect(route('login'));
    }

    public function test_列が多い行はエラーになり500にならない(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3,メモ\n"),
        ])->assertSessionHas('import_errors');

        $this->assertSame(0, $user->plants()->count());
    }

    public function test_エラーの行番号が実際の_cs_vの行と一致する(): void
    {
        $user = User::factory()->create();

        // 見出しが1行目、バジルが2行目、ポトス（不正）が3行目
        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3\nポトス,ポトス,棚,特大,50,6\n"),
        ])->assertSessionHas('import_errors', fn ($errors) => array_keys($errors) === [3]);

        $this->assertSame(0, $user->plants()->count());
    }

    public function test_列が多い行の行番号が実際の_cs_vの行と一致する(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('plants.import.store'), [
            'file' => $this->csv("バジル,バジル,窓際,小,80,3\nポトス,ポトス,棚,中,50,6,メモ\n"),
        ])->assertSessionHas('import_errors', fn ($errors) => array_keys($errors) === [3]);
    }
}
