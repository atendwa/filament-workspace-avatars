<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars;

use Atendwa\FilamentWorkspaceAvatars\Http\ShowAvatarController;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\AvatarProviders\UiAvatarsProvider;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

final class WorkspaceAvatarsPlugin implements Plugin
{
    public const string ROUTE = 'workspace-avatars.show';

    private const string ID = 'workspace-avatars';

    /**
     * @var class-string<AvatarProvider>|null
     */
    private ?string $fallback = null;

    public static function make(): self
    {
        return new self;
    }

    public static function on(?Panel $panel): ?self
    {
        $plugin = $panel?->hasPlugin(self::ID) ? $panel->getPlugin(self::ID) : null;

        return $plugin instanceof self ? $plugin : null;
    }

    /**
     * @param  class-string<AvatarProvider>  $provider
     */
    public function fallback(string $provider): self
    {
        $this->fallback = $provider;

        return $this;
    }

    public function fallbackFor(Model|Authenticatable $record): string
    {
        $provider = $this->fallback === null ? null : resolve($this->fallback);

        return $provider instanceof AvatarProvider && $record instanceof Model ? $provider->get($record) : (new UiAvatarsProvider)->get($record);
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        $current = $panel->getDefaultAvatarProvider();

        if ($this->fallback === null && is_subclass_of($current, AvatarProvider::class) && $current !== WorkspaceAvatarProvider::class) {
            $this->fallback = $current;
        }

        $panel->defaultAvatarProvider(WorkspaceAvatarProvider::class)->authenticatedRoutes(function (): void {
            Route::get('workspace-avatars/{photo}', ShowAvatarController::class)->name(self::ROUTE);
        });
    }

    public function boot(Panel $panel): void {}
}
