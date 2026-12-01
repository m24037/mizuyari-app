<x-app-layout plant-theme>
    <div
        lang="ja"
        x-data="demoSimulation({
            waterUrl: '{{ route('demo.water') }}',
            resetUrl: '{{ route('demo.reset') }}',
            notifyUrl: '{{ route('demo.notify') }}',
            csrfToken: '{{ csrf_token() }}',
            dailyBaseMl: {{ (int) $plant->daily_base_ml }},
            defaultIntervalDays: {{ (int) $plant->default_interval_days }},
            initialLogCount: {{ $initialLogCount }},
            initialTotalWaterMl: {{ $initialTotalWaterMl }},
            initialNextPredictedDay: {{ $initialNextPredictedDay }},
            initialNextPredictedDate: @js($initialNextPredictedDate),
            hasLineLinked: {{ $hasLineLinked ? 'true' : 'false' }},
        })"
    >
        <section aria-labelledby="demo-heading" class="mx-auto grid max-w-5xl gap-6 px-4 pb-12 pt-6 sm:gap-8 sm:px-6 sm:pt-9">
            <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
                <div>
                    <h1 id="demo-heading" class="text-2xl font-bold tracking-tight sm:text-3xl">
                        発表用シミュレーション（デモ画面）
                    </h1>
                    <p class="mt-1 text-sm text-[color:var(--plant-muted)]">
                        3週間（21日間）の乾燥・通知検知・水やり予測のサイクルを約1分で再現します
                    </p>
                </div>
                <span class="plant-paper inline-flex items-center rounded-full border px-3 py-1.5 text-xs font-semibold">
                    対象：{{ $plant->name }}（デモ専用）
                </span>
            </header>

            {{-- 21日目終了時の節水比較バナー --}}
            <section
                x-show="isFinished"
                x-cloak
                aria-labelledby="demo-result-heading"
                class="plant-paper grid gap-4 rounded-xl border-2 p-5 sm:p-6"
                style="border-color: var(--plant-action, #274238);"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="demo-result-heading" class="text-base font-bold sm:text-lg">
                        21日間のシミュレーション完了（定時灌水との比較）
                    </h2>
                    <span class="text-xs text-[color:var(--plant-muted)]">
                        ※仮想植木鉢の設定値（1回250ml / 基準100ml・日）による計算例
                    </span>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
                    <div class="plant-paper rounded-xl border p-4">
                        <p class="text-xs text-[color:var(--plant-muted)]">定時灌水の想定給水量（21日分）</p>
                        <p class="mt-1.5 text-2xl font-bold">
                            <span x-text="scheduledTotalMl.toLocaleString()"></span> <span class="text-xs font-normal">ml</span>
                        </p>
                        <p class="mt-1 text-xs text-[color:var(--plant-muted)]" x-text="`${dailyBaseMl}ml/日 × 21日`"></p>
                    </div>
                    <div class="plant-paper rounded-xl border p-4">
                        <p class="text-xs text-[color:var(--plant-muted)]">デモでの実際の給水量（<span x-text="wateredCount"></span>回）</p>
                        <p class="mt-1.5 text-2xl font-bold">
                            <span x-text="totalWaterMl.toLocaleString()"></span> <span class="text-xs font-normal">ml</span>
                        </p>
                        <p class="mt-1 text-xs text-[color:var(--plant-muted)]" x-text="`250ml × ${wateredCount}回`"></p>
                    </div>
                    <div class="plant-paper rounded-xl border p-4">
                        <p class="text-xs text-[color:var(--plant-muted)]">節水量（削減できた水）</p>
                        <p class="mt-1.5 text-2xl font-bold text-[#2f6f4e]">
                            <span x-text="savedWaterMl.toLocaleString()"></span> <span class="text-xs font-normal">ml</span>
                        </p>
                        <p class="mt-1 text-xs font-semibold text-[#2f6f4e]">
                            削減率 <span x-text="savingRate"></span>%
                        </p>
                    </div>
                </div>
            </section>

            {{-- メインモニター：経過日数と水分ゲージ --}}
            <section aria-label="シミュレーションモニター" class="plant-paper grid gap-6 rounded-xl border p-5 sm:p-6">
                <div class="grid grid-cols-1 gap-4 border-b border-[color:var(--plant-border,rgba(0,0,0,0.1))] pb-5 sm:grid-cols-3">
                    <div>
                        <span class="text-xs font-medium text-[color:var(--plant-muted)]">経過日数</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-2xl font-bold sm:text-3xl">
                                3週間中 <span x-text="Math.floor(currentDemoDay)"></span>日目
                            </span>
                            <span class="text-xs text-[color:var(--plant-muted)]">
                                （<span x-text="currentDemoDay.toFixed(1)"></span> / 21.0日）
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="text-xs font-medium text-[color:var(--plant-muted)]">残り時間（実時間）</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-2xl font-bold sm:text-3xl">
                                残り <span x-text="remainingSeconds"></span>秒
                            </span>
                            <span class="text-xs text-[color:var(--plant-muted)]">
                                （1秒 = <span x-text="daysPerSecond.toFixed(2)"></span>日）
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="text-xs font-medium text-[color:var(--plant-muted)]">次回予測日（F-08計算）</span>
                        <div class="mt-1">
                            <span class="text-2xl font-bold text-[#2f6f4e]">
                                <span x-text="nextPredictedDay"></span>日目ごろ
                            </span>
                            <p class="mt-0.5 text-xs text-[color:var(--plant-muted)]" x-show="nextPredictedDate">
                                基準日換算：<span x-text="nextPredictedDate"></span>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- 渇き具合ゲージ（数字＋色付きの棒＋状態ラベル） --}}
                <div class="grid gap-3">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <span class="text-xs font-medium text-[color:var(--plant-muted)]">現在の土の水分量</span>
                            <div class="mt-1 flex items-center gap-3">
                                <span class="text-4xl font-extrabold tracking-tight sm:text-5xl">
                                    <span x-text="Math.round(moisture)"></span>%
                                </span>
                                <span
                                    class="rounded-full px-3 py-1 text-xs font-bold"
                                    :style="statusBadgeStyle"
                                    x-text="statusLabel"
                                ></span>
                            </div>
                        </div>
                        <div class="text-right text-xs text-[color:var(--plant-muted)]">
                            <p>通知閾値：30%未満で渇き検知</p>
                            <p class="mt-0.5">水やり回数：<span class="font-semibold" x-text="wateredCount"></span>回（計 <span x-text="totalWaterMl"></span>ml）</p>
                        </div>
                    </div>

                    {{-- プログレスバー --}}
                    <div class="relative h-9 w-full overflow-hidden rounded-full border border-[color:var(--plant-border,rgba(0,0,0,0.12))]" style="background-color: rgba(128, 128, 128, 0.16);">
                        {{-- 30%閾値ライン --}}
                        <div
                            class="absolute bottom-0 top-0 z-10 w-0.5"
                            style="left: 30%; background-color: #e11d48;"
                            title="通知ライン（30%）"
                        ></div>
                        <div
                            class="h-full rounded-full transition-all duration-100 ease-linear"
                            :style="`width: ${moisture}%; background-color: ${barHexColor};`"
                        ></div>
                    </div>
                    <div class="flex justify-between px-1 text-xs text-[color:var(--plant-muted)]">
                        <span>0%（カラカラ）</span>
                        <span class="font-semibold" style="color: #e11d48;">30%（通知ライン）</span>
                        <span>70%（うるおい）</span>
                        <span>100%</span>
                    </div>
                </div>

                {{-- 操作ボタン --}}
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="button"
                        @click="waterPlant()"
                        :disabled="isSubmitting"
                        style="background-color: #0284c7; color: #ffffff;"
                        class="inline-flex min-h-12 flex-1 min-w-[220px] items-center justify-center gap-2 rounded-xl px-5 py-3 text-base font-bold shadow-sm transition hover:opacity-90 disabled:opacity-50"
                    >
                        <span>水やりした（250ml・水分100%へ回復）</span>
                    </button>

                    <button
                        type="button"
                        @click="toggleStartPause()"
                        x-show="!isFinished"
                        :style="isRunning
                            ? 'background-color: #f59e0b; color: #ffffff;'
                            : 'background-color: var(--plant-action, #274238); color: #ffffff;'"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl px-6 py-3 text-base font-bold shadow-sm transition hover:opacity-90"
                    >
                        <span x-text="isRunning ? '一時停止' : (currentDemoDay > 0 ? '再開する' : 'デモ開始')"></span>
                    </button>

                    <button
                        type="button"
                        @click="resetSimulation()"
                        :disabled="isSubmitting"
                        class="plant-secondary inline-flex min-h-12 items-center justify-center rounded-xl border px-5 py-3 text-sm font-semibold transition"
                    >
                        リセット（0日目へ）
                    </button>
                </div>
            </section>

            {{-- 通知ログ & 速度設定 --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                {{-- 通知ログ --}}
                <section aria-labelledby="demo-log-heading" class="plant-paper rounded-xl border p-5 sm:p-6">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 id="demo-log-heading" class="text-base font-bold">
                            通知・操作ログ
                        </h2>
                        <span class="rounded-full border px-2.5 py-0.5 text-xs text-[color:var(--plant-muted)]">
                            <span x-text="hasLineLinked ? 'LINE連携済み（送信処理は未接続）' : 'LINE未連携'"></span>
                        </span>
                    </div>

                    <div class="max-h-56 space-y-2 overflow-y-auto text-sm">
                        <template x-if="logs.length === 0">
                            <p class="py-6 text-center text-xs text-[color:var(--plant-muted)]">
                                「デモ開始」を押すと、水分が30%を下回ったタイミングでここに通知ログが記録されます。
                            </p>
                        </template>
                        <template x-for="(log, index) in logs" :key="index">
                            <div
                                class="flex items-start justify-between gap-2 rounded-lg border p-3 text-xs"
                                :style="log.type === 'notify'
                                    ? 'border-color: rgba(225, 29, 72, 0.35); background-color: rgba(225, 29, 72, 0.08);'
                                    : 'border-color: rgba(2, 132, 199, 0.35); background-color: rgba(2, 132, 199, 0.08);'"
                            >
                                <span class="font-medium" x-text="log.message"></span>
                                <span class="shrink-0 text-[color:var(--plant-muted)]" x-text="log.time"></span>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- 発表調整用の設定パネル --}}
                <section aria-labelledby="demo-setting-heading" class="plant-paper grid gap-4 rounded-xl border p-5 sm:p-6">
                    <div>
                        <h2 id="demo-setting-heading" class="text-base font-bold">
                            シミュレーション速度・乾燥設定
                        </h2>
                        <p class="mt-1 text-xs text-[color:var(--plant-muted)]">
                            発表の持ち時間に合わせて1分の長さや乾燥スピードを調整できます（初期値は仕様書通り21日＝60秒、減少率14%/日）。
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="demo-duration-input" class="mb-1 block text-xs font-medium text-[color:var(--plant-muted)]">
                                21日間の再生秒数（秒）
                            </label>
                            <input
                                id="demo-duration-input"
                                type="number"
                                min="10"
                                max="300"
                                x-model.number="totalDurationSeconds"
                                :disabled="isRunning"
                                class="w-full rounded-lg border px-3 py-2 text-sm"
                                style="background-color: transparent;"
                            >
                        </div>
                        <div>
                            <label for="demo-decay-input" class="mb-1 block text-xs font-medium text-[color:var(--plant-muted)]">
                                1日あたりの水分減少（%）
                            </label>
                            <input
                                id="demo-decay-input"
                                type="number"
                                min="1"
                                max="50"
                                x-model.number="decayRatePerDay"
                                :disabled="isRunning"
                                class="w-full rounded-lg border px-3 py-2 text-sm"
                                style="background-color: transparent;"
                            >
                        </div>
                    </div>

                    <div class="rounded-lg border p-3 text-xs text-[color:var(--plant-muted)]">
                        計算式：水分(%) = max(0, 100 − <span x-text="decayRatePerDay"></span> × 最後の水やりからの経過日数)
                    </div>
                </section>
            </div>
        </section>
    </div>

    <script>
        function demoSimulation(config) {
            return {
                waterUrl: config.waterUrl,
                resetUrl: config.resetUrl,
                notifyUrl: config.notifyUrl,
                csrfToken: config.csrfToken,
                dailyBaseMl: config.dailyBaseMl,
                defaultIntervalDays: config.defaultIntervalDays,
                hasLineLinked: config.hasLineLinked,

                // 設定値（21日を60秒で進行、1日あたり14%減少）
                totalDemoDays: 21,
                totalDurationSeconds: 60,
                decayRatePerDay: 14,

                // 状態変数
                isRunning: false,
                isFinished: false,
                isSubmitting: false,
                currentDemoDay: 0,
                lastWateredDemoDay: 0,
                notifiedInCurrentCycle: false,
                timerId: null,

                // 記録・予測データ
                wateredCount: config.initialLogCount,
                totalWaterMl: config.initialTotalWaterMl,
                nextPredictedDay: config.initialNextPredictedDay,
                nextPredictedDate: config.initialNextPredictedDate,
                logs: [],

                get daysPerSecond() {
                    const duration = Math.max(1, Number(this.totalDurationSeconds) || 60);
                    return this.totalDemoDays / duration;
                },

                get remainingSeconds() {
                    const remainingDays = Math.max(0, this.totalDemoDays - this.currentDemoDay);
                    return Math.ceil(remainingDays / this.daysPerSecond);
                },

                get moisture() {
                    const elapsedSinceWater = Math.max(0, this.currentDemoDay - this.lastWateredDemoDay);
                    const value = 100 - this.decayRatePerDay * elapsedSinceWater;
                    return Math.max(0, Math.min(100, value));
                },

                get statusLabel() {
                    if (this.moisture >= 70) return 'うるおい';
                    if (this.moisture >= 30) return 'そろそろ';
                    return '乾いた';
                },

                get barHexColor() {
                    if (this.moisture >= 70) return '#10b981';
                    if (this.moisture >= 30) return '#f59e0b';
                    return '#f43f5e';
                },

                get statusBadgeStyle() {
                    if (this.moisture >= 70) {
                        return 'background-color: rgba(16, 185, 129, 0.16); color: #059669;';
                    }
                    if (this.moisture >= 30) {
                        return 'background-color: rgba(245, 158, 11, 0.18); color: #d97706;';
                    }
                    return 'background-color: rgba(244, 63, 94, 0.16); color: #e11d48;';
                },

                get scheduledTotalMl() {
                    return this.dailyBaseMl * this.totalDemoDays;
                },

                get savedWaterMl() {
                    return this.scheduledTotalMl - this.totalWaterMl;
                },

                get savingRate() {
                    if (this.scheduledTotalMl <= 0) return 0;
                    return Math.round((this.savedWaterMl / this.scheduledTotalMl) * 100);
                },

                toggleStartPause() {
                    if (this.isRunning) {
                        this.stopTimer();
                    } else {
                        this.startTimer();
                    }
                },

                startTimer() {
                    if (this.isRunning || this.isFinished) return;
                    this.isRunning = true;

                    const tickMs = 100;
                    this.timerId = setInterval(() => {
                        this.currentDemoDay = Math.min(
                            this.totalDemoDays,
                            this.currentDemoDay + (this.daysPerSecond * (tickMs / 1000))
                        );

                        // 30%を下回ったら1回だけ通知を実行（F-14）
                        if (this.moisture < 30 && !this.notifiedInCurrentCycle) {
                            this.notifiedInCurrentCycle = true;
                            this.triggerDryNotification();
                        }

                        // 21日目到達で自動完了
                        if (this.currentDemoDay >= this.totalDemoDays) {
                            this.currentDemoDay = this.totalDemoDays;
                            this.isFinished = true;
                            this.stopTimer();
                        }
                    }, tickMs);
                },

                stopTimer() {
                    this.isRunning = false;
                    if (this.timerId) {
                        clearInterval(this.timerId);
                        this.timerId = null;
                    }
                },

                async triggerDryNotification() {
                    const daySnapshot = this.currentDemoDay.toFixed(1);
                    const moistureSnapshot = Math.floor(this.moisture);

                    try {
                        const res = await fetch(this.notifyUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({
                                demo_day: Number(daySnapshot),
                                moisture: moistureSnapshot,
                            }),
                        });
                        const data = await res.json();
                        this.logs.unshift({
                            type: 'notify',
                            message: `${daySnapshot}日目（水分${moistureSnapshot}%）：${data.message}`,
                            time: data.sent_at || new Date().toTimeString().slice(0, 8),
                        });
                    } catch (e) {
                        this.logs.unshift({
                            type: 'notify',
                            message: `${daySnapshot}日目（水分${moistureSnapshot}%）：渇き検知（通信エラー）`,
                            time: new Date().toTimeString().slice(0, 8),
                        });
                    }
                },

                async waterPlant() {
                    if (this.isSubmitting) return;
                    this.isSubmitting = true;

                    const daySnapshot = Number(this.currentDemoDay.toFixed(1));
                    // 水分100%と通知フラグを即時リセット（F-15）
                    this.lastWateredDemoDay = this.currentDemoDay;
                    this.notifiedInCurrentCycle = false;

                    try {
                        const res = await fetch(this.waterUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({
                                demo_day: daySnapshot,
                                amount_ml: 250,
                            }),
                        });
                        const data = await res.json();
                        if (data.status === 'ok') {
                            this.wateredCount = data.watered_count;
                            this.totalWaterMl = data.total_water_ml;
                            this.nextPredictedDay = data.next_predicted_day;
                            this.nextPredictedDate = data.next_predicted_date;
                            this.logs.unshift({
                                type: 'water',
                                message: `${daySnapshot}日目：水やり記録（250ml）保存 → 次回予測 ${data.next_predicted_day}日目ごろ`,
                                time: data.recorded_at || new Date().toTimeString().slice(0, 8),
                            });
                        }
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                async resetSimulation() {
                    if (this.isSubmitting) return;
                    this.stopTimer();
                    this.isSubmitting = true;

                    try {
                        const res = await fetch(this.resetUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });
                        const data = await res.json();
                        this.currentDemoDay = 0;
                        this.lastWateredDemoDay = 0;
                        this.notifiedInCurrentCycle = false;
                        this.isFinished = false;
                        this.wateredCount = data.watered_count ?? 0;
                        this.totalWaterMl = data.total_water_ml ?? 0;
                        this.nextPredictedDay = data.next_predicted_day ?? this.defaultIntervalDays;
                        this.nextPredictedDate = data.next_predicted_date ?? null;
                        this.logs = [];
                    } finally {
                        this.isSubmitting = false;
                    }
                },
            };
        }
    </script>
</x-app-layout>
