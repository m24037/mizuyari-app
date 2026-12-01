@props(['plant', 'primary' => false])

<a
    href="{{ route('plants.watering-logs.create', $plant) }}"
    data-plant-name="{{ $plant->name }}"
    data-watering-action="{{ route('plants.watering-logs.store', $plant) }}"
    x-on:click.prevent="$dispatch('open-watering-entry', { name: $el.dataset.plantName, action: $el.dataset.wateringAction })"
    aria-haspopup="dialog"
    aria-label="{{ $plant->name }}の{{ $primary ? '水やりを記録' : '記録する' }}"
    {{ $attributes->class([
        'inline-flex min-h-11 shrink-0 items-center justify-center text-sm font-semibold',
        'plant-primary plant-press gap-2 rounded-full py-1.5 pl-3 pr-1.5 sm:gap-3 sm:pl-4' => $primary,
        'plant-secondary rounded-lg border px-2 sm:px-3' => ! $primary,
    ]) }}
>
    @if ($primary)
        水やりを記録
        <span class="plant-action-icon grid size-7 shrink-0 place-items-center rounded-full sm:size-8" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4">
                <path d="M12 3c-1.6 3-6 6.8-6 11a6 6 0 1 0 12 0c0-4.2-4.4-8-6-11Z" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </span>
    @else
        記録する
    @endif
</a>
