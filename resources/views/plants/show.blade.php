<x-app-layout plant-theme plant-editorial>
    @php($latestLog = $plant->wateringLogs->first())
    @php($photoLogs = $plant->wateringLogs->filter(fn ($log) => filled($log->photo_path)))
    @php($timezone = \App\Http\Requests\StoreWateringLogRequest::TIMEZONE)

    <div lang="ja" x-data x-on:open-watering-entry="$dispatch('open-modal', 'watering-entry')">
        <div class="plant-content grid gap-6 pb-12 pt-6 sm:gap-8 sm:pt-9">
            <header class="grid gap-3">
                <a href="{{ route('plants.index') }}" class="inline-flex min-h-11 w-fit items-center gap-1.5 rounded-sm text-sm font-medium text-[color:var(--plant-muted)] hover:underline">
                    <span aria-hidden="true">←</span> 今日の水やりへ
                </a>
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h1 class="plant-page-title min-w-0">{{ $plant->name }}</h1>
                    <x-plant-watering-button :$plant primary />
                </div>
            </header>

            <x-plant-status />

            <div class="grid gap-6 md:grid-cols-[minmax(0,1.37fr)_minmax(0,1fr)] md:gap-9">
                <div class="plant-photo-frame self-start p-1.5">
                    <x-plant-photo :$plant contain :alt="$plant->name.'の全体写真'" class="aspect-[4/3] rounded-2xl" />
                </div>

                <div class="grid min-w-0 content-start gap-4 sm:gap-5">
                    <section aria-labelledby="next-watering-heading" class="grid justify-items-start gap-1 border-b border-[color:var(--plant-line)] pb-4">
                        <h2 id="next-watering-heading" class="text-sm text-[color:var(--plant-muted)]">次回予測日</h2>
                        <x-plant-watering-forecast :date="$plant->next_watering_date" :today="today($timezone)" large class="grid gap-1" />
                    </section>

                    <section aria-labelledby="latest-watering-heading" class="grid gap-2 border-b border-[color:var(--plant-line)] pb-4">
                        <h2 id="latest-watering-heading" class="font-semibold">最新の記録</h2>
                        @if ($latestLog)
                            <div @class(['grid gap-3', 'grid-cols-[minmax(0,1fr)_4.5rem] sm:grid-cols-[minmax(0,1fr)_5.5rem]' => filled($latestLog->photo_path)])>
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-baseline gap-x-2 gap-y-1 font-semibold tabular-nums">
                                        <time datetime="{{ $latestLog->watered_at->toIso8601String() }}">{{ $latestLog->watered_at->copy()->setTimezone($timezone)->format('Y/m/d H:i') }}</time>
                                        <span class="whitespace-nowrap">{{ number_format($latestLog->amount_ml) }} mL</span>
                                    </p>
                                    @if (filled($latestLog->memo))
                                        <p class="mt-1 whitespace-pre-wrap break-words text-sm text-[color:var(--plant-muted)]">{{ $latestLog->memo }}</p>
                                    @endif
                                </div>
                                @if (filled($latestLog->photo_path))
                                    <x-watering-record-photo :$plant :record="$latestLog" class="aspect-square" />
                                @endif
                            </div>
                        @else
                            <p class="text-sm text-[color:var(--plant-muted)]">水やり記録はまだありません。</p>
                        @endif

                        @if (Route::has('plants.watering-logs.index'))
                            <a href="{{ route('plants.watering-logs.index', $plant) }}" class="inline-flex min-h-8 w-fit items-center rounded-sm text-sm font-medium underline underline-offset-4">水やり履歴を見る</a>
                        @endif
                    </section>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                        @if (filled($plant->species))
                            <div class="min-w-0">
                                <dt class="text-xs text-[color:var(--plant-muted)]">種類</dt>
                                <dd class="mt-1 break-words font-medium">{{ $plant->species }}</dd>
                            </div>
                        @endif
                        @if (filled($plant->location))
                            <div class="min-w-0">
                                <dt class="text-xs text-[color:var(--plant-muted)]">置き場所</dt>
                                <dd class="mt-1 break-words font-medium">{{ $plant->location }}</dd>
                            </div>
                        @endif
                        @if ($plant->pot_size)
                            <div>
                                <dt class="text-xs text-[color:var(--plant-muted)]">鉢サイズ</dt>
                                <dd class="mt-1 font-medium">{{ $plant->pot_size }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs text-[color:var(--plant-muted)]">基準給水量</dt>
                            <dd class="mt-1 font-medium">{{ number_format($plant->daily_base_ml) }} mL</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[color:var(--plant-muted)]">水やり間隔の目安</dt>
                            <dd class="mt-1 font-medium">{{ $plant->default_interval_days }}日</dd>
                        </div>
                        @if ($plant->created_at)
                            <div>
                                <dt class="text-xs text-[color:var(--plant-muted)]">登録日</dt>
                                <dd class="mt-1 font-medium">
                                    <time datetime="{{ $plant->created_at->toIso8601String() }}">{{ $plant->created_at->copy()->setTimezone($timezone)->format('Y/m/d') }}</time>
                                </dd>
                            </div>
                        @endif
                    </dl>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('plants.edit', $plant) }}" class="plant-secondary inline-flex min-h-11 items-center rounded-lg border px-3 text-sm font-semibold">編集</a>
                        <button type="button" x-on:click="$dispatch('open-modal', 'delete-plant')" aria-haspopup="dialog" class="min-h-11 rounded-lg px-3 text-sm font-medium text-[color:var(--plant-danger)] hover:underline">削除</button>
                    </div>
                </div>
            </div>

            <section aria-labelledby="growth-records-heading" class="grid gap-2">
                <h2 id="growth-records-heading" class="border-b border-[color:var(--plant-line)] pb-2 text-lg font-semibold">成長記録</h2>
                @if ($photoLogs->isEmpty())
                    <p class="py-2 text-sm text-[color:var(--plant-muted)]">写真付きの水やり記録はまだありません。</p>
                @else
                    <ol role="list" class="divide-y divide-[color:var(--plant-line)]">
                        @foreach ($photoLogs as $record)
                            <li class="grid grid-cols-[minmax(0,1fr)_5.5rem] items-start gap-4 py-3 sm:grid-cols-[minmax(0,1fr)_7rem]">
                                <div class="grid gap-2 text-sm">
                                    <time datetime="{{ $record->watered_at->toIso8601String() }}" class="font-semibold tabular-nums">{{ $record->watered_at->copy()->setTimezone($timezone)->format('Y/m/d H:i') }}</time>
                                    @if (filled($record->memo))
                                        <p class="whitespace-pre-wrap break-words text-[color:var(--plant-muted)]">{{ $record->memo }}</p>
                                    @endif
                                </div>
                                <x-watering-record-photo :$plant :$record class="aspect-[4/3]" />
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <x-modal name="watering-entry" maxWidth="md" aria-labelledby="watering-entry-heading" :focus-input="true">
            <div class="p-5 sm:p-7">
                <h2 id="watering-entry-heading" class="text-2xl font-bold tracking-tight">水やりを記録</h2>
                <p class="mb-5 mt-1 break-words text-[color:var(--plant-muted)]">{{ $plant->name }}</p>
                <x-watering-entry-form :action="route('plants.watering-logs.store', $plant)" modal />
            </div>
        </x-modal>

        <x-modal name="delete-plant" maxWidth="md" aria-labelledby="delete-plant-heading" focusable>
            <form method="POST" action="{{ route('plants.destroy', $plant) }}" class="grid gap-4 p-5 sm:p-7">
                @csrf
                @method('DELETE')
                <h2 id="delete-plant-heading" class="text-xl font-bold">植物を削除しますか？</h2>
                <p class="break-words text-sm text-[color:var(--plant-muted)]">「{{ $plant->name }}」と、その水やり記録が削除されます。</p>
                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" x-on:click="$dispatch('close')" class="plant-secondary min-h-11 rounded-lg border px-4 text-sm font-semibold">キャンセル</button>
                    <button type="submit" class="min-h-11 rounded-lg border border-current px-4 text-sm font-semibold text-[color:var(--plant-danger)] hover:underline">削除する</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-layout>
