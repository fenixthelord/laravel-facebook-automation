<?php

namespace Fenixthelord\FacebookAutomation\Commands;

use Fenixthelord\FacebookAutomation\Services\SettingsRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'facebook-automation:install
        {--migrate : Run migrations after publishing files}
        {--provider : Publish a starter custom ProductProvider into app/Facebook}';

    protected $description = 'Publish the Facebook Automation config, migrations, and optional product-provider starter.';

    public function handle(SettingsRepository $settings): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'facebook-automation-config',
            '--force' => false,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'facebook-automation-migrations',
            '--force' => false,
        ]);

        if ((bool) $this->option('provider')) {
            $this->publishProviderStarter();
        }

        if ((bool) $this->option('migrate')) {
            $this->call('migrate');
        }

        // Seeds only when the migration already exists; otherwise this is a no-op.
        $settings->seedDefaults();

        $this->newLine();
        $this->info('Laravel Facebook Automation is installed.');
        $this->line('Add the Meta and optional OpenAI keys shown in README.md, then run:');
        $this->line('  php artisan migrate');
        $this->line('  php artisan facebook-automation:doctor --facebook');
        $this->line('  php artisan queue:work --queue=' . config('facebook-automation.queue.name', 'facebook') . ',default');

        return self::SUCCESS;
    }

    private function publishProviderStarter(): void
    {
        $source = dirname(__DIR__, 2) . '/stubs/CustomProductProvider.php.stub';
        $destination = app_path('Facebook/CustomProductProvider.php');

        if (File::exists($destination)) {
            $this->warn('CustomProductProvider already exists; it was not overwritten.');

            return;
        }

        File::ensureDirectoryExists(dirname($destination));
        File::copy($source, $destination);
        $this->info('Published: app/Facebook/CustomProductProvider.php');
    }
}
