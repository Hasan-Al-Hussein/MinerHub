<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMinerRequest;
use App\Http\Requests\UpdatePoolRequest;
use App\Models\Miner;
use Illuminate\Contracts\Database\ConcurrencyErrorDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use PDOException;

class MinerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'miners' => $user->miners()->orderBy('name')->get(),
            'changesLast30Days' => $user->poolChanges()->where('pool_changes.created_at', '>=', now()->subDays(30))->count(),
        ]);
    }

    public function store(StoreMinerRequest $request): RedirectResponse
    {
        $miner = $request->user()->miners()->create($request->validated());

        return to_route('miners.show', $miner)->with('status', "Miner \"{$miner->name}\" registered.");
    }

    public function show(Miner $miner): View
    {
        Gate::authorize('view', $miner);

        return view('miners.show', [
            'miner' => $miner,
            'history' => $miner->poolChanges()->with('user:id,name')->latest('id')->limit(50)->get(),
        ]);
    }

    public function updatePool(UpdatePoolRequest $request, Miner $miner): RedirectResponse
    {
        $newUrl = $request->validated('pool_url');

        $connection = DB::connection();

        try {
            $changed = $connection->transaction(function () use ($request, $miner, $newUrl) {
                // Read the current value again on every transaction attempt.
                $locked = Miner::whereKey($miner->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->pool_url === $newUrl) {
                    return false;
                }

                $oldUrl = $locked->pool_url;
                $locked->update(['pool_url' => $newUrl]);

                $locked->poolChanges()->create([
                    'user_id' => $request->user()->id,
                    'old_pool_url' => $oldUrl,
                    'new_pool_url' => $newUrl,
                    'ip_address' => $request->ip(),
                ]);

                return true;
            }, 3);
        } catch (PDOException $exception) {
            if (! app(ConcurrencyErrorDetector::class)->causedByConcurrencyError($exception)) {
                throw $exception;
            }

            // SQLite can leave the PDO transaction open after a failed COMMIT.
            if ($connection->getDriverName() === 'sqlite' && $connection->transactionLevel() === 0
                && $connection->getPdo()->inTransaction()) {
                $connection->getPdo()->rollBack();
            }

            abort(409, 'The miner is busy. Please try the pool update again.');
        }

        return to_route('miners.show', $miner)->with(
            'status',
            $changed ? 'Pool URL updated and recorded in the audit log.' : 'Pool URL is unchanged; nothing was recorded.'
        );
    }
}
