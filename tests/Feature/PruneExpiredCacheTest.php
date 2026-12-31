<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PruneExpiredCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'database', 'cache.prefix' => '', 'cache.stores.database.connection' => null]);
        $this->travelTo('2026-12-31 02:45:00');
    }

    public function test_removes_expired_entries_and_locks_but_keeps_everything_still_valid(): void
    {
        Cache::put('kedaluwarsa', 'salinan lama', 60);
        Cache::put('masih-berlaku', 'salinan baru', 7200);
        Cache::forever('selamanya', 'penanda versi');
        Cache::lock('kunci-kedaluwarsa', 60)->get();
        Cache::lock('kunci-berlaku', 7200)->get();
        $this->travel(1)->hours();

        $this->artisan('cache:prune-expired')
            ->expectsOutput('Berhasil menghapus 1 baris cache dan 1 kunci yang kedaluwarsa.')
            ->assertSuccessful();

        $this->assertEqualsCanonicalizing(['masih-berlaku', 'selamanya'], DB::table('cache')->pluck('key')->all());
        $this->assertSame(['kunci-berlaku'], DB::table('cache_locks')->pluck('key')->all());
        $this->assertSame('salinan baru', Cache::get('masih-berlaku'));
    }

    public function test_removes_expired_entries_beyond_a_single_batch(): void
    {
        $expired = array_map(fn (int $number): array => [
            'key' => "lama-{$number}",
            'value' => 's:1:"x";',
            'expiration' => now()->getTimestamp() - $number,
        ], range(0, 2100));
        foreach (array_chunk($expired, 300) as $rows) {
            DB::table('cache')->insert($rows);
        }

        $this->artisan('cache:prune-expired')->assertSuccessful();

        $this->assertDatabaseEmpty('cache');
    }

    public function test_leaves_the_table_alone_when_the_application_uses_another_cache_store(): void
    {
        Cache::put('kedaluwarsa', 'salinan lama', 60);
        $this->travel(1)->hours();
        config(['cache.default' => 'array']);

        $this->artisan('cache:prune-expired')->assertSuccessful();

        $this->assertDatabaseHas('cache', ['key' => 'kedaluwarsa']);
    }

    public function test_reports_failure_when_the_cache_table_cannot_be_read(): void
    {
        Schema::drop('cache');

        $this->artisan('cache:prune-expired')->assertFailed();
    }
}
