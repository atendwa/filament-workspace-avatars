<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Tests\Fixtures;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

final class InlineInitials implements AvatarProvider
{
    public static string $url = 'data:image/svg+xml;base64,PHN2Zy8+';

    public function get(Model|Authenticatable $record): string
    {
        return self::$url;
    }
}
