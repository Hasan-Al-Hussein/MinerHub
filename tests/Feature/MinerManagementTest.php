<?php

namespace Tests\Feature;

use App\Models\Miner;
use App\Models\PoolChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class MinerManagementTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_POOL = 'stratum+ssl://eu.pool.example.com:4444';

    public function test_guests_cannot_access_miners(): void
    {
        $miner = Miner::factory()->create();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->patch("/miners/{$miner->id}/pool", ['pool_url' => self::NEW_POOL])->assertRedirect('/login');
        $this->assertSame('stratum+tcp://pool.example.com:3333', $miner->fresh()->pool_url);
    }

    public function test_user_can_register_a_miner_and_cannot_set_its_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post('/miners', [
            'name' => 'Rack A · Unit 01',
            'ip_address' => '10.20.0.11',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'rackA.unit01',
            'user_id' => $other->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $miner = Miner::sole();
        $this->assertTrue($miner->user->is($user));
        $this->assertSame('10.20.0.11', $miner->ip_address);
        $this->assertSame('rackA.unit01', $miner->worker_name);

        $this->get('/dashboard')->assertOk()->assertSee('Rack A · Unit 01');
    }

    public function test_miner_registration_rejects_invalid_ip_address(): void
    {
        $this->actingAs(User::factory()->create())->post('/miners', [
            'name' => 'Rig', 'ip_address' => '999.1.1.1',
            'pool_url' => 'stratum+tcp://pool.example.com:3333', 'worker_name' => 'w1',
        ])->assertSessionHasErrors('ip_address');

        $this->assertDatabaseCount('miners', 0);
    }

    public static function invalidPoolUrls(): array
    {
        return [
            'http scheme' => ['http://pool.example.com:3333'],
            'https scheme' => ['https://pool.example.com:3333'],
            'missing port' => ['stratum+tcp://pool.example.com'],
            'embedded credentials' => ['stratum+tcp://user:pass@pool.example.com:3333'],
            'javascript' => ['javascript:alert(1)'],
            'whitespace in host' => ['stratum+tcp://pool example.com:3333'],
            'path and query' => ['stratum+tcp://pool.example.com:3333/x?y=1'],
            'uppercase scheme' => ['STRATUM+TCP://pool.example.com:3333'],
            'not a url' => ['pool.example.com:3333'],
            'bracketed DNS name' => ['stratum+tcp://[pool.example.com]:3333'],
            'bracketed IPv4 address' => ['stratum+tcp://[192.0.2.7]:3333'],
            'malformed numeric host' => ['stratum+tcp://1.2.3.999:3333'],
            'trailing slash' => ['stratum+tcp://pool.example.com:3333/'],
            'nondecimal port' => ['stratum+tcp://pool.example.com:3333abc'],
            'zero port' => ['stratum+tcp://pool.example.com:0'],
            'port above maximum' => ['stratum+tcp://pool.example.com:65536'],
        ];
    }

    #[DataProvider('invalidPoolUrls')]
    public function test_invalid_pool_urls_are_rejected_and_not_audited(string $url): void
    {
        $miner = Miner::factory()->create();

        $this->actingAs($miner->user)
            ->patch("/miners/{$miner->id}/pool", ['pool_url' => $url])
            ->assertSessionHasErrors('pool_url');

        $this->assertSame('stratum+tcp://pool.example.com:3333', $miner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_changes', 0);
    }

    public function test_owner_can_change_pool_and_change_is_audited_correctly(): void
    {
        $miner = Miner::factory()->create();
        $this->travelTo(now()->startOfSecond());

        $this->actingAs($miner->user)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->patch("/miners/{$miner->id}/pool", ['pool_url' => self::NEW_POOL])
            ->assertRedirect("/miners/{$miner->id}")
            ->assertSessionHasNoErrors();

        $this->assertSame(self::NEW_POOL, $miner->fresh()->pool_url);

        $log = PoolChange::sole();
        $this->assertSame($miner->id, $log->miner_id);
        $this->assertSame($miner->user_id, $log->user_id);
        $this->assertSame('stratum+tcp://pool.example.com:3333', $log->old_pool_url);
        $this->assertSame(self::NEW_POOL, $log->new_pool_url);
        $this->assertSame('203.0.113.7', $log->ip_address);
        $this->assertTrue($log->created_at->equalTo(now()));
    }

    public function test_pool_updates_accept_ipv4_and_bracketed_ipv6(): void
    {
        $miner = Miner::factory()->create();
        $this->actingAs($miner->user);

        foreach (['stratum+tcp://192.0.2.7:1', 'stratum+ssl://[2001:db8::1]:65535'] as $url) {
            $this->patch("/miners/{$miner->id}/pool", ['pool_url' => $url])
                ->assertRedirect("/miners/{$miner->id}")
                ->assertSessionHasNoErrors();
            $this->assertSame($url, $miner->fresh()->pool_url);
        }

        $this->assertDatabaseCount('pool_changes', 2);
    }

    public function test_submitting_the_same_pool_url_records_nothing(): void
    {
        $miner = Miner::factory()->create();

        $this->actingAs($miner->user)
            ->patch("/miners/{$miner->id}/pool", ['pool_url' => $miner->pool_url])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pool_changes', 0);
    }

    public function test_pool_update_cannot_modify_worker_or_owner(): void
    {
        $miner = Miner::factory()->create(['worker_name' => 'original']);
        $attacker = User::factory()->create();

        $this->actingAs($miner->user)->patch("/miners/{$miner->id}/pool", [
            'pool_url' => self::NEW_POOL,
            'worker_name' => 'hijacked',
            'user_id' => $attacker->id,
        ])->assertSessionHasNoErrors();

        $miner->refresh();
        $this->assertSame('original', $miner->worker_name);
        $this->assertSame($miner->user_id, $miner->user->id);
        $this->assertFalse($miner->user->is($attacker));
    }

    public function test_user_cannot_view_or_change_another_users_miner(): void
    {
        $victimMiner = Miner::factory()->create();
        $attacker = User::factory()->create();
        Miner::factory()->for($attacker)->create();

        $this->actingAs($attacker)->get("/miners/{$victimMiner->id}")->assertNotFound();

        $this->actingAs($attacker)
            ->patch("/miners/{$victimMiner->id}/pool", ['pool_url' => self::NEW_POOL])
            ->assertNotFound();

        $this->assertSame('stratum+tcp://pool.example.com:3333', $victimMiner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_changes', 0);
        $this->actingAs($attacker)->get('/dashboard')->assertDontSee($victimMiner->name);
    }

    public function test_audit_log_only_lists_changes_on_own_miners(): void
    {
        $mine = Miner::factory()->create();
        $theirs = Miner::factory()->create();
        $theirs->poolChanges()->create([
            'user_id' => $theirs->user_id, 'old_pool_url' => 'stratum+tcp://a.example.com:1',
            'new_pool_url' => 'stratum+tcp://secret-pool.example.org:9999', 'ip_address' => '198.51.100.1',
        ]);

        $this->actingAs($mine->user)->get('/audit-log')->assertOk()->assertDontSee('secret-pool.example.org');
    }

    public function test_pool_update_and_audit_record_are_atomic(): void
    {
        $miner = Miner::factory()->create();
        PoolChange::creating(fn () => throw new RuntimeException('Simulated audit storage failure'));

        $this->actingAs($miner->user)
            ->patch("/miners/{$miner->id}/pool", ['pool_url' => self::NEW_POOL])
            ->assertServerError();

        $this->assertSame('stratum+tcp://pool.example.com:3333', $miner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_changes', 0);
    }

    public function test_audit_model_instance_cannot_be_updated(): void
    {
        $miner = Miner::factory()->create();
        $log = $miner->poolChanges()->create([
            'user_id' => $miner->user_id, 'old_pool_url' => 'stratum+tcp://a.example.com:1',
            'new_pool_url' => 'stratum+tcp://b.example.com:2', 'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(\LogicException::class);
        $log->update(['new_pool_url' => 'stratum+tcp://tampered.example.com:3']);
    }

    public function test_pool_change_endpoint_is_rate_limited(): void
    {
        $miner = Miner::factory()->create();
        $this->actingAs($miner->user);

        foreach (range(1, 5) as $i) {
            $this->patch("/miners/{$miner->id}/pool", ['pool_url' => "stratum+tcp://pool{$i}.example.com:3333"])
                ->assertRedirect();
        }

        $this->patch("/miners/{$miner->id}/pool", ['pool_url' => 'stratum+tcp://pool6.example.com:3333'])
            ->assertTooManyRequests();

        $this->assertSame('stratum+tcp://pool5.example.com:3333', $miner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_changes', 5);
    }
}
