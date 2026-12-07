<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Audit record of a successful pool URL change. Model events guard instance updates and deletes.
 */
#[Fillable(['user_id', 'old_pool_url', 'new_pool_url', 'ip_address'])]
class PoolChange extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        $immutable = fn () => throw new LogicException('Pool change audit records are immutable.');

        static::updating($immutable);
        static::deleting($immutable);
    }

    /** @return BelongsTo<Miner, $this> */
    public function miner(): BelongsTo
    {
        return $this->belongsTo(Miner::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
