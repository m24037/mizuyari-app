<x-app-layout plant-theme>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    発表用シミュレーション（デモ画面）
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    3週間（21日間）の乾燥・LINE通知・水やり予測のサイクルを約1分で再現します
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200">
                対象：{{ $plant->name }}（デモ専用）
            </span>
        </div>
    </x-slot>

    <div
        class="py-8"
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
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- 21日目終了時の節水比較バナー --}}
            <div
                x-show="isFinished"
                x-cloak
                class="bg-emerald-50 dark:bg-emerald-950/60 border-2 border-emerald-500 rounded-xl p-6 shadow-sm"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h3 class="text-lg font-bold text-emerald-900 dark:text-emerald-200">
                        21日間のシミュレーション完了（定時灌水との比較）
                    </h3>
                    <span class="text-xs text-emerald-700 dark:text-emerald-300">
                        ※仮想植木鉢の設定値（1回250ml / 基準100ml・日）による計算例
                    </span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-emerald-200 dark:border-emerald-800">
                        <p class="text-xs text-gray-500 dark:text-gray-400">定時灌水の想定給水量（21日分）</p>
                        <p class="text-2xl font-bold text-gray-800 dark:text-gray-100 mt-1">
                            <span x-text="scheduledTotalMl.toLocaleString()"></span> ml
                        </p>
                        <p class="text-xs text-gray-400 mt-1" x-text="`${dailyBaseMl}ml/日 × 21日`"></p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-emerald-200 dark:border-emerald-800">
                        <p class="text-xs text-gray-500 dark:text-gray-400">デモでの実際の給水量（<span x-text="wateredCount"></span>回）</p>
                        <p class="text-2xl font-bold text-sky-600 dark:text-sky-400 mt-1">
                            <span x-text="totalWaterMl.toLocaleString()"></span> ml
                        </p>
                        <p class="text-xs text-gray-400 mt-1" x-text="`250ml × ${wateredCount}回`"></p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-emerald-200 dark:border-emerald-800">
                        <p class="text-xs text-gray-500 dark:text-gray-400">節水量（削減できた水）</p>
                        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                            <span x-text="savedWaterMl.toLocaleString()"></span> ml
                        </p>
                        <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-1">
                            削減率 <span x-text="savingRate"></span>%
                        </p>
                    </div>
                </div>
            </div>

            {{-- メインモニター：経過日数と水分ゲージ --}}
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-xl p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-gray-200 dark:border-gray-700 pb-5">
                    <div>
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">経過日数</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-3xl font-bold text-gray-900 dark:text-gray-100">
                                3週間中 <span x-text="Math.floor(currentDemoDay)"></span>日目
                            </span>
                            <span class="text-sm text-gray-500 dark:text-gray-400">
                                （<span x-text="currentDemoDay.toFixed(1)"></span> / 21.0日）
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">残り時間（実時間）</span>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span class="text-3xl font-bold text-gray-900 dark:text-gray-100">
                                残り <span x-text="remainingSeconds"></span>秒
                            </span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                （1秒 = <span x-text="daysPerSecond.toFixed(2)"></span>日）
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">次回予測日（F-08計算）</span>
                        <div class="mt-1">
                            <span class="text-2xl font-bold text-emerald-700 dark:text-emerald-400">
                                <span x-text="nextPredictedDay"></span>日目ごろ
                            </span>
                            <p class="text-xs text-gray-500 dark:text-gray-400" x-show="nextPredictedDate">
                                基準日換算：<span x-text="nextPredictedDate"></span>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- 渇き具合ゲージ（数字＋色付きの棒＋状態ラベル） --}}
                <div class="space-y-3">
                    <div class="flex items-end justify-between">
                        <div>
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-300">現在の土の水分量</span>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="text-5xl font-extrabold tracking-tight text-gray-900 dark:text-white">
                                    <span x-text="Math.round(moisture)"></span>%
                                </span>
                                <span
                                    class="px-3 py-1 rounded-full text-sm font-bold"
                                    :class="statusBadgeClass"
                                    x-text="statusLabel"
                                ></span>
                            </div>
                        </div>
                        <div class="text-right text-xs text-gray-500 dark:text-gray-400">
                            <p>通知閾値：30%未満でLINE通知</p>
                            <p>水やり回数：<span class="font-semibold text-gray-800 dark:text-gray-200" x-text="wateredCount"></span>回（計 <span x-text="totalWaterMl"></span>ml）</p>
                        </div>
                    </div>

                    {{-- プログレスバー --}}
                    <div class="relative w-full h-10 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden shadow-inner">
                        {{-- 30%閾値ライン --}}
                        <div
                            class="absolute top-0 bottom-0 w-0.5 bg-rose-600/80 z-10"
                            style="left: 30%;"
                            title="通知ライン（30%）"
                        ></div>
                        <div
                            class="h-full transition-all duration-100 ease-linear rounded-full"
                            :class="barColorClass"
                             :style="`width: ${moisture}%; background-color: ${barHexColor};`"
                        ></div>
                    </div>
                    <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400 px-1">
                        <span>0%（カラカラ）</span>
                        <span class="text-rose-600 dark:text-rose-400 font-semibold">30%（通知ライン）</span>
                        <span>70%（うるおい）</span>
                        <span>100%</span>
                    </div>
                </div>

                {{-- 操作ボタン --}}
                <div class="pt-4 flex flex-wrap items-center gap-4">
                    <button
                        type="button"
                        @click="waterPlant()"
                        :disabled="isSubmitting"
                        style="background-color: #0284c7; color: #ffffff;" class="flex-1 min-w-[200px] inline-flex justify-center items-center gap-2 px-6 py-4 hover:opacity-90 disabled:opacity-50 text-lg font-bold rounded-xl shadow transition"
                    >
                        <span>水やりした（250ml・水分100%へ回復）</span>
                    </button>

                    <button
                        type="button"
                        @click="toggleStartPause()"
                        x-show="!isFinished"
                        class="px-6 py-4 rounded-xl font-bold text-base border transition"
                        :class="isRunning
                            ? 'bg-amber-100 text-amber-900 border-amber-300 hover:bg-amber-200'
                            : 'bg-emerald-600 text-white border-emerald-600 hover:bg-emerald-500'"
                    >
                        <span x-text="isRunning ? '一時停止' : (currentDemoDay > 0 ? '再開する' : 'デモ開始')"></span>
                    </button>

                    <button
                        type="button"
                        @click="resetSimulation()"
                        :disabled="isSubmitting"
                        class="px-5 py-4 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 font-semibold rounded-xl border border-gray-300 dark:border-gray-600 transition"
                    >
                        リセット（0日目へ）
                    </button>
                </div>
            </div>

            {{-- 通知ログ & 速度設定 --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- 通知ログ --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-xl p-6">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-bold text-gray-800 dark:text-gray-100">
                            通知・操作ログ
                        </h3>
                        <span
                            class="text-xs px-2.5 py-0.5 rounded-full"
                            :class="hasLineLinked ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'"
                            x-text="hasLineLinked ? 'LINE連携済み' : 'LINE未連携（画面ログモード）'"
                        ></span>
                    </div>

                    <div class="space-y-2 max-h-56 overflow-y-auto text-sm">
                        <template x-if="logs.length === 0">
                            <p class="text-gray-400 dark:text-gray-500 text-xs py-6 text-center">
                                「デモ開始」を押すと、水分が30%を下回ったタイミングでここに通知ログが記録されます。
                            </p>
                        </template>
                        <template x-for="(log, index) in logs" :key="index">
                            <div
                                class="p-3 rounded-lg border text-xs flex items-start justify-between gap-2"
                                :class="log.type === 'notify'
                                    ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200'
                                    : 'bg-sky-50 dark:bg-sky-950/40 border-sky-200 dark:border-sky-800 text-sky-900 dark:text-sky-200'"
                            >
                                <span class="font-medium" x-text="log.message"></span>
                                <span class="text-gray-500 shrink-0" x-text="log.time"></span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- 発表調整用の設定パネル --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-xl p-6 space-y-4">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100">
                        シミュレーション速度・乾燥設定
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        発表の持ち時間に合わせて1分の長さや乾燥スピードを調整できます（初期値は仕様書通り21日＝60秒、減少率14%/日）。
                    </p>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                21日間の再生秒数（秒）
                            </label>
                            <input
                                type="number"
                                min="10"
                                max="300"
                                x-model.number="totalDurationSeconds"
                                :disabled="isRunning"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                                1日あたりの水分減少（%）
                            </label>
                            <input
                                type="number"
                                min="1"
                                max="50"
                                x-model.number="decayRatePerDay"
                                :disabled="isRunning"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm"
                            >
                        </div>
                    </div>

                    <div class="text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3">
                        計算式：水分(%) = max(0, 100 − <span x-text="decayRatePerDay"></span> × 最後の水やりからの経過日数)
                    </div>
                </div>
            </div>
        </div>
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

                get barHexColor() { if (this.moisture >= 70) return '#10b981'; if (this.moisture >= 30) return '#f59e0b'; return '#f43f5e'; }, get barColorClass() {
                    if (this.moisture >= 70) return 'bg-emerald-500';
                    if (this.moisture >= 30) return 'bg-amber-400';
                    return 'bg-rose-500';
                },

                get statusBadgeClass() {
                    if (this.moisture >= 70) return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200';
                    if (this.moisture >= 30) return 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200';
                    return 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-200';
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
