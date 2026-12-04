<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['subject_type', 'subject_id', 'event', 'actor_id', 'old_values', 'new_values'];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @param  list<int>  $before
     * @param  list<int>  $after
     */
    public static function recordRoleChange(User $user, array $before, array $after): void
    {
        sort($before);
        sort($after);
        if (! config('audit.enabled') || $before === $after) {
            return;
        }

        self::query()->create([
            'subject_type' => User::class,
            'subject_id' => (string) $user->getKey(),
            'event' => 'roles_updated',
            'actor_id' => Auth::id(),
            'old_values' => ['role_ids' => $before],
            'new_values' => ['role_ids' => $after],
        ]);
    }
}
