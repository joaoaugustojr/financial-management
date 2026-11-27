<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Archived rows leave pickers and lists but stay referenced by history.
 *
 * @property Carbon|null $archived_at
 */
trait Archivable
{
    public function initializeArchivable(): void
    {
        $this->mergeCasts(['archived_at' => 'datetime']);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeWithoutArchived(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('archived_at'));
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function setArchived(bool $archived): void
    {
        $this->forceFill(['archived_at' => $archived ? now() : null])->save();
    }
}
