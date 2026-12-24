<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\StatusCheck;
use Pterodactyl\Models\StatusIncident;
use Pterodactyl\Models\StatusIncidentUpdate;
use Pterodactyl\Models\StatusSubscriber;
use Pterodactyl\Services\Store\TelegramNotificationService;

/**
 * Status page publik FazzLab: komponen, insiden, timeline, dan langganan.
 */
class StatusService
{
    public function __construct(private TelegramNotificationService $telegram)
    {
    }

    public function checks()
    {
        return StatusCheck::query()->orderBy('category')->orderBy('name')->get();
    }

    public function incidents(int $limit = 10)
    {
        return StatusIncident::query()
            ->with('check')
            ->orderByDesc('resolved_at')
            ->orderByDesc('started_at')
            ->limit($limit)
            ->get();
    }

    public function updates(StatusIncident $incident)
    {
        return $incident->updates()->with('creator')->get();
    }

    public function overall(): string
    {
        $statuses = $this->checks()->pluck('status')->all();
        $active = StatusIncident::query()->whereNull('resolved_at')->pluck('severity')->all();

        if (in_array('critical', $active, true) || in_array('down', $statuses, true)) {
            return 'outage';
        }

        if (in_array('major', $active, true) || in_array('degraded', $statuses, true)) {
            return 'degraded';
        }

        return 'operational';
    }

