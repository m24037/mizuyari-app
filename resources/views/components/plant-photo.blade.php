@props(['plant', 'lazy' => false, 'contain' => false, 'alt' => ''])

<div {{ $attributes->class([
    'relative grid place-items-center overflow-hidden',
    'plant-note' => ! $contain || ! $plant->photo_path,
]) }}>
    @if ($plant->photo_path)
        <img
            src="{{ route('plants.photo', $plant) }}"
            alt="{{ $alt }}"
            @class(['absolute inset-0 h-full w-full', 'object-contain' => $contain, 'object-cover' => ! $contain])
            @if ($lazy) loading="lazy" @endif
            decoding="async"
        >
    @else
        <span class="sr-only">写真未登録</span>
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4 text-[color:var(--plant-muted)]">
            <rect x="4" y="4" width="16" height="16" rx="2" />
            <circle cx="9" cy="9" r="1" />
            <path d="m4 17 5-5 3 3 4-4 4 4" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    @endif
</div>
