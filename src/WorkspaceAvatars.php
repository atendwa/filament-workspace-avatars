<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars;

use Atendwa\FilamentWorkspaceAvatars\Exceptions\WorkspaceError;
use Atendwa\FilamentWorkspaceAvatars\Support\AvatarCache;
use Atendwa\FilamentWorkspaceAvatars\Support\GoogleDirectory;
use Atendwa\FilamentWorkspaceAvatars\Support\Photo;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Support\Str;
use Psr\SimpleCache\InvalidArgumentException;
use Throwable;

final readonly class WorkspaceAvatars
{
    private const int SECONDS_AFTER_FAILURE = 300;

    private const int SECONDS_IN_HOUR = 3600;

    private const string PURPOSE = 'workspace-avatar|';

    public function __construct(private GoogleDirectory $google, private AvatarCache $cache, private StringEncrypter $encrypter) {}

    /**
     * @throws InvalidArgumentException
     */
    public function token(string $email, string $fallback): ?string
    {
        $email = Str::lower(Str::trim($email));

        if (! $this->covers($email) || ! $this->google->isConfigured()) {
            return null;
        }

        $token = $this->cache->get($this->key('token', $email));

        if ($token === false) {
            return null;
        }

        if (! is_string($token)) {
            $token = mb_rtrim(strtr($this->encrypter->encryptString(self::PURPOSE . $email), '+/', '-_'), '=');

            $this->cache->put($this->key('fallback', $email), $fallback, $this->seconds());
            $this->cache->put($this->key('token', $email), $token, $this->seconds());
        }

        return $token;
    }

    public function email(string $token): ?string
    {
        try {
            $content = $this->encrypter->decryptString(strtr($token, '-_', '+/'));
        } catch (DecryptException) {
            return null;
        }

        return str_starts_with($content, self::PURPOSE) ? Str::after($content, self::PURPOSE) : null;
    }

    /**
     * @throws InvalidArgumentException
     * @throws WorkspaceError
     */
    public function photo(string $email): ?Photo
    {
        $stored = $this->cache->get($this->key('photo', $email));

        if (is_string($stored)) {
            return Photo::fromBytes((string) base64_decode($stored, strict: true));
        }

        if ($this->cache->get($this->key('token', $email)) === false) {
            return null;
        }

        try {
            $photo = $this->google->photo($email);
        } catch (Throwable $exception) {
            report($exception);
            $this->cache->put($this->key('token', $email), false, self::SECONDS_AFTER_FAILURE);

            return null;
        }

        $photo instanceof Photo
            ? $this->cache->put($this->key('photo', $email), base64_encode($photo->bytes), $this->seconds())
            : $this->cache->put($this->key('token', $email), false, $this->seconds());

        return $photo;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function fallback(string $email): ?string
    {
        $fallback = $this->cache->get($this->key('fallback', $email));

        return is_string($fallback) ? $fallback : null;
    }

    public function forget(string $email): void
    {
        $email = Str::lower(Str::trim($email));

        collect(['token', 'photo', 'fallback'])->each(fn (string $kind) => $this->cache->forget($this->key($kind, $email)));
    }

    public function covers(string $email): bool
    {
        $domains = config()->array('workspace-avatars.domains') ?: [$this->adminDomain()];

        return str_contains($email, '@') && collect($domains)->contains(
            fn (mixed $domain): bool => is_string($domain) && Str::lower(Str::trim($domain)) === Str::afterLast($email, '@'),
        );
    }

    private function adminDomain(): string
    {
        $email = config('workspace-avatars.admin_email');

        return is_string($email) ? Str::afterLast($email, '@') : '';
    }

    private function key(string $kind, string $email): string
    {
        return $kind . ':' . hash('sha256', $email);
    }

    private function seconds(): int
    {
        return max(1, config()->integer('workspace-avatars.cache.hours')) * self::SECONDS_IN_HOUR;
    }
}
