<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportPlantsRequest;
use App\Services\PlantCsvImporter;

class PlantImportController extends Controller
{
    public function create()
    {
        return view('plants.import');
    }

    public function store(ImportPlantsRequest $request, PlantCsvImporter $importer)
    {
        $result = $importer->import($request->user(), $request->file('file')->getRealPath());

        if ($result['errors'] !== []) {
            return back()->with('import_errors', $result['errors']);
        }

        return redirect()->route('plants.index')
            ->with('success', "{$result['imported']}件の植物を取り込みました。");
    }
}
