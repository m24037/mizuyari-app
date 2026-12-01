@props(['plant', 'today', 'featured' => false])

@if ($featured)
    <section aria-label="優先する水やり" class="plant-photo-frame grid min-w-0 grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] gap-3 p-1.5 sm:gap-5 lg:grid-cols-2">
        <a href="{{ route('plants.show', $plant) }}" aria-label="{{ $plant->name }}の詳細を開く" class="grid min-w-0 rounded-2xl">
            <x-plant-photo :$plant class="min-h-36 rounded-2xl sm:min-h-48" />
        </a>

        <div class="grid min-w-0 content-center justify-items-start gap-3 py-3 pr-1.5 sm:pr-3">
            <div class="min-w-0">
                <h2 class="break-words text-xl font-bold leading-tight tracking-tight sm:text-2xl">
                    <a href="{{ route('plants.show', $plant) }}" class="hover:underline hover:underline-offset-4">{{ $plant->name }}</a>
                </h2>
                @if (filled($plant->location))
                    <p class="mt-1 break-words text-xs text-[color:var(--plant-muted)] sm:text-sm">{{ $plant->location }}</p>
                @endif
            </div>
            <x-plant-watering-forecast :date="$plant->next_watering_date" :$today class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm" />
            <x-plant-watering-button :$plant primary />
        </div>
    </section>
@else
    <li class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-2 gap-y-1 py-2.5 sm:grid-cols-[minmax(0,1fr)_minmax(6rem,0.45fr)_auto] sm:gap-4">
        <a href="{{ route('plants.show', $plant) }}" class="group grid min-w-0 grid-cols-[2.75rem_minmax(0,1fr)] items-center gap-2 rounded-lg sm:grid-cols-[3rem_minmax(0,1fr)] sm:gap-3">
            <x-plant-photo :$plant lazy class="aspect-square rounded-lg" />
            <div class="min-w-0">
                <h3 class="break-words font-semibold group-hover:underline group-hover:underline-offset-4">{{ $plant->name }}</h3>
                @if (filled($plant->location))
                    <p class="break-words text-xs text-[color:var(--plant-muted)]">{{ $plant->location }}</p>
                @endif
            </div>
        </a>
        <x-plant-watering-forecast :date="$plant->next_watering_date" :$today class="col-start-1 row-start-2 flex flex-wrap items-baseline gap-x-2 pl-[3.25rem] text-xs empty:hidden sm:col-start-2 sm:row-start-1 sm:grid sm:pl-0 sm:text-sm" />
        <x-plant-watering-button :$plant class="col-start-2 row-span-2 row-start-1 sm:col-start-3 sm:row-span-1" />
    </li>
@endif
