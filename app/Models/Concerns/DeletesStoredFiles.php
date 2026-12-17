<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

trait DeletesStoredFiles
{
    public static function bootDeletesStoredFiles(): void
    {
        static::deleting(function (Model $model): void {
            /** @var array<int, string> $columns */
            $columns = method_exists($model, 'storedFileColumns') ? $model->storedFileColumns() : [];
            foreach ($columns as $column) {
                self::purgeStoredFilePath($model->getAttribute($column));
            }
        });

        static::updating(function (Model $model): void {
            /** @var array<int, string> $columns */
            $columns = method_exists($model, 'storedFileColumns') ? $model->storedFileColumns() : [];
            foreach ($columns as $column) {
                if ($model->isDirty($column)) {
                    $original = $model->getOriginal($column);
                    if ($original !== $model->getAttribute($column)) {
                        self::purgeStoredFilePath($original);
                    }
                }
            }
        });
    }

    private static function purgeStoredFilePath(mixed $path): void
    {
        if (! is_string($path)) {
            return;
        }

        $clean = ltrim(trim($path), '/');
        if ($clean === '' || str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return;
        }

        foreach (['local', 'public'] as $disk) {
            try {
                if (Storage::disk($disk)->exists($clean)) {
                    Storage::disk($disk)->delete($clean);
                }
            } catch (\Throwable) {
                // Jangan menggagalkan transaksi DB jika file sudah tidak ada di filesystem
            }
        }
    }
}
