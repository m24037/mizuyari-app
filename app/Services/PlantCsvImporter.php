<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PlantCsvImporter
{
    private const HEADERS = ['name', 'species', 'location', 'pot_size', 'daily_base_ml', 'default_interval_days'];

    private const MAX_ROWS = 500;

    /**
     * @return array{imported:int, errors:array<int,string>}
     */
    public function import(User $user, string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return ['imported' => 0, 'errors' => ['ファイルを開けませんでした。']];
        }

        $first = fgets($handle);
        $first = $first === false ? '' : preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $header = array_map('trim', str_getcsv(rtrim($first, "\r\n")));

        if ($header !== self::HEADERS) {
            fclose($handle);

            return ['imported' => 0, 'errors' => ['見出し行が正しくありません。必要な列：'.implode(',', self::HEADERS)]];
        }

        $rows = [];
        $errors = [];
        $names = $user->plants()->pluck('name')->all();
        $line = 1;

        while (($cols = fgetcsv($handle)) !== false) {
            $line++;
            if ($cols === [null]) {
                continue; // 空行
            }
            if (count($rows) >= self::MAX_ROWS) {
                $errors[$line] = '行数の上限（'.self::MAX_ROWS.'行）を超えています。';
                break;
            }
            $line++;
            if ($cols === [null]) {
                continue; // 空行
            }
            if (count($rows) >= self::MAX_ROWS) {
                $errors[$line] = '行数の上限（'.self::MAX_ROWS.'行）を超えています。';
                break;
            }
            if (count($cols) > count(self::HEADERS)) {
                $errors[$line] = '列が多すぎます（'.count(self::HEADERS).'列まで）。';

                continue;
            }

            $data = array_combine(self::HEADERS, array_pad(array_map('trim', $cols), count(self::HEADERS), ''));
            $data = array_map(fn ($v) => $v === '' ? null : $v, $data);

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'species' => ['nullable', 'string', 'max:255'],
                'location' => ['nullable', 'string', 'max:255'],
                'pot_size' => ['nullable', 'in:小,中,大'],
                'daily_base_ml' => ['required', 'integer', 'min:1', 'max:10000'],
                'default_interval_days' => ['required', 'integer', 'min:1', 'max:365'],
            ]);

            if ($validator->fails()) {
                $errors[$line] = $validator->errors()->first();

                continue;
            }

            if (in_array($data['name'], $names, true)) {
                $errors[$line] = "「{$data['name']}」はすでに登録されています。";

                continue;
            }

            $names[] = $data['name'];
            $rows[] = $data;
        }
        fclose($handle);

        if ($errors !== []) {
            return ['imported' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($user, $rows) {
            foreach ($rows as $row) {
                $user->plants()->create($row);
            }
        });

        return ['imported' => count($rows), 'errors' => []];
    }
}
