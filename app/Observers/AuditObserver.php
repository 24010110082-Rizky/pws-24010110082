<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuditObserver
{
    // Kolom yang tidak dimasukkan ke changes
    private const IGNORED = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function created(Model $model): void
    {
        $this->write($model, 'created', $this->snapshot($model, 'new'));
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach ($model->getChanges() as $column => $new) {
            if (in_array($column, self::IGNORED, true)) {
                continue;
            }

            $changes[$column] = ['old' => $model->getOriginal($column), 'new' => $new];
        }

        // restore() juga memicu event updated (deleted_at berubah). Setelah kolom
        // yang dikecualikan dibuang, changes kosong, jadi tidak perlu ditulis.
        if ($changes === []) {
            return;
        }

        $this->write($model, 'updated', $changes);
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted', $this->snapshot($model, 'old'));
    }

    public function restored(Model $model): void
    {
        $this->write($model, 'restored', $this->snapshot($model, 'new'));
    }

    /**
     * Semua kolom. $side = 'new': old null (created, restored).
     * $side = 'old': new null (deleted).
     */
    private function snapshot(Model $model, string $side): array
    {
        $changes = [];

        foreach ($model->getAttributes() as $column => $value) {
            if (in_array($column, self::IGNORED, true)) {
                continue;
            }

            $changes[$column] = $side === 'new'
                ? ['old' => null, 'new' => $value]
                : ['old' => $value, 'new' => null];
        }

        return $changes;
    }

    private function write(Model $model, string $action, array $changes): void
    {
        $entity = Str::snake(class_basename($model));

        Log::channel('audit')->info("{$entity}.{$action}", [
            // rescue(): kalau tidak ada token (mis. dari tinker), user_id null
            'user_id' => rescue(fn () => auth('api')->id(), null, false),
            'id' => $model->getKey(),
            'changes' => $changes,
        ]);
    }
}