<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Services\Fazz\FazzConsoleService;

/**
 * Menampilkan identitas FazzLab bergaya neofetch.
 */
class FazzConsoleCommand extends Command
{
    protected $signature = 'fazz:console {--compact : Cetak satu baris ringkas untuk journal/systemd.}';

    protected $description = 'Tampilkan banner dan informasi sistem FazzLab Panel.';

    public function __construct(private FazzConsoleService $console)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $color = $this->output->isDecorated();

        if ($this->option('compact')) {
            $this->output->writeln($this->console->compact($color));

            return self::SUCCESS;
        }

        $this->output->write($this->console->art($color));
        $this->output->writeln('');

        $rows = [];
        foreach ($this->console->info() as $key => $value) {
            $rows[] = ['<info>' . $key . '</>', $value];
        }
        $this->table([], $rows, 'compact');

        return self::SUCCESS;
    }
}
