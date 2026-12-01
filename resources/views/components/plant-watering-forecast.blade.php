@props(['date', 'today', 'large' => false])

@php($days = $date ? (int) $today->diffInDays($date->copy()->startOfDay()) : null)

<div {{ $attributes }}>
    @if ($date)
        <time
            datetime="{{ $date->toDateString() }}"
            @class(['font-semibold tabular-nums', 'text-3xl leading-tight tracking-tight sm:text-4xl' => $large])
        >{{ $date->format('n月j日') }}</time>
        @if ($days < 0)
            <span class="inline-flex items-center gap-1 whitespace-nowrap text-xs font-semibold text-[color:var(--plant-overdue-text)] sm:text-sm">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-4 shrink-0">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 7v5h4" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                {{ abs($days) }}日超過
            </span>
        @else
            <span class="whitespace-nowrap text-xs text-[color:var(--plant-muted)] sm:text-sm">
                {{ $days === 0 ? '今日' : 'あと'.$days.'日' }}
            </span>
        @endif
    @elseif ($large)
        <span class="text-lg font-semibold">未定</span>
    @endif
</div>
