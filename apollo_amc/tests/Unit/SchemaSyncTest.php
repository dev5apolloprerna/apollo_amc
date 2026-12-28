<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The importable SQL file and the Laravel migrations must define the same tables
 * and the SQL must register every migration (so `migrate` after an import is a no-op).
 */
class SchemaSyncTest extends TestCase
{
    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public function test_sql_file_and_migrations_define_the_same_tables(): void
    {
        $sql = file_get_contents($this->root().'/database/sql/apollo_amc_schema.sql');
        preg_match_all('/CREATE TABLE `(\w+)`/', $sql, $m);
        $sqlTables = array_values(array_diff($m[1], ['migrations']));

        $migTables = [];
        foreach (glob($this->root().'/database/migrations/*.php') as $file) {
            preg_match_all("/Schema::create\('(\w+)'/", file_get_contents($file), $mm);
            $migTables = array_merge($migTables, $mm[1]);
        }

        $this->assertEqualsCanonicalizing($migTables, $sqlTables);
    }

    public function test_sql_file_registers_every_migration(): void
    {
        $sql = file_get_contents($this->root().'/database/sql/apollo_amc_schema.sql');
        foreach (glob($this->root().'/database/migrations/*.php') as $file) {
            $name = basename($file, '.php');
            $this->assertTrue(str_contains($sql, "('{$name}', 1)"), "Migration {$name} missing from SQL migrations table");
        }
    }

    public function test_reference_json_matches_plan_prices_in_sql(): void
    {
        $data = json_decode(file_get_contents($this->root().'/database/seeders/data/reference.json'), true);
        $sql = file_get_contents($this->root().'/database/sql/apollo_amc_schema.sql');
        foreach ($data['plans'] as $plan) {
            foreach ($plan['prices'] as [, , $price]) {
                $this->assertTrue(str_contains($sql, "'{$price}'"), "Price {$price} for {$plan['code']} missing from SQL");
            }
        }
    }
}
