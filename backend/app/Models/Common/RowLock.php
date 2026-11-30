<?php

namespace App\Models\Common;

use Illuminate\Database\Eloquent\Model;

class RowLock
{
    // Bloquea la fila hasta el final de la transacción en curso (SELECT … FOR UPDATE)
    public static function lock(Model $model): void
    {
        $model->newQuery()->whereKey($model->getKey())->lockForUpdate()->first();
    }
}
