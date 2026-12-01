<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Services\PredictionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DemoController extends Controller
{
    public function __construct(
        private PredictionService $predictionService
    ) {}

    /**
     * デモ画面（S-10）を表示する
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $plant = $this->getOrCreateDemoPlant($user->id);

        $logs = $plant->wateringLogs()->orderBy('watered_at')->get();
        $baseDate = Carbon::today();
        $nextPredictedDate = $this->predictionService->predictNextWateringDate(
            $logs->pluck('watered_at'),
            $plant->default_interval_days
        );

        $nextPredictedDay = $nextPredictedDate
            ? (int) $baseDate->diffInDays($nextPredictedDate->copy()->startOfDay(), false)
            : $plant->default_interval_days;

        return view('demo.index', [
            'plant' => $plant,
            'hasLineLinked' => ! empty($user->line_user_id),
            'initialLogCount' => $logs->count(),
            'initialTotalWaterMl' => (int) $logs->sum('amount_ml'),
            'initialNextPredictedDay' => $nextPredictedDay,
            'initialNextPredictedDate' => $nextPredictedDate?->format('Y/m/d'),
        ]);
    }

    /**
     * デモ用の水やり記録を保存し、次回予測日を更新する（F-15）
     * ※デモ内経過日数（基準日＋最大21日）で未来日付を保存する必要があるため、F-05の未来日バリデーションとは独立して保存する
     */
    public function water(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'demo_day' => ['required', 'numeric', 'min:0', 'max:21'],
            'amount_ml' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ]);

        $user = $request->user();
        $plant = $this->getOrCreateDemoPlant($user->id);

        $demoDay = (float) $validated['demo_day'];
        $amountMl = (int) ($validated['amount_ml'] ?? 250);

        $baseDate = Carbon::today();
        $wateredAt = $baseDate->copy()->addMinutes((int) round($demoDay * 24 * 60));

        $plant->wateringLogs()->create([
            'watered_at' => $wateredAt,
            'amount_ml' => $amountMl,
            'memo' => sprintf('デモ水やり（%.1f日目）', $demoDay),
        ]);

        $logs = $plant->wateringLogs()->orderBy('watered_at')->get();
        $nextPredictedDate = $this->predictionService->predictNextWateringDate(
            $logs->pluck('watered_at'),
            $plant->default_interval_days
        );

        $nextPredictedDay = $nextPredictedDate
            ? round($baseDate->floatDiffInDays($nextPredictedDate, false), 1)
            : $plant->default_interval_days;

        return response()->json([
            'status' => 'ok',
            'watered_count' => $logs->count(),
            'total_water_ml' => (int) $logs->sum('amount_ml'),
            'next_predicted_day' => $nextPredictedDay,
            'next_predicted_date' => $nextPredictedDate?->format('Y/m/d'),
            'recorded_at' => now('Asia/Tokyo')->format('H:i:s'),
        ]);
    }

    /**
     * デモ用の水やり履歴をリセットして初期状態に戻す
     */
    public function reset(Request $request): JsonResponse
    {
        $user = $request->user();
        $plant = $this->getOrCreateDemoPlant($user->id);

        $plant->wateringLogs()->delete();

        return response()->json([
            'status' => 'ok',
            'watered_count' => 0,
            'total_water_ml' => 0,
            'next_predicted_day' => $plant->default_interval_days,
            'next_predicted_date' => Carbon::today()->addDays($plant->default_interval_days)->format('Y/m/d'),
        ]);
    }

    /**
     * 渇き検知（水分30%未満）時のデモ通知エンドポイント（F-14）
     */
    public function notify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'demo_day' => ['required', 'numeric', 'min:0', 'max:21'],
            'moisture' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $user = $request->user();
        $plant = $this->getOrCreateDemoPlant($user->id);

        $sentAt = now('Asia/Tokyo')->format('H:i:s');
        $lineLinked = ! empty($user->line_user_id);
        $moisturePercent = (int) floor((float) $validated['moisture']);

        // TODO(F-09/F-14): 通知担当者が既存のLINE送信サービスをここへ接続する
        // 例: if ($lineLinked) { $lineNotifier->sendWateringAlert($user, $plant); }

        return response()->json([
            'status' => 'ok',
            'sent_at' => $sentAt,
            'line_linked' => $lineLinked,
            'message' => "【渇き検知】{$plant->name}の水分が{$moisturePercent}%に低下しました（LINE送信は未接続）",
        ]);
    }

    /**
     * ログインユーザー専用のデモ植物（is_demo = true）を取得または作成する
     */
    private function getOrCreateDemoPlant(int $userId): Plant
    {
        return Plant::firstOrCreate(
            [
                'user_id' => $userId,
                'is_demo' => true,
            ],
            [
                'name' => 'デモ用ポトス（仮想植木鉢）',
                'species' => 'ポトス',
                'location' => '発表会場・研究室',
                'pot_size' => '中',
                'daily_base_ml' => 100,
                'default_interval_days' => 5,
            ]
        );
    }
}
