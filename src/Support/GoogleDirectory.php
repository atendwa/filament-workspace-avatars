<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Support;

use Atendwa\FilamentWorkspaceAvatars\Exceptions\WorkspaceError;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use JsonException;
use Throwable;

final readonly class GoogleDirectory
{
    private const string SCOPE = 'https://www.googleapis.com/auth/admin.directory.user.readonly';

    private const string PHOTO_URL = 'https://admin.googleapis.com/admin/directory/v1/users/{email}/photos/thumbnail';

    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const int TOKEN_SECONDS = 3600;

    private const int RENEW_BEFORE_SECONDS = 300;

    public function __construct(private Factory $http, private AvatarCache $cache, private StringEncrypter $encrypter) {}

    public function isConfigured(): bool
    {
        return collect(['admin_email', 'client_email', 'private_key'])->every(fn (string $key): bool => $this->setting($key) !== '');
    }

    /**
     * @throws Throwable
     */
    public function photo(string $email): ?Photo
    {
        throw_if(! $this->isConfigured(), WorkspaceError::notConfigured());

        $response = $this->request()->withToken($this->token())->withUrlParameters(['email' => $email])->get(self::PHOTO_URL);

        when($response->unauthorized(), fn () => $this->cache->forget($this->tokenKey()));

        if ($response->notFound()) {
            return null;
        }

        $data = $response->json('photoData');

        throw_if(! $response->successful() || ! is_string($data), WorkspaceError::noPhoto($this->reason($response)));

        return Photo::fromGoogle($data);
    }

    /**
     * @throws Throwable
     */
    private function token(): string
    {
        $stored = $this->cache->get($this->tokenKey());

        if (is_string($stored)) {
            return $this->encrypter->decryptString($stored);
        }

        $response = $this->request()->asForm()->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $this->assertion(),
        ]);

        $token = $response->json('access_token');

        throw_if(! $response->successful() || ! is_string($token), WorkspaceError::noToken($this->reason($response)));

        $this->cache->put($this->tokenKey(), $this->encrypter->encryptString($token), self::TOKEN_SECONDS - self::RENEW_BEFORE_SECONDS);

        return $token;
    }

    /**
     * @throws JsonException
     * @throws WorkspaceError
     */
    private function assertion(): string
    {
        $now = now()->getTimestamp();

        $content = $this->encode(['alg' => 'RS256', 'typ' => 'JWT']) . '.' . $this->encode([
            'iss' => $this->setting('client_email'),
            'sub' => $this->setting('admin_email'),
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + self::TOKEN_SECONDS,
        ]);

        $key = openssl_pkey_get_private(str_replace('\n', "\n", $this->setting('private_key')));

        throw_if($key === false, WorkspaceError::unreadableKey());

        $signature = '';
        openssl_sign($content, $signature, $key, OPENSSL_ALGO_SHA256);

        return $content . '.' . $this->base64(is_string($signature) ? $signature : '');
    }

    /**
     * @param  array<string, int|string>  $part
     *
     * @throws JsonException
     */
    private function encode(array $part): string
    {
        return $this->base64(json_encode($part, JSON_THROW_ON_ERROR));
    }

    private function base64(string $bytes): string
    {
        return mb_rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private function request(): PendingRequest
    {
        $seconds = config()->integer('workspace-avatars.timeout');

        return $this->http->acceptJson()->connectTimeout($seconds)->timeout($seconds);
    }

    private function reason(Response $response): string
    {
        $reason = $response->json('error_description') ?? $response->json('error.message') ?? $response->json('error');

        return $response->status() . ' ' . (is_string($reason) ? $reason : 'without a reason');
    }

    private function tokenKey(): string
    {
        return 'token:' . hash('sha256', $this->setting('client_email') . '|' . $this->setting('admin_email'));
    }

    private function setting(string $key): string
    {
        $value = config("workspace-avatars.{$key}");

        return is_string($value) ? $value : '';
    }
}
