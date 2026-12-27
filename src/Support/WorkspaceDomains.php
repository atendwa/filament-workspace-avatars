<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Support;

use Illuminate\Support\Str;

final class WorkspaceDomains
{
    public static function cover(string $email): bool
    {
        return str_contains($email, '@') && in_array(self::domain($email), self::all(), true);
    }

    /**
     * @return list<string>
     */
    private static function all(): array
    {
        $domains = config()->array('workspace-avatars.domains');
        $domains = $domains === [] ? [config('workspace-avatars.admin_email')] : $domains;

        return array_values(array_map(fn (mixed $domain): string => is_string($domain) ? self::domain($domain) : '', $domains));
    }

    private static function domain(string $email): string
    {
        return Str::lower(Str::trim(Str::afterLast($email, '@')));
    }
}
