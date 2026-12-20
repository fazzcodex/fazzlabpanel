<?php

namespace Pterodactyl\Http\Controllers\Admin\Settings;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\EmailTemplate;

class EmailTemplateController extends Controller
{
    /**
     * Example values used by the editor preview.
     */
    private const PLACEHOLDERS = [
        '{{ user }}' => 'Nama Pengguna',
        '{{ server }}' => 'Nama Server',
        '{{ app }}' => 'Nama Panel',
    ];

    public function __construct(private AlertsMessageBag $alert)
    {
    }

    /**
     * Seed the built-in templates on first visit and render the editor.
     */
    public function index(Request $request): View
    {
        $this->seedDefaults();

        $templates = EmailTemplate::query()->orderBy('key')->get();
        $selectedKey = (string) $request->query('key', 'welcome');
        $selected = $templates->firstWhere('key', $selectedKey) ?? $templates->first();

        return view('admin.settings.templates', [
            'templates' => $templates,
            'selected' => $selected,
            'placeholders' => self::PLACEHOLDERS,
        ]);
    }

    /**
     * Persist changes to a single template.
     */
    public function update(Request $request, string $key): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:191',
            'body' => 'required|string',
        ]);

        $this->seedDefaults();

        $template = EmailTemplate::query()->where('key', $key)->firstOrFail();
        $template->update($validated);

        $this->alert->success('Template email disimpan.')->flash();

        return redirect()->route('admin.settings.templates', ['key' => $template->key]);
    }

    /**
     * Create any missing default templates without touching saved edits.
     */
    private function seedDefaults(): void
    {
        foreach (self::defaults() as $key => $template) {
            EmailTemplate::query()->firstOrCreate(['key' => $key], $template);
        }
    }

    /**
     * @return array<string, array{subject: string, body: string}>
     */
    private static function defaults(): array
    {
        return [
            'welcome' => [
                'subject' => 'Selamat datang di {{ app }}',
                'body' => 'Halo {{ user }},

Terima kasih telah bergabung dengan {{ app }}. Akun Anda sudah siap digunakan.

Salam,
Tim {{ app }}',
            ],
            'password_reset' => [
                'subject' => 'Atur ulang kata sandi {{ app }}',
                'body' => 'Halo {{ user }},

Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda di {{ app }}. Silakan gunakan tautan yang dikirimkan pada email ini.

Jika Anda tidak meminta perubahan ini, abaikan pesan ini.

Salam,
Tim {{ app }}',
            ],
            'server_suspended' => [
                'subject' => 'Server {{ server }} telah disuspend',
                'body' => 'Halo {{ user }},

Server {{ server }} di {{ app }} telah disuspend. Silakan masuk ke panel untuk melihat detail dan mengambil tindakan yang diperlukan.

Salam,
Tim {{ app }}',
            ],
        ];
    }
}
