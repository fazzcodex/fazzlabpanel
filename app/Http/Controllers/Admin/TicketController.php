<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;

class TicketController extends Controller
{
    /**
     * TicketController constructor.
     */
    public function __construct(private AlertsMessageBag $alert)
    {
    }

    /**
     * Semua tiket dengan filter status dan prioritas.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', '');
        $priority = (string) $request->input('priority', '');
        $search = trim((string) $request->input('q', ''));

        $query = Ticket::query()
            ->with('user')
            ->withCount('messages')
            ->orderByDesc('tickets.id');

        if (in_array($status, Ticket::STATUSES, true)) {
            $query->where('tickets.status', $status);
        }

        if (in_array($priority, Ticket::PRIORITIES, true)) {
            $query->where('tickets.priority', $priority);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('tickets.subject', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        return view('admin.tickets.index', [
            'tickets' => $query->paginate(25)->withQueryString(),
            'statuses' => Ticket::STATUSES,
            'priorities' => Ticket::PRIORITIES,
            'filters' => [
                'status' => $status,
                'priority' => $priority,
                'q' => $search,
            ],
        ]);
    }

    /**
     * Thread tiket lengkap untuk admin.
     */
    public function view(Ticket $ticket): View
    {
        $ticket->load([
            'user',
            'messages' => function ($query) {
                $query->with('user')->orderBy('id');
            },
        ]);

        return view('admin.tickets.view', ['ticket' => $ticket]);
    }

    /**
     * Balasan admin (user_id null menandakan pesan admin/sistem).
     */
    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => 'required|string|max:5000',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'max' => 'Kolom :attribute tidak boleh lebih dari :max karakter.',
        ], [
            'body' => 'Pesan',
        ]);

        $ticket->messages()->create([
            'user_id' => null,
            'body' => $validated['body'],
        ]);

        $this->alert->success('Balasan terkirim.')->flash();

        return redirect()->route('admin.tickets.view', $ticket);
    }

    /**
     * Tutup tiket; pengguna tidak dapat membalas lagi setelah ini.
     */
    public function close(Ticket $ticket): RedirectResponse
    {
        if ($ticket->status !== Ticket::STATUS_CLOSED) {
            $ticket->update(['status' => Ticket::STATUS_CLOSED]);
        }

        $this->alert->success('Tiket berhasil ditutup.')->flash();

        return redirect()->route('admin.tickets.view', $ticket);
    }
}
