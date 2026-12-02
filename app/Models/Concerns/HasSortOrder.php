<?php

namespace App\Models\Concerns;

/** New records go to the end of the list (drag-and-drop in the admin then reorders them). */
trait HasSortOrder
{
    protected static function bootHasSortOrder(): void
    {
        static::creating(function ($model) {
            if (empty($model->sort_order)) {
                $model->sort_order = ((int) static::query()->max('sort_order')) + 1;
            }
        });
    }
}
