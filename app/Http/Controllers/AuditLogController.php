<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $logName = trim((string) $request->query('log_name', ''));
        $event = trim((string) $request->query('event', ''));
        $causerId = $request->filled('causer_id') ? (int) $request->query('causer_id') : null;
        $tanggalDari = $request->query('tanggal_dari');
        $tanggalSampai = $request->query('tanggal_sampai');

        $activities = Activity::with(['causer', 'subject'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('properties', 'like', "%{$search}%")
                        ->orWhereHasMorph('causer', [User::class], fn ($u) => $u
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($logName !== '', fn ($q) => $q->where('log_name', $logName))
            ->when($event !== '', fn ($q) => $q->where('event', $event))
            ->when($causerId, fn ($q) => $q->where('causer_type', User::class)->where('causer_id', $causerId))
            ->when($tanggalDari, fn ($q) => $q->whereDate('created_at', '>=', $tanggalDari))
            ->when($tanggalSampai, fn ($q) => $q->whereDate('created_at', '<=', $tanggalSampai))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $logNames = Activity::query()
            ->whereNotNull('log_name')
            ->select('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name');

        $events = Activity::query()
            ->whereNotNull('event')
            ->select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        $summary = [
            'total' => Activity::count(),
            'hari_ini' => Activity::whereDate('created_at', now()->toDateString())->count(),
            'pembayaran' => Activity::where('log_name', 'pembayaran')->count(),
            'keamanan' => Activity::whereIn('log_name', ['auth', 'pengaturan_wa'])->count(),
        ];

        return view('admin.audit-log.index', compact(
            'activities',
            'logNames',
            'events',
            'users',
            'summary',
            'search',
            'logName',
            'event',
            'causerId',
            'tanggalDari',
            'tanggalSampai',
        ));
    }
}
