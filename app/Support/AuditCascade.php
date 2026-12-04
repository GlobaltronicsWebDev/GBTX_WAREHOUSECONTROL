<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class AuditCascade
{
    /** @var array<string, array<int, array<string, mixed>>> */
    private array $foreignKeys = [];

    public function beforeDelete(Model $parent): void
    {
        $parent->newQueryWithoutScopes()->whereKey($parent->getKey())->lockForUpdate()->firstOrFail();
        $schema = $parent->getConnection()->getSchemaBuilder();

        foreach (config('audit.models') as $modelClass) {
            $childModel = new $modelClass;
            $table = $childModel->getTable();
            $cacheKey = $parent->getConnection()->getName().':'.$table;
            if (! array_key_exists($cacheKey, $this->foreignKeys)) {
                $this->foreignKeys[$cacheKey] = $schema->hasTable($table) ? $schema->getForeignKeys($table) : [];
            }

            foreach ($this->foreignKeys[$cacheKey] as $key) {
                if ($key['foreign_table'] !== $parent->getTable() || ! in_array($key['on_delete'], ['set null', 'cascade'], true)) {
                    continue;
                }

                $query = $childModel instanceof InventoryItem ? $childModel->newQueryWithoutScopes() : $childModel->newQuery();
                foreach ($key['columns'] as $index => $column) {
                    $query->where($column, $parent->getAttribute($key['foreign_columns'][$index]));
                }

                foreach ($query->lockForUpdate()->lazyById(200) as $child) {
                    if ($key['on_delete'] === 'cascade') {
                        $deleted = $child instanceof InventoryItem ? $child->forceDelete() : $child->delete();
                        if (! $deleted) {
                            throw new RuntimeException('An audited related record could not be deleted.');
                        }
                    } else {
                        $child->timestamps = false;
                        $child->forceFill(array_fill_keys($key['columns'], null))->saveOrFail();
                    }
                }
            }
        }

        if ($parent instanceof User) {
            $before = $parent->roles()->pluck('roles.id')->all();
            $parent->roles()->detach();
            AuditLog::recordRoleChange($parent, $before, []);
        } elseif ($parent instanceof Role) {
            foreach ($parent->users()->lazyById(200, 'users.id', 'id') as $user) {
                $before = $user->roles()->pluck('roles.id')->all();
                $user->roles()->detach($parent->id);
                AuditLog::recordRoleChange($user, $before, $user->roles()->pluck('roles.id')->all());
            }
        }
    }
}
