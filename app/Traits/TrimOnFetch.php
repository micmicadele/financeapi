<?php

namespace App\Traits;

trait TrimOnFetch
{
    public static function bootTrimOnFetch()
    {
        static::retrieved(function ($model) {
            foreach ($model->attributes as $key => $value) {
                if (is_string($value)) {
                    $model->setAttribute($key, trim($value));
                }
            }
        });
    }
}
