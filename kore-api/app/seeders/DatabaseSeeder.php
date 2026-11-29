<?php

require_once __DIR__ . '/../../kore/Seeder.php';
require_once __DIR__ . '/SwordSeeder.php';

/**
 * Seeder principal invocado por `kore seed`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $swordSeeder = new SwordSeeder();
        $swordSeeder->run();
    }
}
