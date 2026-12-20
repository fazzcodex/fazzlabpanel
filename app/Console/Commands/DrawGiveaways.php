<?php

namespace Pterodactyl\Console\Commands;

use Throwable;
use Illuminate\Console\Command;
use Pterodactyl\Models\Giveaway;
use Pterodactyl\Services\Store\GiveawayService;

class DrawGiveaways extends Command
{
    protected $signature = 'giveaway:draw {--dry-run : Tampilkan giveaway yang jatuh tempo tanpa mengundi}';

    protected $description = 'Menutup pendaftaran dan mengundi pemenang giveaway yang sudah jatuh tempo.';

    public function handle(GiveawayService $service): int
    {
        $due = Giveaway::query()
            ->where('status', Giveaway::STATUS_OPEN)
            ->whereNotNull('closes_at')
            ->where('closes_at', '<=', now())
            ->orderBy('closes_at')
            ->get();

        if ($this->option('dry-run')) {
            $this->info(sprintf('%d giveaway jatuh tempo.', $due->count()));
            foreach ($due as $giveaway) {
                $this->line(sprintf(' - %s (%s)', $giveaway->title, $giveaway->slug));
            }

            return self::SUCCESS;
        }

        $drawn = 0;
        $winners = 0;
        $skipped = 0;

        foreach ($due as $giveaway) {
            try {
                $result = $service->draw($giveaway);

                if (($result['status'] ?? '') === 'drawn') {
                    $drawn++;
                    $winners += count($result['created'] ?? []);
                } else {
                    $skipped++;
                }
            } catch (Throwable $exception) {
                report($exception);
                $skipped++;
                $this->warn(sprintf('Giveaway %s gagal diundi.', $giveaway->slug));
            }
        }

        $this->info(sprintf(
            'Giveaway: %d jatuh tempo, %d diundi, %d pemenang, %d dilewati.',
            $due->count(),
            $drawn,
            $winners,
            $skipped
        ));

        return self::SUCCESS;
    }
}
