<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:150'], 'tanggal' => ['nullable', 'date_format:Y-m-d'], 'aksi' => ['nullable', 'string', 'max:60']]);
        $query = DB::table('activity_logs');
        if ($request->filled('tanggal')) {
            $query->whereBetween('created_at', [$request->tanggal.' 00:00:00', $request->tanggal.' 23:59:59']);
        }
        if ($request->filled('aksi')) {
            $query->where('action', $request->aksi);
        }
        if ($request->filled('q')) {
            $pattern = '%'.$request->q.'%';
            $query->where(function ($search) use ($pattern): void {
                $search->where('actor', 'like', $pattern)->orWhere('subject', 'like', $pattern)->orWhere('details', 'like', $pattern);
            });
        }

        return view('activity-log', [
            'logs' => $query->latest('id')->cursorPaginate(30)->withQueryString(),
            'actions' => DB::table('activity_logs')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
