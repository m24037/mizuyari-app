<x-app-layout plant-theme plant-editorial>
    @php
        $duePlants = $schedule->get('due', collect());
        $priorityPlant = $duePlants->first();
        [$overduePlants, $todayPlants] = $duePlants->skip(1)->partition(fn ($plant) => $plant->next_watering_date->lt($today));
        $groups = [
            'overdue' => ['予測日を過ぎた鉢', $overduePlants],
            'today' => ['今日の予定', $todayPlants],
            'upcoming' => ['次の予定', $schedule->get('upcoming', collect())],
            'undated' => ['予測日未定', $schedule->get('undated', collect())],
        ];
    @endphp

    <div
        lang="ja"
        x-data="{ selectedPlant: { name: '', action: '' } }"
        x-on:open-watering-entry="selectedPlant = $event.detail; $dispatch('open-modal', 'watering-entry')"
    >
        <section aria-labelledby="plant-list-heading" class="plant-content grid gap-7 pb-12 pt-6 sm:gap-9 sm:pt-10">
            <header @class([
                'grid items-center gap-5 sm:gap-9',
                'md:grid-cols-[minmax(0,0.83fr)_minmax(0,1.17fr)]' => $priorityPlant,
            ])>
                <div class="flex flex-wrap items-end justify-between gap-x-3 gap-y-4 md:flex-col md:items-start">
                    <div>
                        <h1 id="plant-list-heading" class="plant-page-title">今日の水やり</h1>
                        <time datetime="{{ $today->toDateString() }}" class="mt-2 block text-sm tabular-nums text-[color:var(--plant-muted)] sm:text-base">
                            {{ $today->copy()->locale('ja')->isoFormat('M月D日（ddd）') }}
                        </time>
                    </div>
                    <a
                        href="{{ route('plants.create') }}"
                        x-on:click.prevent="$dispatch('open-modal', 'plant-registration')"
                        aria-haspopup="dialog"
                        class="plant-secondary inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-lg border px-2.5 text-xs font-semibold sm:px-3 sm:text-sm"
                    ><span aria-hidden="true" class="text-base leading-none">＋</span>植物を登録</a>
                </div>

                @if ($priorityPlant)
                    <x-plant-schedule-card :plant="$priorityPlant" :$today featured />
                @endif
            </header>

            <x-plant-status />

            @if ($plants->isEmpty())
                <p class="border-t border-[color:var(--plant-line)] py-5 text-sm text-[color:var(--plant-muted)]">
                    登録された植物はありません。
                </p>
            @else
                @unless ($priorityPlant)
                    <p class="text-sm text-[color:var(--plant-muted)]">今日までに予測日を迎える植物はありません。</p>
                @endunless

                <div>
                    @foreach ($groups as $group => [$heading, $groupPlants])
                        @continue($groupPlants->isEmpty())
                        <section aria-labelledby="{{ $group }}-plants-heading" class="grid border-t border-[color:var(--plant-line)] md:grid-cols-[minmax(0,0.33fr)_minmax(0,1fr)] md:gap-6">
                            <h2 id="{{ $group }}-plants-heading" class="pt-2.5 font-semibold md:pt-5">{{ $heading }}</h2>
                            <ul role="list" class="divide-y divide-[color:var(--plant-line)]">
                                @foreach ($groupPlants as $plant)
                                    <x-plant-schedule-card :$plant :$today />
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        </section>

        <x-modal name="plant-registration" maxWidth="md" aria-labelledby="plant-registration-heading" focusable>
            <div class="p-5 sm:p-7">
                <h2 id="plant-registration-heading" class="mb-5 text-2xl font-bold tracking-tight">新しい植物の登録</h2>
                <x-plant-form modal />
            </div>
        </x-modal>

        <x-modal name="watering-entry" maxWidth="md" aria-labelledby="watering-entry-heading" :focus-input="true">
            <div class="p-5 sm:p-7">
                <h2 id="watering-entry-heading" class="text-2xl font-bold tracking-tight">水やりを記録</h2>
                <p class="mb-5 mt-1 break-words text-[color:var(--plant-muted)]" x-text="selectedPlant.name"></p>
                <x-watering-entry-form x-bind:action="selectedPlant.action" modal />
            </div>
        </x-modal>
    </div>
</x-app-layout>
