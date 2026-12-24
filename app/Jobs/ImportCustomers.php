<?php

namespace App\Jobs;

use App\Models\Import;
use Generator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportCustomers implements ShouldQueue
{
    use Queueable;

    private const BATCH_SIZE = 500;

    private const MAX_ERRORS = 20;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public Import $import) {}

    public function handle(): void
    {
        $header = $this->rows()->current();
        $header = array_map(
            fn ($column) => strtolower(trim((string) $column, " \t\xEF\xBB\xBF")),
            $header ?? [],
        );

        if (array_diff(['name', 'email'], $header) !== []) {
            $this->import->update([
                'status' => 'failed',
                'error_message' => 'The file needs "name" and "email" columns in its first row.',
            ]);

            return;
        }

        // Counters restart on a retry; the upsert makes that safe
        $this->import->update([
            'status' => 'processing',
            'total_rows' => iterator_count($this->rows()) - 1,
            'processed_rows' => 0,
            'failed_rows' => 0,
            'error_message' => null,
            'row_errors' => null,
        ]);

        $batch = [];
        $processed = 0;
        $failed = 0;
        $errors = [];

        foreach ($this->rows() as $index => $values) {
            if ($index === 0) {
                continue;
            }

            $processed++;
            $customer = $this->parse($header, $values);

            if (is_string($customer)) {
                $failed++;

                // Keep only the first few, so a bad file can't bloat the table
                if (count($errors) < self::MAX_ERRORS) {
                    $errors[] = ['row' => $index + 1, 'message' => $customer];
                }
            } else {
                // Keyed by email: one upsert cannot touch the same row twice
                $batch[$customer['email']] = $customer;
            }

            if ($processed % self::BATCH_SIZE === 0) {
                $this->save($batch, $processed, $failed);
                $batch = [];
            }
        }

        $this->save($batch, $processed, $failed);
        $this->import->update(['status' => 'completed', 'row_errors' => $errors]);
    }

    public function failed(?Throwable $exception): void
    {
        // The technical detail goes to the log, not to the user
        $this->import->update([
            'status' => 'failed',
            'error_message' => 'Something went wrong on our side. Please upload the file again.',
        ]);
    }

    /** Streams the file one row at a time, skipping blank lines. */
    private function rows(): Generator
    {
        $stream = Storage::readStream($this->import->path);

        try {
            $index = 0;

            while (($row = fgetcsv($stream, escape: '')) !== false) {
                if ($row !== [null]) {
                    yield $index++ => $row;
                }
            }
        } finally {
            fclose($stream);
        }
    }

    private function parse(array $header, array $values): array|string
    {
        if (count($values) !== count($header)) {
            return 'Wrong number of columns.';
        }

        $row = array_map(fn ($value) => trim((string) $value), array_combine($header, $values));
        $city = $row['city'] ?? '';

        foreach ([$row['name'], $row['email'], $city] as $value) {
            if (! mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > 255) {
                return 'A value is too long or not UTF-8 text.';
            }
        }

        if ($row['name'] === '') {
            return 'Name is missing.';
        }

        if (! filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Email address is not valid.';
        }

        return [
            'user_id' => $this->import->user_id,
            'name' => $row['name'],
            'email' => strtolower($row['email']),
            'city' => $city === '' ? null : $city,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function save(array $batch, int $processed, int $failed): void
    {
        DB::transaction(function () use ($batch, $processed, $failed) {
            if ($batch !== []) {
                DB::table('customers')->upsert(
                    array_values($batch),
                    ['user_id', 'email'],
                    ['name', 'city', 'updated_at'],
                );
            }

            $this->import->update([
                'processed_rows' => $processed,
                'failed_rows' => $failed,
            ]);
        });
    }
}
