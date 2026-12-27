<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Providers;

use Atendwa\FilamentWorkspaceAvatars\Console\Commands\CheckWorkspaceAvatarsCommand;
use Illuminate\Support\ServiceProvider;
use Override;

final class WorkspaceAvatarsServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/workspace-avatars.php', 'workspace-avatars');
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/workspace-avatars.php' => $this->app->configPath('workspace-avatars.php'),
        ], 'workspace-avatars-config');

        $this->commands([CheckWorkspaceAvatarsCommand::class]);
    }
}
