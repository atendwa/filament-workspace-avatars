<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Tests\Fixtures;

use Atendwa\FilamentWorkspaceAvatars\WorkspaceAvatarsPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Override;

final class TestPanel extends PanelProvider
{
    #[Override]
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->middleware([StartSession::class, ShareErrorsFromSession::class])
            ->plugin(WorkspaceAvatarsPlugin::make())
            ->authMiddleware([Authenticate::class])
            ->login()
            ->path('admin')
            ->id('admin')
            ->default();
    }
}
