<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    private const EVENTS = ['login', 'logout', 'create', 'update', 'delete', 'review', 'attendance', 'evaluation', 'approval', 'security'];

    private function query(Request $request)
    {
        $event = in_array($request->query('event'), self::EVENTS, true) ? $request->query('event') : null;
        $q     = trim((string) $request->query('q'));

        return AuditLog::query()
            ->when($event, fn ($x) => $x->where('event', $event))
            ->when($request->query('from'), fn ($x, $d) => $x->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($x, $d) => $x->whereDate('created_at', '<=', $d))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->where('user_name', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")
                ->orWhere('action', 'like', "%{$q}%")))
            ->latest('created_at')->latest('id');
    }

    public function index(Request $request)
    {
        return view('admin.audit.index', [
            'logs'   => $this->query($request)->paginate(25)->withQueryString(),
            'events' => self::EVENTS,
            'filters' => $request->only(['q', 'event', 'from', 'to']),
            'total'  => AuditLog::count(),
        ]);
    }

    public function export(Request $request)
    {
        $query = $this->query($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['When', 'User', 'Role', 'Event', 'Description', 'Record', 'IP']);
            $query->limit(20000)->each(function (AuditLog $l) use ($out) {
                fputcsv($out, [
                    $l->created_at->format('Y-m-d H:i:s'), $l->user_name, $l->role, $l->event, $l->description,
                    $l->subject_type ? $l->subject_type . ' #' . $l->subject_id : '', $l->ip,
                ]);
            });
            fclose($out);
        }, 'audit-trail-' . today()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
