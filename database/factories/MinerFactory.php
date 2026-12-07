<?php

namespace Database\Factories;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Fictional test data only. @extends Factory<Miner> */
class MinerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Rig-'.fake()->unique()->numerify('###'),
            'ip_address' => fake()->unique()->localIpv4(),
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'worker'.fake()->numerify('##'),
        ];
    }
}
