<?php

namespace DarkPixel\Gpsr\Tests;

use DarkPixel\Gpsr\GpsrServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as TestbenchTestCase;

abstract class TestCase extends TestbenchTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->softDeletes();
        });

        $this->artisan('migrate')->run();
    }

    protected function getPackageProviders($app): array
    {
        return [GpsrServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'database.default' => 'testing',
            'database.connections.testing.foreign_key_constraints' => true,
        ]);
    }
}
