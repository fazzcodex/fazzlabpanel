<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Pterodactyl\Models\BackupSchedule;
use Pterodactyl\Models\EggAutohealRule;
use Pterodactyl\Models\ServerAutoheal;
use Pterodactyl\Models\ServerBlueprint;
use Pterodactyl\Models\ServerClone;
use Pterodactyl\Models\ServerSecret;
use Pterodactyl\Models\StatusCheck;
use Pterodactyl\Models\StatusIncident;
use Pterodactyl\Models\StatusSubscriber;
use Pterodactyl\Models\UserActivity;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Jobs\ProcessPanelBackupJob;
use Pterodactyl\Jobs\RefreshStatusChecksJob;
use Pterodactyl\Services\Fazz\PanelBackupService;
use Pterodactyl\Services\Fazz\ServerBlueprintService;
use Pterodactyl\Services\Fazz\StatusService;

/**
 * Admin Fitur Pro: status page, blueprint resmi, dan timeline.
 */
class FazzProController extends Controller
{
    public function __construct(
        private StatusService $status,
        private ServerBlueprintService $blueprints
    ) {
    }

    public function status(): View
    {
        $incidents = $this->status->incidents(20);

        return view('admin.fazz.status', [
            'checks' => $this->status->checks(),
            'incidents' => $incidents,
            'timelines' => $incidents->mapWithKeys(
                fn (StatusIncident $incident) => [$incident->id => $this->status->updates($incident)]
            ),
            'subscribers' => StatusSubscriber::query()->latest()->limit(20)->get(),
            'overall' => $this->status->overall(),
            'counts' => [
                'blueprints' => ServerBlueprint::query()->count(),
                'secrets' => ServerSecret::query()->where('is_active', 1)->count(),
                'autoheals' => ServerAutoheal::query()->where('enabled', 1)->count(),
                'backups' => BackupSchedule::query()->where('enabled', 1)->count(),
                'staging' => ServerClone::query()->where('status', 'active')->count(),
            ],
        ]);
    }

    /**
     * Halaman Backup Panel: arsip terenkripsi dan panduan restore di VPS baru.
     */
    public function panelBackup(): View
    {
        /** @var PanelBackupService $service */
        $service = app(PanelBackupService::class);

        return view('admin.fazz.panel-backup', [
            'backups' => $service->backups(),
            'passphraseSet' => trim((string) env('FAZZ_PANEL_BACKUP_PASSPHRASE', '')) !== '',
            'autoEnabled' => filter_var(env('FAZZ_PANEL_BACKUP_AUTO', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function createPanelBackup(): RedirectResponse
    {
        dispatch(new ProcessPanelBackupJob())->onQueue('standard');

        return redirect()->route('admin.fazz.panel-backup')
            ->with('success', 'Backup panel selesai dijadwalkan.');
    }

    public function downloadPanelBackup(string $file): BinaryFileResponse
    {
        /** @var PanelBackupService $service */
        $service = app(PanelBackupService::class);
        $path = storage_path('app/panel-backups/' . basename($file));

        abort_unless(is_file($path), 404, 'Arsip tidak ditemukan.');
        abort_unless(in_array(basename($file), array_column($service->backups(), 'name'), true), 404, 'Arsip tidak ditemukan.');

        return response()->download($path, basename($file));
    }

    public function deletePanelBackup(string $file): RedirectResponse
    {
        /** @var PanelBackupService $service */
        $service = app(PanelBackupService::class);

        if (!$service->deleteBackup($file)) {
            return redirect()->route('admin.fazz.panel-backup')
                ->with('error', 'Arsip tidak ditemukan.');
        }

        return redirect()->route('admin.fazz.panel-backup')
            ->with('success', 'Arsip backup dihapus.');
    }

    public function refreshStatus(): RedirectResponse
    {
        dispatch(new RefreshStatusChecksJob())->onQueue('standard');

        return redirect()->route('admin.fazz.status')->with('success', 'Pemeriksaan status dijadwalkan.');
    }

    public function updateCheck(Request $request, StatusCheck $check): RedirectResponse
    {
        $data = $request->validate(['status' => 'required|in:operational,degraded,down']);
        $check->forceFill(['status' => $data['status'], 'last_checked_at' => now()])->save();

        return redirect()->route('admin.fazz.status')->with('success', 'Status komponen diperbarui.');
    }

    public function storeIncident(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:191',
            'status' => 'required|in:investigating,identified,monitoring,resolved',
            'severity' => 'required|in:minor,major,critical',
            'description' => 'nullable|string|max:1000',
            'affected' => 'nullable|string|max:255',
            'check_id' => 'nullable|integer|exists:status_checks,id',
        ]);

        $incident = StatusIncident::query()->create([
            'title' => $data['title'],
            'status' => $data['status'],
            'severity' => $data['severity'],
            'description' => $data['description'] ?? null,
            'affected' => $data['affected'] ?? null,
            'check_id' => $data['check_id'] ?? null,
            'started_at' => now(),
            'resolved_at' => $data['status'] === 'resolved' ? now() : null,
            'created_by' => $request->user()->id,
        ]);

        $this->status->addUpdate($incident, [
            'status' => $data['status'],
            'body' => $data['description'] ?? 'Insiden dibuat.',
        ], (int) $request->user()->id);

        return redirect()->route('admin.fazz.status')->with('success', 'Insiden dibuat dan notifikasi dikirim.');
    }

    public function updateIncident(Request $request, StatusIncident $incident): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:investigating,identified,monitoring,resolved',
        ]);

        $this->status->addUpdate($incident, [
            'status' => $data['status'],
            'body' => 'Status insiden diubah menjadi ' . $data['status'] . '.',
        ], (int) $request->user()->id);

        return redirect()->route('admin.fazz.status')->with('success', 'Status insiden diperbarui.');
    }

