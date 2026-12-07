<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('audit.index', [
            'changes' => $request->user()->poolChanges()
                ->with(['miner:id,name', 'user:id,name'])
                ->latest('pool_changes.id')
                ->simplePaginate(25),
        ]);
    }
}
