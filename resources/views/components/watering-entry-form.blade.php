@props(['action' => '', 'modal' => false, 'back' => null])

@php
    $wateredAt = old('watered_at');
    $amount = old('amount_ml');
    $memo = is_string(old('memo')) ? old('memo') : '';
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    {{ $attributes->class('grid gap-4') }}
    x-data="wateringEntryForm(@js($memo))"
    x-on:submit="submitEntry($event)"
    x-on:pageshow.window="submitting = false"
    @if ($modal)
        x-on:open-modal.window="if ($event.detail === 'watering-entry') resetEntry($el)"
    @endif
>
    @csrf

    <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,0.65fr)]">
        <div class="min-w-0">
            <x-input-label for="watered-at" value="日時（日本時間）" />
            <x-text-input
                id="watered-at"
                name="watered_at"
                type="datetime-local"
                class="mt-1 block min-h-11 w-full min-w-0"
                :value="is_string($wateredAt) ? $wateredAt : now(\App\Http\Requests\StoreWateringLogRequest::TIMEZONE)->format(\App\Http\Requests\StoreWateringLogRequest::DATETIME_FORMAT)"
                x-ref="wateredAt"
                required
            />
            <x-input-error :messages="$errors->get('watered_at')" class="mt-1" />
        </div>

        <div class="min-w-0">
            <x-input-label for="watering-amount" value="給水量（mL）" />
            <x-text-input
                id="watering-amount"
                name="amount_ml"
                type="number"
                inputmode="numeric"
                data-modal-autofocus
                class="mt-1 block min-h-11 w-full min-w-0"
                :value="is_scalar($amount) ? $amount : null"
                required
                min="1"
                max="4294967295"
            />
            <x-input-error :messages="$errors->get('amount_ml')" class="mt-1" />
        </div>
    </div>

    <div>
        <x-input-label for="watering-memo" value="メモ（任意）" />
        <textarea
            id="watering-memo"
            name="memo"
            rows="3"
            maxlength="1000"
            x-model="memo"
            aria-describedby="watering-memo-length"
            class="mt-1 block w-full resize-y rounded-md border-gray-300 shadow-sm"
        >{{ $memo }}</textarea>
        <p id="watering-memo-length" class="mt-1 text-right text-xs text-[color:var(--plant-muted)]">
            <span x-text="memo.length">{{ mb_strlen($memo) }}</span> / 1,000
        </p>
        <x-input-error :messages="$errors->get('memo')" class="mt-1" />
    </div>

    <div>
        <x-input-label for="watering-photo" value="写真（任意）" />
        <input
            id="watering-photo"
            name="photo"
            type="file"
            accept="image/jpeg,image/png"
            aria-describedby="watering-photo-help{{ $errors->has('photo') ? ' watering-photo-error' : '' }}"
            @if ($errors->has('photo')) aria-invalid="true" @endif
            class="mt-1 block min-h-11 w-full cursor-pointer rounded-md border border-gray-300 p-1.5 text-sm file:mr-2 file:rounded file:border-0 file:px-3 file:py-1.5 file:text-sm file:font-medium"
        >
        <p id="watering-photo-help" class="mt-1 text-xs text-[color:var(--plant-muted)]">JPEG・PNGを1枚、5MBまで</p>
        <x-input-error id="watering-photo-error" :messages="$errors->get('photo')" class="mt-1" />
    </div>

    <div class="flex flex-wrap justify-end gap-2 pt-2">
        @if ($modal)
            <button type="button" x-on:click="$dispatch('close')" class="plant-secondary min-h-11 rounded-md border px-4 text-sm font-semibold">キャンセル</button>
        @else
            <a href="{{ $back }}" class="plant-secondary inline-flex min-h-11 items-center rounded-md border px-4 py-2.5 text-sm font-semibold">キャンセル</a>
        @endif
        <button
            type="submit"
            x-bind:disabled="submitting"
            x-text="submitting ? '記録中…' : '記録する'"
            class="plant-primary plant-press min-h-11 rounded-full px-5 py-2.5 text-sm font-semibold disabled:cursor-wait disabled:opacity-60"
        >記録する</button>
    </div>
</form>