    public function storeIncidentUpdate(Request $request, StatusIncident $incident): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:investigating,identified,monitoring,resolved',
            'body' => 'required|string|max:1000',
        ]);

        $this->status->addUpdate($incident, $data, (int) $request->user()->id);

        return redirect()->route('admin.fazz.status')->with('success', 'Update timeline ditambahkan dan subscriber diberitahu.');
    }

    /**
     * Matriks aturan autoheal bawaan per egg.
     */
    public function autohealRules(): View
    {
        return view('admin.fazz.autoheal-rules', [
            'rules' => EggAutohealRule::query()->with('egg')->orderBy('name')->limit(200)->get(),
        ]);
    }

    public function updateAutohealRule(Request $request, EggAutohealRule $rule): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => 'sometimes|boolean',
            'failure_threshold' => 'integer|min:1|max:20',
            'cooldown_minutes' => 'integer|min:1|max:120',
            'restart_limit' => 'integer|min:1|max:50',
            'notify_telegram' => 'sometimes|boolean',
            'auto_snapshot' => 'sometimes|boolean',
        ]);

        $rule->forceFill([
            'enabled' => $request->boolean('enabled'),
            'notify_telegram' => $request->boolean('notify_telegram'),
            'auto_snapshot' => $request->boolean('auto_snapshot'),
            'failure_threshold' => (int) ($data['failure_threshold'] ?? $rule->failure_threshold),
            'cooldown_minutes' => (int) ($data['cooldown_minutes'] ?? $rule->cooldown_minutes),
            'restart_limit' => (int) ($data['restart_limit'] ?? $rule->restart_limit),
        ])->save();

        return redirect()->route('admin.fazz.autoheal-rules')->with('success', 'Aturan autoheal egg diperbarui.');
    }

    public function blueprints(): View
    {
        return view('admin.fazz.blueprints', [
            'blueprints' => ServerBlueprint::query()->with('egg')->orderByDesc('is_official')->orderBy('sort_order')->limit(100)->get(),
        ]);
    }

    public function syncBlueprints(): RedirectResponse
    {
        $created = $this->blueprints->seedOfficial();

        return redirect()->route('admin.fazz.blueprints')
            ->with('success', sprintf('%d blueprint resmi tersedia.', $created));
    }

    public function activity(): View
    {
        return view('admin.fazz.activity', [
            'activities' => UserActivity::query()->with('user')->latest()->limit(150)->get(),
        ]);
    }
}
