<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Support;

use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Psr\SimpleCache\InvalidArgumentException;

final readonly class AvatarCache
{
    private const string PREFIX = 'workspace-avatars:';

    public function __construct(private CacheManager $cache) {}

    /**
     * @throws InvalidArgumentException
     */
    public function get(string $key): mixed
    {
        return $this->store()->get(self::PREFIX . $key);
    }

    public function put(string $key, mixed $value, int $seconds): void
    {
        $this->store()->put(self::PREFIX . $key, $value, $seconds);
    }

    public function forget(string $key): void
    {
        $this->store()->forget(self::PREFIX . $key);
    }

    private function store(): Repository
    {
        $store = config('workspace-avatars.cache.store');

        return $this->cache->store(is_string($store) ? $store : null);
    }
}
