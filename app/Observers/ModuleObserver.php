<?php

namespace App\Observers;

use App\Events\ModuleUpdated;
use App\Support\Realtime;
use Illuminate\Database\Eloquent\Model;

class ModuleObserver
{
    public function created(Model $model): void
    {
        Realtime::send(ModuleUpdated::fromModel($model, 'created'));
    }

    public function updated(Model $model): void
    {
        $changes = collect($model->getChanges())
            ->except(['updated_at'])
            ->all();

        if ($changes === []) {
            return;
        }

        Realtime::send(ModuleUpdated::fromModel($model, 'updated', $changes));
    }

    public function deleted(Model $model): void
    {
        Realtime::send(ModuleUpdated::fromModel($model, 'deleted'));
    }
}
