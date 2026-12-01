<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWateringLogRequest;
use App\Models\Plant;
use App\Models\WateringLog;
use App\Services\WateringLogPhotoStorage;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class WateringLogEntryController extends Controller
{
    public function create(Plant $plant): View
    {
        $this->authorize('view', $plant);

        return view('watering-logs.create', compact('plant'));
    }

    public function store(StoreWateringLogRequest $request, Plant $plant, WateringLogPhotoStorage $photos): RedirectResponse
    {
        $attributes = $request->safe()->except('photo');
        $attributes['watered_at'] = CarbonImmutable::createFromFormat(
            '!'.StoreWateringLogRequest::DATETIME_FORMAT,
            $attributes['watered_at'],
            StoreWateringLogRequest::TIMEZONE,
        )->setTimezone(config('app.timezone'));

        $path = $request->file('photo')?->store('watering-logs', 'local');
        if ($path === false) {
            return redirect()->route('plants.watering-logs.create', $plant)
                ->withInput($request->safe()->except('photo'))
                ->withErrors(['photo' => '写真を保存できませんでした。もう一度お試しください。']);
        }

        try {
            $plant->getConnection()->transaction(
                fn () => $plant->wateringLogs()->create($attributes + ['photo_path' => $path]),
            );
        } catch (Throwable $exception) {
            $photos->delete($path);

            throw $exception;
        }

        return redirect()->route('plants.show', $plant)->with('success', '水やりを記録しました。');
    }

    public function photo(Plant $plant, WateringLog $wateringLog, WateringLogPhotoStorage $photos): StreamedResponse
    {
        $this->authorize('view', $plant);

        $path = $wateringLog->photo_path;
        abort_unless(filled($path), 404);

        $disk = $photos->diskFor($path);
        abort_unless($disk->exists($path), 404);

        $mimeType = $disk->mimeType($path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png'], true), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
