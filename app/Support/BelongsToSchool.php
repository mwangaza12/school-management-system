<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Global tenant scoping. Every model using this trait is automatically
 * filtered to the active school on reads, and stamped with the school on
 * creates — the core of the multi-tenant (SaaS) design.
 */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $builder) {
            if ($schoolId = TenantContext::id()) {
                $builder->where($builder->getModel()->getTable().'.school_id', $schoolId);
            }
        });

        static::creating(function (Model $model) {
            if (blank($model->school_id)) {
                $model->school_id = TenantContext::id();
            }
        });
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Query across all tenants (super-admin reporting only).
     */
    public static function withoutTenant(): \Illuminate\Database\Eloquent\Builder
    {
        return static::withoutGlobalScope('school');
    }
}
