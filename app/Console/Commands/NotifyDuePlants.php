<?php

namespace App\Console\Commands;

use App\Models\Plant;
use App\Models\User;
use App\Services\LineNotifier;
use App\Services\PredictionService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class NotifyDuePlants extends Command
{
    protected $signature = 'line:notify-due {--dry-run : LINEには送らず、送る内容だけ表示する}';

    protected $description = '予測日が今日以前の植物を、持ち主のLINEにまとめて通知する（F-09）';

    /** アプリの設定に関係なく「今日」は日本時間で判定する */
    private const TIMEZONE = 'Asia/Tokyo';

    public function handle(PredictionService $prediction, LineNotifier $line): int
    {
        $today = Carbon::today(self::TIMEZONE);
        $dryRun = (bool) $this->option('dry-run');
        $sent = 0;
        $failed = 0;

        $users = User::query()
            ->whereNotNull('line_user_id')
            ->with(['plants' => fn ($query) => $query
                // デモの植物は未来の日付で記録しているので必ず外す
                ->where('is_demo', false)
                ->with('wateringLogs'),
            ])
            ->get();

        foreach ($users as $user) {
            $duePlants = $user->plants
                ->map(fn (Plant $plant) => [
                    'plant' => $plant,
                    'date' => $prediction->predictNextWateringDate(
                        $plant->wateringLogs->pluck('watered_at'),
                        $plant->default_interval_days
                    )?->setTimezone(self::TIMEZONE)->startOfDay(),
                ])
                ->filter(fn (array $item) => $item['date'] !== null && $item['date']->lte($today))
                ->sortBy(fn (array $item) => $item['date']->timestamp)
                ->values();

            if ($duePlants->isEmpty()) {
                continue;
            }

            $text = $this->buildMessage($duePlants, $today);

            if ($dryRun) {
                $this->line("--- {$user->email} ---");
                $this->line($text);

                continue;
            }

            if ($line->push($user->line_user_id, $text)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        if ($dryRun) {
            $this->info('dry-run のため、LINEには送っていません。');
        } else {
            $this->info("送信成功：{$sent}人 / 失敗：{$failed}人");
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array{plant: Plant, date: Carbon}>  $duePlants
     */
    private function buildMessage($duePlants, Carbon $today): string
    {
        $lines = $duePlants->map(function (array $item) use ($today) {
            $plant = $item['plant'];
            $date = $item['date'];
            $overdue = (int) $date->diffInDays($today);

            $place = filled($plant->location) ? "（{$plant->location}）" : '';
            $status = $overdue === 0 ? '今日' : "{$overdue}日過ぎています";

            return "・{$plant->name}{$place} 予測日 {$date->format('n/j')}（{$status}）";
        });

        return implode("\n", [
            '水やり記録からのお知らせ',
            '水やりの予定日をむかえた植物があります。',
            '',
            ...$lines->all(),
            '',
            '土を触って、乾いていたら水やりして記録してください。',
        ]);
    }
}
