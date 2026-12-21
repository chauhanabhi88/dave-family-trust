<?php

namespace Modules\Website\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Scopes shared by the Website entities that carry `status` (1 enabled, 2 disabled) and `sort_order`.
 */
trait HasWebsiteScopes
{
    use HasFactory;

    /**
     * @return Factory<static>|null
     */
    protected static function newFactory(): ?Factory
    {
        // Modules\X\Models\Y => Modules\X\Database\Factories\YFactory, so other modules can use the trait.
        $factory = str_replace('\\Models\\', '\\Database\\Factories\\', static::class).'Factory';

        return class_exists($factory) ? $factory::new() : null;
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where($this->getTable().'.status', config('core.enabled'));
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy($this->getTable().'.sort_order')->orderBy($this->getTable().'.id');
    }
}
