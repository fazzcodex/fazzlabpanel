<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Carbon\Carbon;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Models\Announcement;
use Pterodactyl\Http\Controllers\Controller;

class AnnouncementController extends Controller
{
    /**
     * AnnouncementController constructor.
     */
    public function __construct(private AlertsMessageBag $alert)
    {
    }

    /**
     * Displays every announcement along with the creation form.
     */
    public function index(): View
    {
        return $this->indexView(null);
    }

    /**
     * Displays the creation form.
     */
    public function create(): View
    {
        return $this->indexView(null);
    }

    /**
     * Displays the edit form for a single announcement.
     */
    public function edit(Announcement $announcement): View
    {
        return $this->indexView($announcement);
    }

    /**
     * Stores a new announcement.
     */
    public function store(Request $request): RedirectResponse
    {
        $announcement = new Announcement();
        $announcement->fill($this->validateRequest($request));
        $announcement->created_by = Auth::id();
        $announcement->save();

        $this->alert->success('Pengumuman berhasil dibuat.')->flash();

        return redirect()->route('admin.announcements');
    }

    /**
     * Updates an existing announcement.
     */
    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->fill($this->validateRequest($request))->save();

        $this->alert->success('Pengumuman berhasil diperbarui.')->flash();

        return redirect()->route('admin.announcements');
    }

    /**
     * Deletes an announcement.
     */
    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        $this->alert->success('Pengumuman berhasil dihapus.')->flash();

        return redirect()->route('admin.announcements');
    }

    /**
     * Renders the shared index/form view.
     */
    private function indexView(?Announcement $editing): View
    {
        $announcements = Announcement::query()
            ->with('creator')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.announcements.index', [
            'announcements' => $announcements,
            'editing' => $editing,
            'types' => Announcement::TYPES,
        ]);
    }

    /**
     * Validates and normalizes the submitted form values.
     */
    private function validateRequest(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'body' => 'required|string',
            'type' => 'required|string|in:info,warning,success,danger',
            'active' => 'sometimes|boolean',
            'starts_at' => 'nullable|date_format:Y-m-d\TH:i',
            'ends_at' => 'nullable|date_format:Y-m-d\TH:i',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'date_format' => ':attribute harus berupa tanggal dan waktu yang valid.',
            'in' => 'Jenis pengumuman tidak valid.',
            'max' => ':attribute terlalu panjang.',
        ], [
            'title' => 'Judul',
            'body' => 'Isi pengumuman',
            'type' => 'Jenis',
            'active' => 'Status aktif',
            'starts_at' => 'Waktu mulai',
            'ends_at' => 'Waktu selesai',
        ]);

        $start = empty($validated['starts_at']) ? null : Carbon::parse($validated['starts_at']);
        $end = empty($validated['ends_at']) ? null : Carbon::parse($validated['ends_at']);

        if ($start && $end && $end->lessThan($start)) {
            throw ValidationException::withMessages([
                'ends_at' => 'Waktu selesai harus setelah waktu mulai.',
            ]);
        }

        return [
            'title' => trim($validated['title']),
            'body' => trim($validated['body']),
            'type' => $validated['type'],
            'active' => (bool) ($validated['active'] ?? false),
            'starts_at' => $validated['starts_at'] ?: null,
            'ends_at' => $validated['ends_at'] ?: null,
        ];
    }
}
