<?php

namespace Tests\Feature;

use App\Models\Team;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SyncMenuDatabaseMigrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_migration_restores_database_menu_item_for_administrator(): void
    {
        $team = Team::query()->where('name', 'administrator')->first();

        if ($team === null) {
            $this->markTestSkipped('Tim administrator tidak tersedia di database ini.');
        }

        // Simulasikan server yang belum punya item Database di menu administrator.
        $menu = $this->removeUrl(is_string($team->menu) ? json_decode($team->menu, true) : ($team->menu ?? []), 'pengaturan/database');
        $team->menu = $menu;
        $team->save();
        $this->assertSame(0, $this->countUrl($team->fresh()->menu, 'pengaturan/database'));

        (require base_path('database/migrations/2026_12_23_000001_sync_menu_database_administrator.php'))->up();

        $this->assertSame(1, $this->countUrl($team->fresh()->menu, 'pengaturan/database'));
    }

    private function countUrl($items, string $url): int
    {
        $count = 0;

        foreach ((array) $items as $item) {
            if (is_array($item)) {
                $count += ($item['url'] ?? null) === $url ? 1 : 0;
                $count += $this->countUrl($item['submenu'] ?? [], $url);
            }
        }

        return $count;
    }

    private function removeUrl(array $items, string $url): array
    {
        return array_values(array_map(function ($item) use ($url) {
            if (! is_array($item)) {
                return $item;
            }

            if (isset($item['submenu']) && is_array($item['submenu'])) {
                $item['submenu'] = $this->removeUrl($item['submenu'], $url);
            }

            return $item;
        }, array_filter($items, fn ($item) => ! (is_array($item) && ($item['url'] ?? null) === $url))));
    }
}
