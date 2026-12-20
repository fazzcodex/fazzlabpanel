<?php

namespace Pterodactyl\Http\Controllers\Client;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Pterodactyl\Http\Controllers\Controller;

class TicketController extends Controller
{
    /**
     * Daftar tiket milik pengguna yang sedang masuk.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        abort_if($user === null, 401);

        $status = (string) $request->input('status', '');

        $query = Ticket::query()
            ->where('user_id', $user->id)
            ->withCount('messages')
            ->orderByDesc('id');

        if (in_array($status, Ticket::STATUSES, true)) {
            $query->where('status', $status);
        }

        return view('tickets.index', [
            'tickets' => $query->paginate(15)->withQueryString(),
            'statuses' => Ticket::STATUSES,
            'status' => $status,
        ]);
    }

    /**
     * Lihat percakapan tiket milik sendiri.
     */
    public function show(Ticket $ticket): View
    {
        $this->authorizeTicket($ticket);

        $ticket->load([
            'user',
            'messages' => function ($query) {
                $query->with('user')->orderBy('id');
            },
        ]);

        return view('tickets.view', ['ticket' => $ticket]);
    }

    /**
     * Buat tiket baru untuk pengguna yang sedang masuk.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_if($user === null, 401);

        $validated = $request->validate([
            'subject' => 'required|string|max:191',
            'category' => 'nullable|string|max:64',
            'priority' => 'required|string|in:' . implode(',', Ticket::PRIORITIES),
            'body' => 'required|string|max:5000',
        ], $this->validationMessages(), [
            'subject' => 'Subjek',
            'category' => 'Kategori',
            'priority' => 'Prioritas',
            'body' => 'Pesan',
        ]);

        $ticket = Ticket::query()->create([
            'user_id' => $user->id,
            'subject' => $validated['subject'],
            'category' => !empty($validated['category']) ? $validated['category'] : null,
            'priority' => $validated['priority'],
            'status' => Ticket::STATUS_OPEN,
        ]);

        $ticket->messages()->create([
            'user_id' => $user->id,
            'body' => $validated['body'],
        ]);

        return redirect()->route('tickets.view', $ticket)
            ->with('success', 'Tiket berhasil dibuat.');
    }

    /**
     * Balas tiket sendiri (tidak boleh bila sudah ditutup).
     */
    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorizeTicket($ticket);

        if ($ticket->status === Ticket::STATUS_CLOSED) {
            return redirect()->route('tickets.view', $ticket)
                ->with('error', 'Tiket sudah ditutup dan tidak bisa dibalas.');
        }

        $validated = $request->validate([
            'body' => 'required|string|max:5000',
        ], $this->validationMessages(), [
            'body' => 'Pesan',
        ]);

        $user = Auth::user();
        $ticket->messages()->create([
            'user_id' => $user->id,
            'body' => $validated['body'],
        ]);

        return redirect()->route('tickets.view', $ticket)
            ->with('success', 'Balasan terkirim.');
    }

    /**
     * Pengguna hanya boleh mengakses tiket miliknya sendiri.
     */
    private function authorizeTicket(Ticket $ticket): void
    {
        $user = Auth::user();
        abort_if($user === null, 401);
        abort_if((int) $ticket->user_id !== (int) $user->id, 403);
    }

    /**
     * Pesan validasi berbahasa Indonesia.
     */
    private function validationMessages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'max' => 'Kolom :attribute tidak boleh lebih dari :max karakter.',
            'in' => 'Nilai :attribute tidak valid.',
        ];
    }
}
