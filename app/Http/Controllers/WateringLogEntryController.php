<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWateringLogRequest;
use App\Models\Plant;
use App\Models\WateringLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WateringLogEntryController extends Controller
{
    public function create(Plant $plant): View
    {
        $this->authorize('view', $plant);

        return view('watering-logs.create', compact('plant'));
    }

    public function store(StoreWateringLogRequest $request, Plant $plant): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['watered_at'] = CarbonImmutable::createFromFormat(
            '!'.StoreWateringLogRequest::DATETIME_FORMAT,
            $attributes['watered_at'],
            StoreWateringLogRequest::TIMEZONE,
        )->setTimezone(config('app.timezone'));

        $plant->wateringLogs()->create($attributes);

        return redirect()->route('plants.show', $plant)->with('success', '水やりを記録しました。');
    }

    public function photo(Plant $plant, WateringLog $wateringLog): StreamedResponse
    {
        $this->authorize('view', $plant);

        $path = $wateringLog->photo_path;
        abort_unless(filled($path), 404);

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $disk = Storage::disk('public');
            abort_unless($disk->exists($path), 404);
        }

        $mimeType = $disk->mimeType($path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png'], true), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
