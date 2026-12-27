<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Tests;

use Atendwa\FilamentWorkspaceAvatars\Providers\WorkspaceAvatarsServiceProvider;
use Atendwa\FilamentWorkspaceAvatars\Tests\Fixtures\TestPanel;
use Atendwa\FilamentWorkspaceAvatars\Tests\Fixtures\User;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Override;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    #[Override]
    protected function getPackageProviders($app): array
    {
        return [
            BladeCaptureDirectiveServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            NotificationsServiceProvider::class,
            BladeIconsServiceProvider::class,
            InfolistsServiceProvider::class,
            FilamentServiceProvider::class,
            SupportServiceProvider::class,
            SchemasServiceProvider::class,
            ActionsServiceProvider::class,
            WidgetsServiceProvider::class,
            TablesServiceProvider::class,
            FormsServiceProvider::class,
            LivewireServiceProvider::class,
            WorkspaceAvatarsServiceProvider::class,
            TestPanel::class,
        ];
    }

    #[Override]
    protected function defineEnvironment($app): void
    {
        config()->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
        config()->set('auth.providers.users.model', User::class);
        config()->set('database.default', 'testing');
    }

    #[Override]
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/database');
    }
}
