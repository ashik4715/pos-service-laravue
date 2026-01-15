<?php

namespace App\Traits;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant()
    {
        // Auto-assign tenant_id when creating
        static::creating(function ($model) {
            if (! $model->tenant_id && app()->bound('tenant')) {
                $model->tenant_id = app('tenant')->id;
            }
        });

        // Apply tenant global scope SAFELY
        static::addGlobalScope('tenant', function (Builder $builder) {
            if (! app()->bound('tenant')) {
                // 🚨 DO NOTHING if tenant is not resolved
                return;
            }

            $tenant = app('tenant');

            if (! $tenant || ! $tenant->id) {
                return;
            }

            $builder->where(
                $builder->getModel()->getTable() . '.tenant_id',
                $tenant->id
            );
        });
    }
}