    /**
     * Refresh status setiap komponen. Tidak menyimpan secret atau URL sensitif.
     */
    public function refresh(): array
    {
        $counts = ['operational' => 0, 'degraded' => 0, 'down' => 0];

        foreach ($this->checks() as $check) {
            $start = microtime(true);
            [$status, $ms] = $this->probe($check);
            $check->forceFill([
                'status' => $status,
                'response_ms' => $ms ?? (int) round((microtime(true) - $start) * 1000),
                'last_checked_at' => now(),
            ])->save();
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        $this->recordHistory();

        return $counts;
    }

    /**
     * Rekam snapshot status hari ini ke riwayat untuk grafik uptime.
     */
    public function recordHistory(): void
    {
        try {
            $today = now()->toDateString();

            foreach ($this->checks() as $check) {
                $row = DB::table('status_check_history')
                    ->where('check_id', $check->id)
                    ->where('day', $today)
                    ->first();

                $sampled = $row?->sampled ?? 0;
                $degraded = $row?->degraded_samples ?? 0;
                $down = $row?->down_samples ?? 0;

                if ($check->status === 'degraded') {
                    $degraded++;
                } elseif ($check->status === 'down') {
                    $down++;
                }

                if ($row !== null) {
                    DB::table('status_check_history')
                        ->where('id', $row->id)
                        ->update([
                            'sampled' => $sampled + 1,
                            'degraded_samples' => $degraded,
                            'down_samples' => $down,
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('status_check_history')->insert([
                        'check_id' => $check->id,
                        'status' => $check->status,
                        'day' => $today,
                        'sampled' => 1,
                        'degraded_samples' => $check->status === 'degraded' ? 1 : 0,
                        'down_samples' => $check->status === 'down' ? 1 : 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (Throwable) {
            // Riwayat tidak boleh menggagalkan refresh status.
        }
    }

    /**
     * Rekap uptime 30 hari terakhir untuk grafik status page.
     *
     * Setiap hari dihitung dari riwayat snapshot: down_samples > 0 berarti
     * hari itu bermasalah. Hari tanpa data dianggap operasional (default).
     *
     * @return array<int, array{day: string, label: string, status: string}>
     */
    public function uptimeHistory(int $days = 30): array
    {
        $history = [];

        try {
            $rows = DB::table('status_check_history')
                ->where('day', '>=', now()->subDays($days)->toDateString())
                ->get(['day', 'sampled', 'degraded_samples', 'down_samples']);

            foreach ($rows as $row) {
                $day = (string) $row->day;
                $sampled = (int) $row->sampled;
                $degraded = (int) $row->degraded_samples;
                $down = (int) $row->down_samples;

                if ($down > 0) {
                    $status = 'down';
                } elseif ($degraded > 0 && $sampled > 0 && $degraded >= max(1, (int) floor($sampled / 2))) {
                    $status = 'degraded';
                } else {
                    $status = 'operational';
                }

                // Kalau ada lebih dari satu entri per hari, ambil yang terburuk.
                if (!isset($history[$day]) || $this->severityRank($status) > $this->severityRank($history[$day]['status'])) {
                    $history[$day] = [
                        'day' => $day,
                        'label' => substr($day, 8, 2),
                        'status' => $status,
                    ];
                }
            }
        } catch (Throwable) {
            $history = [];
        }

        // Lengkapi 30 hari terakhir (termasuk hari tanpa data = operasional).
        $result = [];
        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $day = now()->subDays($offset)->toDateString();
            $result[] = $history[$day] ?? [
                'day' => $day,
                'label' => substr($day, 8, 2),
                'status' => 'operational',
            ];
        }

        return $result;
    }

    private function severityRank(string $status): int
    {
        return match ($status) {
            'down' => 3,
            'degraded' => 2,
            default => 1,
        };
    }

    private function probe(StatusCheck $check): array
    {
        try {
            switch ($check->category) {
                case 'aplikasi':
                    $started = microtime(true);
                    $url = rtrim((string) config('app.url'), '/') . '/';
                    $response = Http::timeout(10)->get($url);

                    return [
                        $response->successful() ? 'operational' : 'degraded',
                        (int) round((microtime(true) - $started) * 1000),
                    ];

                case 'infrastruktur':
                    DB::select('select 1');

                    return ['operational', null];

                case 'pembayaran':
                    $gateways = (array) config('services.fazz_gateways', []);
                    $configured = !empty($gateways['midtrans_server_key'])
                        || !empty($gateways['xendit_secret_key'])
                        || !empty($gateways['stripe_secret_key'])
                        || !empty(config('services.fazz_payment.api_key'));

                    return [$configured || str_contains((string) $check->target, 'manual') ? 'operational' : 'degraded', null];

                case 'server':
                    return [Node::query()->where('maintenance_mode', 0)->exists() ? 'operational' : 'degraded', null];

                case 'domain':
                    $domain = (string) config('subdomains.domain');
                    $domain = $domain !== '' ? $domain : 'fazzlab.cloud';

                    return [checkdnsrr($domain, 'A') || checkdnsrr($domain, 'CNAME') ? 'operational' : 'degraded', null];

                default:
                    return ['operational', null];
            }
        } catch (Throwable $exception) {
            report($exception);

            return ['down', null];
        }
    }

    public function subscribe(string $email, ?string $telegramChatId = null): StatusSubscriber
    {
        return StatusSubscriber::query()->updateOrCreate(
            ['email' => $email],
            ['telegram_chat_id' => $telegramChatId, 'active' => 1]
        );
    }

    /**
     * Tambah entri timeline dan gerakkan status insiden. Notifikasi dikirim
     * sekali per entri timeline.
     *
     * @param array<string, mixed> $data
     */
    public function addUpdate(StatusIncident $incident, array $data, ?int $userId = null): StatusIncidentUpdate
    {
        $status = in_array($data['status'] ?? $incident->status, StatusIncident::STATUSES, true)
            ? (string) $data['status']
            : (string) $incident->status;

        $update = StatusIncidentUpdate::query()->create([
            'incident_id' => $incident->id,
            'status' => $status,
            'body' => isset($data['body']) ? mb_substr(trim((string) $data['body']), 0, 1000) : null,
            'created_by' => $userId,
            'notified' => 0,
        ]);

        $incident->forceFill([
            'status' => $status,
            'resolved_at' => $status === 'resolved' ? ($incident->resolved_at ?? now()) : null,
            'auto_resolved' => $status === 'resolved' && !empty($data['auto']) ? 1 : 0,
        ])->save();

        if ($status === 'resolved') {
            Cache::forget('fazz:status:stable:' . $incident->id);
        }

        $this->notify($incident, $update);

        return $update;
    }

    /**
     * Auto-resolve untuk insiden yang ditautkan ke komponen. Komponen harus
     * normal dua kali berturut-turut sebelum insiden ditutup.
     */
    public function autoResolve(): int
    {
        $resolved = 0;

        StatusIncident::query()
            ->whereNull('resolved_at')
            ->whereNotNull('check_id')
            ->with('check')
            ->chunkById(50, function ($incidents) use (&$resolved) {
                foreach ($incidents as $incident) {
                    $check = $incident->check;
                    if (!$check || $check->status !== 'operational') {
                        Cache::forget('fazz:status:stable:' . $incident->id);

                        continue;
                    }

                    $stable = (int) Cache::get('fazz:status:stable:' . $incident->id, 0) + 1;
                    Cache::put('fazz:status:stable:' . $incident->id, $stable, now()->addHour());

                    if ($stable >= 2) {
                        $this->addUpdate($incident, [
                            'status' => 'resolved',
                            'body' => 'Komponen ' . $check->name . ' kembali normal. Insiden ditutup otomatis.',
                            'auto' => true,
                        ]);
                        $resolved++;
                    }
                }
            });

        return $resolved;
    }

    private function notify(StatusIncident $incident, StatusIncidentUpdate $update): void
    {
        if ($update->notified) {
            return;
        }

        $message = sprintf(
            '[%s] %s — %s. %s',
            strtoupper($update->status),
            strtoupper($incident->severity),
            $incident->title,
            $update->body ?: ($incident->description ?: 'Lihat status page untuk detail.')
        );

        StatusSubscriber::query()->where('active', 1)->chunkById(50, function ($subscribers) use ($message, $update) {
            foreach ($subscribers as $subscriber) {
                $chatId = trim((string) ($subscriber->telegram_chat_id ?? ''));
                if ($chatId !== '') {
                    $this->telegram->sendToChat($chatId, 'status.incident', $message);
                }

                $email = trim((string) ($subscriber->email ?? ''));
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                    try {
                        Mail::raw($message, function ($mail) use ($email, $incident) {
                            $mail->to($email)->subject('FazzLab Status: ' . $incident->title);
                        });
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            }
        });

        $update->forceFill(['notified' => 1])->save();
    }
}
