<?php

declare(strict_types=1);

namespace Inisiatif\DonationRecap\Tests;

use Illuminate\Support\Facades\Schema;

use function Orchestra\Testbench\artisan;

use Orchestra\Testbench\TestCase as Orchestra;
use Inisiatif\DonationRecap\DonationRecapServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            DonationRecapServiceProvider::class,
        ];
    }

    public function getEnvironmentSetUp($app): void
    {
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        config()->set('database.default', 'testing');
        config()->set('recap.recording.donor_table_name', 'donors');
        config()->set('recap.recording.employee_table_name', 'employees');
    }

    protected function defineDatabaseMigrations(): void
    {

        $appMigrationPath = __DIR__.'/../database/migrations';
        $testMigrationPath = __DIR__.'/../tests/Migrations';

        $this->loadMigrationsFrom($appMigrationPath);

        artisan($this, 'migrate', ['--database' => 'testing']);

        $this->loadMigrationsFrom($testMigrationPath);

        artisan($this, 'migrate', ['--database' => 'testing']);

        // Testbench 10 (Laravel 12) can drop the in-memory database before this runs.
        $this->beforeApplicationDestroyed(function (): void {
            if (Schema::connection('testing')->hasTable('migrations')) {
                artisan($this, 'migrate:rollback', ['--database' => 'testing']);
            }
        });
    }
}
