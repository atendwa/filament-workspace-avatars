<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\AvatarProviders\UiAvatarsProvider;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

final readonly class WorkspaceAvatarProvider implements AvatarProvider
{
    public function __construct(private WorkspaceAvatars $avatars, private UiAvatarsProvider $initials) {}

    public function get(Model|Authenticatable $record): string
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $plugin = WorkspaceAvatarsPlugin::on($panel);

        if (! $panel instanceof Panel || ! $plugin instanceof WorkspaceAvatarsPlugin) {
            return $this->initials->get($record);
        }

        $fallback = $plugin->fallbackFor($record);
        $token = rescue(fn (): ?string => $this->avatars->token($this->email($record), $fallback));

        return $token === null ? $fallback : $panel->route(WorkspaceAvatarsPlugin::ROUTE, ['photo' => $token]);
    }

    private function email(Model|Authenticatable $record): string
    {
        $email = $record->{config()->string('workspace-avatars.email_attribute')} ?? null;

        return is_string($email) ? $email : '';
    }
}
