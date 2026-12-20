<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Pterodactyl\Models\ActivityLog;
use Pterodactyl\Models\User;
use Pterodactyl\Http\Controllers\Controller;

class ActivityLogController extends Controller
{
    private const PER_PAGE = 25;
    private const CSV_LIMIT = 10000;

    /**
     * Displays the audit log with filters, pagination, and CSV export.
     */
    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate([
            'user' => 'nullable|string|max:191',
            'event' => 'nullable|string|max:191',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'export' => 'nullable|in:csv',
        ], [
            'date_format' => ':attribute harus berupa tanggal yang valid.',
            'in' => 'Format ekspor tidak valid.',
            'max' => ':attribute terlalu panjang.',
        ], [
            'user' => 'Pengguna',
            'event' => 'Peristiwa',
            'from' => 'Dari tanggal',
            'to' => 'Sampai tanggal',
            'export' => 'Ekspor',
        ]);

        if (!empty($filters['from']) && !empty($filters['to']) && $filters['to'] < $filters['from']) {
            throw ValidationException::withMessages([
                'to' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            ]);
        }

        $query = $this->baseQuery();
        $this->applyFilters($query, $filters);

        if (($filters['export'] ?? null) === 'csv') {
            return $this->streamCsv($query);
        }

        $logs = $query->paginate(self::PER_PAGE)->appends($request->except('page'));

        return view('admin.activity.index', [
            'logs' => $logs,
            'filters' => $filters,
            'csvLimit' => self::CSV_LIMIT,
        ]);
    }

    /**
     * Builds the base query for the activity log table.
     */
    private function baseQuery(): Builder
    {
        return ActivityLog::query()
            ->without('subjects')
            ->leftJoin('users', function (JoinClause $join): void {
                $join->on('users.id', '=', 'activity_logs.actor_id')
                    ->where('activity_logs.actor_type', '=', (new User())->getMorphClass());
            })
            ->select([
                'activity_logs.id',
                'activity_logs.event',
                'activity_logs.ip',
                'activity_logs.description',
                'activity_logs.timestamp',
                'activity_logs.actor_id',
                'users.username as actor_username',
            ])
            ->orderByDesc('activity_logs.timestamp');
    }

    /**
     * Applies the user, event, and date range filters.
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $user = trim((string) ($filters['user'] ?? ''));
        if ($user !== '') {
            if (ctype_digit($user)) {
                $query->where('activity_logs.actor_type', (new User())->getMorphClass())
                    ->where('activity_logs.actor_id', (int) $user);
            } else {
                $term = '%' . $user . '%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('users.username', 'like', $term)
                        ->orWhere('users.email', 'like', $term);
                });
            }
        }

        $event = trim((string) ($filters['event'] ?? ''));
        if ($event !== '') {
            $query->where('activity_logs.event', 'like', '%' . $event . '%');
        }

        if (!empty($filters['from'])) {
            $query->whereDate('activity_logs.timestamp', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $query->whereDate('activity_logs.timestamp', '<=', $filters['to']);
        }
    }

    /**
     * Streams a UTF-8 CSV file with the filtered activity log rows.
     */
    private function streamCsv(Builder $query): StreamedResponse
    {
        return response()->stream(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Waktu', 'Pengguna', 'Peristiwa', 'Alamat IP', 'Deskripsi']);

            foreach ($query->limit(self::CSV_LIMIT)->cursor() as $log) {
                fputcsv($handle, [
                    self::csvValue($log->timestamp?->format('Y-m-d H:i:s')),
                    self::csvValue($log->actor_username ?: 'Sistem'),
                    self::csvValue($log->event),
                    self::csvValue($log->ip),
                    self::csvValue($log->description),
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="aktivitas-' . date('Y-m-d') . '.csv"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Neutralizes spreadsheet formula injection in exported cells.
     */
    private static function csvValue(?string $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
