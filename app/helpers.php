<?php

use App\Models\Tenant;

if (!function_exists('tenant')) {
    /**
     * Get the current tenant from the container
     */
    function tenant(): ?Tenant
    {
        return app()->has(Tenant::class) ? app(Tenant::class) : null;
    }
}
