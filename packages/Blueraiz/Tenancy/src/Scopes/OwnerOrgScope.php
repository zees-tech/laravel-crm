<?php

namespace Blueraiz\Tenancy\Scopes;

use Blueraiz\Tenancy\Services\OwnerOrgContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Keeps an org-owned model to the current organization: queries see only its rows, and new
 * records are saved for it. Without a current organization (the installer, a console command
 * that has not chosen one) nothing is filtered.
 */
class OwnerOrgScope implements Scope
{
    public const COLUMN = 'owner_org_id';

    public function apply(Builder $builder, Model $model): void
    {
        $ownerOrgId = app(OwnerOrgContext::class)->id();

        if ($ownerOrgId !== null) {
            $builder->where($model->qualifyColumn(self::COLUMN), $ownerOrgId);
        }
    }

    /**
     * Make the model org-owned. Its table needs an `owner_org_id` column.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function applyTo(string $modelClass): void
    {
        $modelClass::addGlobalScope(new self);

        $modelClass::creating(function (Model $model) {
            if ($model->getAttribute(self::COLUMN) === null) {
                $model->setAttribute(self::COLUMN, app(OwnerOrgContext::class)->id());
            }
        });
    }
}
