<?php

namespace Pterodactyl\Services\Store;

use Pterodactyl\Models\Allocation;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;

/**
 * Pemeriksaan kapasitas node sebelum pesanan server kustom dibuat.
 *
 * Pemeriksaan ini bersifat konservatif: hanya melihat memori, disk, dan
 * ketersediaan alokasi. Pemeriksaan final tetap dilakukan oleh
 * ServerCreationService saat provisioning.
 */
class ServerCapacityService
{
    /**
     * Apakah ada minimal satu node yang bisa menampung spesifikasi ini?
     */
    public function canFit(int $memory, int $disk): bool
    {
        if ($memory <= 0 || $disk <= 0) {
            return false;
        }

        foreach (Node::query()->get() as $node) {
            if (!$node->maintenance_mode && $this->nodeCanFit($node, $memory, $disk)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ringkasan kapasitas untuk pesan bantuan di UI.
     *
     * @return array{memory: int, disk: int, allocations: int}
     */
    public function freeTotals(): array
    {
        $memory = 0;
        $disk = 0;
        $allocations = 0;

        foreach (Node::query()->get() as $node) {
            if ($node->maintenance_mode) {
                continue;
            }

            $memory += max(0, $this->freeMemory($node));
            $disk += max(0, $this->freeDisk($node));
            $allocations += Allocation::query()
                ->where('node_id', $node->id)
                ->whereNull('server_id')
                ->count();
        }

        return [
            'memory' => $memory,
            'disk' => $disk,
            'allocations' => $allocations,
        ];
    }

    private function nodeCanFit(Node $node, int $memory, int $disk): bool
    {
        if ($this->freeMemory($node) < $memory || $this->freeDisk($node) < $disk) {
            return false;
        }

        return Allocation::query()
            ->where('node_id', $node->id)
            ->whereNull('server_id')
            ->exists();
    }

    private function freeMemory(Node $node): int
    {
        $capacity = (int) $node->memory + (int) floor((int) $node->memory * max(0, (int) $node->memory_overallocate) / 100);
        $used = (int) Server::query()
            ->where('node_id', $node->id)
            ->whereNotNull('memory')
            ->sum('memory');

        return max(0, $capacity - $used);
    }

    private function freeDisk(Node $node): int
    {
        $capacity = (int) $node->disk + (int) floor((int) $node->disk * max(0, (int) $node->disk_overallocate) / 100);
        $used = (int) Server::query()
            ->where('node_id', $node->id)
            ->whereNotNull('disk')
            ->sum('disk');

        return max(0, $capacity - $used);
    }
}
