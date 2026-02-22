<?php

namespace App\Observers;

use App\Events\ModuleUpdated;
use Illuminate\Database\Eloquent\Model;

class ModuleObserver
{
    public function created(Model $model): void
    {
        broadcast(ModuleUpdated::fromModel($model, 'created'));
    }

    public function updated(Model $model): void
    {
        $changes = collect($model->getChanges())
            ->except(['updated_at'])
            ->all();

        if ($changes === []) {
            return;
        }

        broadcast(ModuleUpdated::fromModel($model, 'updated', $changes));
    }

    public function deleted(Model $model): void
    {
        broadcast(ModuleUpdated::fromModel($model, 'deleted'));
    }
}
