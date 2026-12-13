<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

function cleanPublishedInstallFiles(): void
{
    File::delete(config_path('b2b-pricing.php'));

    foreach (glob(database_path('migrations/*_create_b2b_*.php')) ?: [] as $file) {
        File::delete($file);
    }
}

beforeEach(function (): void {
    cleanPublishedInstallFiles();
});

afterEach(function (): void {
    cleanPublishedInstallFiles();
});

it('publishes config and migrations on install and does not duplicate migrations when run twice', function (): void {
    $this->artisan('b2b-pricing:install')
        ->expectsConfirmation('Would you like to run the migrations now?', 'no')
        ->expectsOutputToContain('Next steps:')
        ->assertExitCode(0);

    expect(File::exists(config_path('b2b-pricing.php')))->toBeTrue();

    $publishedMigrations = glob(database_path('migrations/*_create_b2b_*.php')) ?: [];
    expect($publishedMigrations)->toHaveCount(5);

    // Running install a second time must not duplicate migrations
    $this->artisan('b2b-pricing:install')
        ->expectsConfirmation('Would you like to run the migrations now?', 'no')
        ->assertExitCode(0);

    $publishedMigrationsAfter = glob(database_path('migrations/*_create_b2b_*.php')) ?: [];
    expect($publishedMigrationsAfter)->toHaveCount(5);
});
