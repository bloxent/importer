<?php

declare(strict_types=1);

namespace Importer;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Translation\FileLoader;
use Pterodactyl\Extensions\ExtensionProvider;
use Pterodactyl\Services\Extensions\ExtensionSettingsDefinition;

final class ImporterProvider extends ExtensionProvider
{
    public function boot(): void
    {
        Named::orStop($this->id(), $this->extensionPath());
        $this->loadExtensionTranslations();
        // The sentences for the activity log of the panel, which only reads its own files.
        $loader = $this->app->make('translator')->getLoader();
        if ($loader instanceof FileLoader) {
            $loader->addPath($this->extensionPath('resources', 'activity'));
        }
        $this->registerPermissions((string) trans('ext-importer::settings.rights'), ['import' => (string) trans('ext-importer::settings.right_import')]);
        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), Rules::form()));
        // Only for our own addresses: routes nobody asks for make every page of the panel slower.
        if (OwnRoutes::needed($this->id())) {
            $this->registerApiRoutes();
        }
        $this->registerCommands([UnpackCommand::class]);
        $this->registerSchedule(function (Schedule $schedule): void {
            // It can ask a node: the planner only asks our tables and hands the work to the queue.
            $schedule->call(static function (): void {
                Tend::dispatch();
            })->everyMinute()->when(Work::tends(...))->name('importer:tend')->withoutOverlapping(5);
            // A minute of its own, so that the work of the hour does not all start at once.
            $schedule->call(Work::tidy(...))->hourlyAt(crc32($this->id()) % 60)->when(Work::stale(...))->name('importer:tidy')->withoutOverlapping(5);
            // A command starts the whole panel anew, so it is only for an archive that waits. Each archive is taken by one command only,
            // and a lock over all of them would keep the next one waiting after a restart.
            $schedule->command('importer:unpack')->everyMinute()->when(UnpackCommand::waits(...))->runInBackground();
        });
    }
}
