<?php

namespace Pterodactyl\Services\Fazz;

use Throwable;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;

/**
 * Menyelaraskan nilai vault ke variabel egg server sehingga Wings menerimanya.
 */
class ServerSecretSync
{
    /**
     * Tulis nilai rahasia ke server_variable bila kuncinya terdaftar pada egg.
     * Mengembalikan true bila nilai berhasil diselaraskan.
     */
    public static function sync(Server $server, string $key, string $value): bool
    {
        $variable = EggVariable::query()
            ->where('egg_id', $server->egg_id)
            ->where('env_variable', $key)
            ->first();

        if (!$variable) {
            return false;
        }

        ServerVariable::query()->updateOrCreate(
            ['server_id' => $server->id, 'variable_id' => $variable->id],
            ['variable_value' => $value]
        );

        try {
            app(DaemonServerRepository::class)->setServer($server)->sync();
        } catch (Throwable $exception) {
            report($exception);
        }

        return true;
    }
}
