<?php

namespace App\Console\Commands;

use App\Models\PsocOccupation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportPsocData extends Command
{
    protected $signature = 'psoc:import {--path=storage/app/psoc/psoc_2022.json : Path to the PSOC 2022 JSON dataset}';

    protected $description = 'Import PSA PSOC 2022 unit-group occupations into psoc_occupations';

    public function handle(): int
    {
        $path = (string) $this->option('path');
        if (! str_starts_with($path, '/') && ! preg_match('/^[A-Za-z]:\\\\/', $path)) {
            $path = base_path($path);
        }

        if (! is_file($path)) {
            $this->error("PSOC JSON file not found: {$path}");
            return self::FAILURE;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            $this->error("Unable to read PSOC JSON file: {$path}");
            return self::FAILURE;
        }

        try {
            $records = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            $this->error('Invalid PSOC JSON: ' . $e->getMessage());
            return self::FAILURE;
        }

        if (! is_array($records) || empty($records) || ! array_is_list($records)) {
            $this->error('PSOC JSON must be a non-empty list of occupation objects.');
            return self::FAILURE;
        }

        if ($this->option('path') === 'storage/app/psoc/psoc_2022.json' && count($records) !== 466) {
            $this->error('PSOC 2022 JSON must contain exactly 466 occupation records.');
            return self::FAILURE;
        }

        $now = now();
        $rows = [];
        $seenSourceIds = [];

        foreach ($records as $index => $record) {
            if (! is_array($record)) {
                $this->error("Invalid record at index {$index}.");
                return self::FAILURE;
            }

            $sourceId = isset($record['id']) && is_numeric($record['id']) ? (int) $record['id'] : 0;
            $unitCode = trim((string) ($record['unitcode'] ?? ''));
            $unitTitle = trim((string) ($record['unit_title'] ?? ''));
            $minorCode = trim((string) ($record['minorcode'] ?? ''));
            $minorTitle = trim((string) ($record['minor_title'] ?? ''));
            $submajorCode = trim((string) ($record['submajorcode'] ?? ''));
            $submajorTitle = trim((string) ($record['submajor_title'] ?? ''));
            $majorCode = trim((string) ($record['majorcode'] ?? ''));
            $majorTitle = trim((string) ($record['major_title'] ?? ''));

            if (
                $sourceId <= 0 ||
                $unitCode === '' || $unitTitle === '' ||
                $minorCode === '' || $minorTitle === '' ||
                $submajorCode === '' || $submajorTitle === '' ||
                $majorCode === '' || $majorTitle === ''
            ) {
                $this->error("Missing required PSOC fields at record index {$index}.");
                return self::FAILURE;
            }

            if (isset($seenSourceIds[$sourceId])) {
                $this->error("Duplicate source_id {$sourceId} at record index {$index}.");
                return self::FAILURE;
            }
            $seenSourceIds[$sourceId] = true;

            $rows[] = [
                'source_id' => $sourceId,
                'unit_code' => $unitCode,
                'unit_title' => $unitTitle,
                'unit_desc' => isset($record['unitdesc']) ? trim((string) $record['unitdesc']) : null,
                'minor_code' => $minorCode,
                'minor_title' => $minorTitle,
                'minor_desc' => isset($record['minor_desc']) ? trim((string) $record['minor_desc']) : null,
                'submajor_code' => $submajorCode,
                'submajor_title' => $submajorTitle,
                'submajor_desc' => isset($record['submajordesc']) ? trim((string) $record['submajordesc']) : null,
                'major_code' => $majorCode,
                'major_title' => $majorTitle,
                'major_desc' => isset($record['majordesc']) ? trim((string) $record['majordesc']) : null,
                'version' => trim((string) ($record['version'] ?? '2022')) ?: '2022',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, 200) as $chunk) {
                PsocOccupation::upsert(
                    $chunk,
                    ['source_id'],
                    [
                        'unit_code',
                        'unit_title',
                        'unit_desc',
                        'minor_code',
                        'minor_title',
                        'minor_desc',
                        'submajor_code',
                        'submajor_title',
                        'submajor_desc',
                        'major_code',
                        'major_title',
                        'major_desc',
                        'version',
                        'updated_at',
                    ]
                );
            }
        });

        $total = PsocOccupation::count();
        $this->info("PSOC import complete. Total psoc_occupations: {$total}");

        return self::SUCCESS;
    }
}
