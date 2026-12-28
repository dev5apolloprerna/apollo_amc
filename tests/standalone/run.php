<?php

/**
 * Dependency-free runner for the framework-free domain unit tests (tests/Unit).
 * Lets CI or a developer verify core business maths without `composer install`:
 *     php tests/standalone/run.php
 * Under a full install, `php artisan test` runs the same tests with real PHPUnit.
 */

declare(strict_types=1);

namespace PHPUnit\Framework {
    if (! class_exists(TestCase::class)) {
        class AssertionFailed extends \Exception {}

        abstract class TestCase
        {
            public ?string $expectedException = null;

            public function expectException(string $class): void
            {
                $this->expectedException = $class;
            }

            private function fail(string $msg): never
            {
                throw new AssertionFailed($msg);
            }

            public function assertSame(mixed $expected, mixed $actual, string $m = ''): void
            {
                if ($expected !== $actual) {
                    $this->fail($m ?: 'Expected '.var_export($expected, true).', got '.var_export($actual, true));
                }
            }

            public function assertTrue(mixed $v, string $m = ''): void
            {
                $this->assertSame(true, $v, $m);
            }

            public function assertFalse(mixed $v, string $m = ''): void
            {
                $this->assertSame(false, $v, $m);
            }

            public function assertNotContains(mixed $needle, iterable $hay, string $m = ''): void
            {
                foreach ($hay as $v) {
                    if ($v === $needle) {
                        $this->fail($m ?: 'Unexpectedly found '.var_export($needle, true));
                    }
                }
            }

            public function assertStringStartsNotWith(string $prefix, string $s, string $m = ''): void
            {
                if (str_starts_with($s, $prefix)) {
                    $this->fail($m ?: "'{$s}' starts with '{$prefix}'");
                }
            }

            public function assertEqualsCanonicalizing(array $a, array $b, string $m = ''): void
            {
                sort($a);
                sort($b);
                if ($a != $b) {
                    $this->fail($m ?: 'Arrays differ: '.json_encode(array_values(array_diff($a, $b))).' / '.json_encode(array_values(array_diff($b, $a))));
                }
            }
        }
    }
}

namespace {
    spl_autoload_register(function (string $class) {
        $map = ['App\\' => __DIR__.'/../../app/', 'Tests\\' => __DIR__.'/../'];
        foreach ($map as $prefix => $dir) {
            if (str_starts_with($class, $prefix)) {
                $file = $dir.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
                if (is_file($file)) {
                    require $file;
                }
            }
        }
    });

    $passed = $failed = 0;
    foreach (glob(__DIR__.'/../Unit/*Test.php') as $file) {
        $class = 'Tests\\Unit\\'.basename($file, '.php');
        foreach (get_class_methods($class) as $method) {
            if (! str_starts_with($method, 'test')) {
                continue;
            }
            $t = new $class();
            try {
                $t->$method();
                if ($t->expectedException) {
                    throw new \PHPUnit\Framework\AssertionFailed("Expected {$t->expectedException} was not thrown");
                }
                $passed++;
                echo "  ✔ {$class}::{$method}\n";
            } catch (\Throwable $e) {
                if ($t->expectedException && $e instanceof $t->expectedException) {
                    $passed++;
                    echo "  ✔ {$class}::{$method}\n";
                    continue;
                }
                $failed++;
                echo "  ✘ {$class}::{$method} — ".get_class($e).': '.$e->getMessage()."\n";
            }
        }
    }
    echo "\n{$passed} passed, {$failed} failed\n";
    exit($failed ? 1 : 0);
}
