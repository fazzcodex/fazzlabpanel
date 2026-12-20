<?php

namespace Pterodactyl\Mail;

use Pterodactyl\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\URL;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class UserInvite extends Mailable
{
    /**
     * @param int $role Level akses yang dimaksudkan saat undangan dibuat (0 = pengguna, 1 = admin).
     */
    public function __construct(
        public User $user,
        public int $role = User::USER_LEVEL_USER,
        public int $expiryMinutes = 1440,
    ) {
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan akun ' . config('app.name', 'FazzLab'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $expiresAt = now()->addMinutes($this->expiryMinutes);

        // Tautan ditandatangani Laravel (email, role, dan expires menjadi bagian dari URL).
        $acceptUrl = URL::temporarySignedRoute('admin.users.invite.accept', $expiresAt, [
            'email' => $this->user->email,
            'role' => $this->role,
        ]);

        return new Content(
            view: 'emails.user-invite',
            with: [
                'user' => $this->user,
                'role' => $this->role,
                'acceptUrl' => $acceptUrl,
                'expiresAt' => $expiresAt,
            ],
        );
    }
}
