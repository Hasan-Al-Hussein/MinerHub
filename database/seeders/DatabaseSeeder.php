<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Local demo data. All names, hosts and addresses are fictional (example.com / private ranges). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Demo data can only be seeded in the local environment.');

            return;
        }

        $user = User::factory()->create([
            'name' => 'Demo Operator',
            'email' => 'demo@example.com',
            'password' => 'password',
        ]);

        $user->miners()->createMany([
            ['name' => 'Rack A · Unit 01', 'ip_address' => '10.20.0.11', 'pool_url' => 'stratum+tcp://pool.example.com:3333', 'worker_name' => 'rackA.unit01'],
            ['name' => 'Rack A · Unit 02', 'ip_address' => '10.20.0.12', 'pool_url' => 'stratum+ssl://pool.example.com:4444', 'worker_name' => 'rackA.unit02'],
            ['name' => 'Rack B · Unit 01', 'ip_address' => '10.20.1.21', 'pool_url' => 'stratum+tcp://backup-pool.example.net:3333', 'worker_name' => 'rackB.unit01'],
        ]);
    }
}
