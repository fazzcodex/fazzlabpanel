<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Models\User;

/**
 * API token sementara untuk auto-config Wings lewat installer.
 *
 * Token hanya tampil sekali dan kedaluwarsa satu jam. Cabut setelah Wings aktif
 * dengan --revoke.
 */
class WingsInstallTokenCommand extends Command
{
    protected $signature = 'fazz:wings:token {email} {--revoke : Cabut token instalasi yang pernah dibuat.}';

    protected $description = 'Buat atau cabut API token sementara untuk instalasi Wings.';

    public function handle(): int
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $this->argument('email'))->first();
        if (!$user instanceof User) {
            $this->error('Pengguna dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        if (!$user->root_admin) {
            $this->error('Wings hanya bisa dikonfigurasi oleh administrator (root_admin).');

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            $removed = $user->tokens()
                ->where('memo', 'like', 'wings-install-%')
                ->delete();

            $this->info('Token instalasi dicabut: ' . $removed . '.');

            return self::SUCCESS;
        }

        $memo = 'wings-install-' . now()->format('YmdHis');
        $access = $user->createToken($memo, []);
        $access->accessToken->forceFill(['expires_at' => now()->addHour()])->save();

        $token = $access->accessToken->identifier . $access->plainTextToken;

        $this->output->writeln('');
        $this->output->writeln('<info>Token instalasi Wings (hanya tampil sekali, berlaku 1 jam):</info>');
        $this->output->writeln('<comment>' . $token . '</comment>');
        $this->output->writeln('');
        $this->warn('Simpan token ini untuk installer, lalu cabut dengan: php artisan fazz:wings:token ' . $user->email . ' --revoke');

        return self::SUCCESS;
    }
}
