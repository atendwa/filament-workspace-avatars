<?php

declare(strict_types=1);

use Atendwa\FilamentWorkspaceAvatars\Tests\Fixtures\User;
use Atendwa\FilamentWorkspaceAvatars\Tests\TestCase;
use Filament\Facades\Filament;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ResponseSequence;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\PendingCommand;
use function Pest\Laravel\artisan;

pest()->extend(TestCase::class)->group('feature')->in('Feature');
pest()->group('arch')->in('Arch');

/**
 * @param  array<string, mixed>  $parameters
 */
function pending(string $command, array $parameters = []): PendingCommand
{
    $pending = artisan($command, $parameters);

    return $pending instanceof PendingCommand ? $pending : throw new LogicException('Expected a pending command.');
}

const PHOTO = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

function privateKey(): string
{
    static $pem = null;

    if (! is_string($pem)) {
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key ?: throw new LogicException('No key.'), $pem);
    }

    return is_string($pem) ? $pem : throw new LogicException('No key.');
}

function fakeGoogle(PromiseInterface|ResponseSequence|Closure|null $photo = null): void
{
    Http::preventStrayRequests();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'the-token', 'expires_in' => 3599]),
        'admin.googleapis.com/*' => $photo ?? Http::response(['photoData' => strtr(PHOTO, '+/=', '-_*'), 'mimeType' => 'image/gif']),
    ]);
}

function avatarUrl(string $email = 'ann@strathmore.test'): string
{
    return Filament::getUserAvatarUrl(User::query()->make(['name' => 'Ann Bee', 'email' => $email]));
}
