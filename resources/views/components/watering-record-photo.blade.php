@props(['plant', 'record'])

@php($photoUrl = route('plants.watering-logs.photo', [$plant, $record]))

<a
    href="{{ $photoUrl }}"
    target="_blank"
    rel="noopener"
    aria-label="{{ $record->watered_at->copy()->setTimezone(\App\Http\Requests\StoreWateringLogRequest::TIMEZONE)->format('Y年n月j日 H:i') }}の写真を別のタブで開く"
    {{ $attributes->class('plant-note relative block overflow-hidden rounded-lg') }}
>
    <img
        src="{{ $photoUrl }}"
        alt="水やり記録の写真"
        class="absolute inset-0 h-full w-full object-cover"
        loading="lazy"
        decoding="async"
    >
</a>
