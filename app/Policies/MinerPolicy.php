<?php

namespace App\Policies;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MinerPolicy
{
    // Non-owners get 404 rather than 403, so miner IDs belonging to others cannot be enumerated.
    public function view(User $user, Miner $miner): Response
    {
        return $miner->user()->is($user) ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Miner $miner): Response
    {
        return $this->view($user, $miner);
    }
}
