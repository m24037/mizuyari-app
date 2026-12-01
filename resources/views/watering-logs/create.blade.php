<x-app-layout plant-theme plant-editorial>
    <div lang="ja" class="plant-content py-8">
        <section aria-labelledby="watering-create-heading" class="plant-paper mx-auto max-w-lg rounded-3xl border p-5 sm:p-7">
            <h1 id="watering-create-heading" class="text-2xl font-bold tracking-tight">水やりを記録</h1>
            <p class="mb-5 mt-1 break-words text-[color:var(--plant-muted)]">{{ $plant->name }}</p>
            <x-watering-entry-form :action="route('plants.watering-logs.store', $plant)" :back="route('plants.show', $plant)" />
        </section>
    </div>
</x-app-layout>
