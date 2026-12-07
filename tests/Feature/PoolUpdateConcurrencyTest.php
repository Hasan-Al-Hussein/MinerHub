<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\PoolChange;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use Tests\TestCase;

class PoolUpdateConcurrencyTest extends TestCase
{
    private const NEW_POOL = 'stratum+ssl://pool.example.com:4444';

    private string $databasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databasePath = tempnam(sys_get_temp_dir(), 'minerhub-test-');
        config(['database.connections.sqlite.database' => $this->databasePath]);
        config(['database.connections.sqlite.busy_timeout' => 0]);
        $this->artisan('migrate')->assertSuccessful();
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        unlink($this->databasePath);

        parent::tearDown();
    }

    public function test_transient_contention_retries_the_whole_change(): void
    {
        $miner = Miner::factory()->create();
        $attempts = 0;

        PoolChange::creating(function () use (&$attempts): void {
            if (++$attempts === 1) {
                throw new PDOException('database is locked');
            }
        });

        try {
            $this->actingAs($miner->user)
                ->patch("/miners/{$miner->id}/pool", ['pool_url' => self::NEW_POOL])
                ->assertRedirect("/miners/{$miner->id}");
        } finally {
            PoolChange::flushEventListeners();
            PoolChange::clearBootedModels();
        }

        $this->assertSame(2, $attempts);
        $this->assertSame(self::NEW_POOL, $miner->fresh()->pool_url);
        $log = PoolChange::sole();
        $this->assertSame($miner->pool_url, $log->old_pool_url);
        $this->assertSame(self::NEW_POOL, $log->new_pool_url);
    }

    public function test_persistent_sqlite_writer_lock_returns_conflict_without_a_change(): void
    {
        $miner = Miner::factory()->create();
        $locker = new PDO('sqlite:'.$this->databasePath);
        $locker->exec('BEGIN IMMEDIATE');

        try {
            $this->actingAs($miner->user)
                ->patchJson("/miners/{$miner->id}/pool", ['pool_url' => self::NEW_POOL])
                ->assertConflict()
                ->assertJsonPath('message', 'The miner is busy. Please try the pool update again.');
        } finally {
            $locker->exec('ROLLBACK');
        }

        $this->assertSame($miner->pool_url, $miner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_changes', 0);
    }
}
