<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneExpiredCache extends Command
{
    private const BATCH_SIZE = 1000;

    protected $signature = 'cache:prune-expired';

    protected $description = 'Hapus baris kedaluwarsa dari tabel cache database';

    /**
     * Laravel baru menghapus baris kedaluwarsa bila kuncinya dibaca lagi. Salinan konten CMS dari
     * generasi lama tidak pernah dibaca lagi, sehingga menumpuk bila tidak dibersihkan di sini.
     */
    public function handle(): int
    {
        $store = (array) config('cache.stores.'.config('cache.default'), []);
        if (($store['driver'] ?? null) !== 'database') {
            $this->info('Cache tidak disimpan di database; tidak ada yang perlu dihapus.');

            return self::SUCCESS;
        }

        $connection = $store['connection'] ?? null;

        try {
            $entries = $this->deleteExpired($connection, $store['table'] ?? 'cache');
            $locks = $this->deleteExpired($store['lock_connection'] ?? $connection, $store['lock_table'] ?? 'cache_locks');
        } catch (\Throwable $e) {
            $this->error('Gagal menghapus cache kedaluwarsa: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Berhasil menghapus {$entries} baris cache dan {$locks} kunci yang kedaluwarsa.");

        return self::SUCCESS;
    }

    /** Bertahap agar tabel tidak terkunci lama saat jumlah barisnya besar. */
    private function deleteExpired(?string $connection, string $table): int
    {
        $now = now()->getTimestamp();
        $total = 0;

        do {
            $deleted = DB::connection($connection)->table($table)
                ->where('expiration', '<=', $now)
                ->limit(self::BATCH_SIZE)
                ->delete();
            $total += $deleted;
        } while ($deleted === self::BATCH_SIZE);

        return $total;
    }
}
