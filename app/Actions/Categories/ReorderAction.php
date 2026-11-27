<?php

namespace App\Actions\Categories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderAction
{
    /**
     * Rewrites `position` for the given ids. The query is tenant scoped, so an id
     * from another account (or another category) is simply not found and rejected.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $scope
     * @param  list<int>  $ids
     */
    public function handle(Builder $scope, array $ids): void
    {
        $found = (clone $scope)->whereKey($ids)->count();

        if ($found !== count($ids)) {
            throw ValidationException::withMessages(['ids' => 'A ordem enviada contém itens inválidos.']);
        }

        DB::transaction(function () use ($scope, $ids): void {
            foreach ($ids as $position => $id) {
                (clone $scope)->whereKey($id)->update(['position' => $position]);
            }
        });
    }
}
