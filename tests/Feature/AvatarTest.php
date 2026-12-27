<?php

declare(strict_types=1);

use Atendwa\FilamentWorkspaceAvatars\Tests\Fixtures\InlineInitials;
use Atendwa\FilamentWorkspaceAvatars\Tests\Fixtures\User;
use Atendwa\FilamentWorkspaceAvatars\WorkspaceAvatarProvider;
use Atendwa\FilamentWorkspaceAvatars\WorkspaceAvatars;
use Atendwa\FilamentWorkspaceAvatars\WorkspaceAvatarsPlugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    config()->set('workspace-avatars.admin_email', 'admin@strathmore.test');
    config()->set('workspace-avatars.client_email', 'robot@project.test');
    config()->set('workspace-avatars.private_key', privateKey());
    actingAs(User::query()->create(['name' => 'Viewer']));
});

it('shows the photo from Google, and asks for it only once', function (): void {
    fakeGoogle();
    $url = avatarUrl();

    Http::assertNothingSent();
    expect($url)->toContain('/admin/workspace-avatars/')->not->toContain('ann')->and(avatarUrl(' Ann@Strathmore.test '))->toBe($url);

    $response = get($url)->assertOk()->assertHeader('Content-Type', 'image/gif')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect(base64_encode((string) $response->getContent()))->toBe(PHOTO)
        ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=3600');

    get($url)->assertOk();
    get(avatarUrl('ben@strathmore.test'))->assertOk();

    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer the-token')
        && str_contains(rawurldecode($request->url()), '/users/ann@strathmore.test/photos/thumbnail'));
});

it('signs in as the service account, in the name of the administrator', function (string $newline): void {
    config()->set('workspace-avatars.private_key', str_replace("\n", $newline, privateKey()));
    fakeGoogle();
    get(avatarUrl())->assertOk();

    Http::assertSent(function (Request $request): bool {
        if (! str_contains($request->url(), 'oauth2')) {
            return false;
        }

        [$header, $claims, $signature] = explode('.', is_string($request['assertion']) ? $request['assertion'] : '..');
        $decode = fn (string $part): string => base64_decode(strtr($part, '-_', '+/'));
        $claim = (array) json_decode($decode($claims), associative: true);
        $key = openssl_pkey_get_details(openssl_pkey_get_private(privateKey()) ?: throw new LogicException)['key'] ?? '';

        return openssl_verify("{$header}.{$claims}", $decode($signature), is_string($key) ? $key : '', OPENSSL_ALGO_SHA256) === 1
            && [$claim['iss'], $claim['sub']] === ['robot@project.test', 'admin@strathmore.test'];
    });
})->with(['as in a file' => "\n", 'as in .env' => '\n']);

it('shows initials for someone without a photo, and does not ask again', function (): void {
    fakeGoogle(Http::response(['error' => ['message' => 'Resource Not Found: photo']], 404));
    $url = avatarUrl();

    expect(get($url)->assertRedirect()->headers->get('Location'))->toStartWith('https://ui-avatars.com/')
        ->and(avatarUrl())->toStartWith('https://ui-avatars.com/');

    get($url)->assertRedirect();
    Http::assertSentCount(2);
});

it('shows initials when Google fails, reports it, and tries again five minutes later', function (Closure $answer): void {
    $this->freezeTime();
    Exceptions::fake();
    fakeGoogle($answer);

    get(avatarUrl())->assertRedirect();
    get(avatarUrl());
    Exceptions::assertReportedCount(1);

    $this->travel(299)->seconds();
    expect(avatarUrl())->toStartWith('https://ui-avatars.com/');

    $this->travel(1)->seconds();
    expect(avatarUrl())->toContain('/workspace-avatars/');
})->with([
    'no answer' => [fn () => Http::failedConnection()],
    'refused' => [fn () => Http::response(['error' => ['message' => 'Not Authorized']], 403)],
    'no image' => [fn () => Http::response(['photoData' => base64_encode('<script>alert(1)</script>')])],
    'no photo in the answer' => [fn () => Http::response([])],
]);

it('asks for a new token when the old one is refused', function (): void {
    Exceptions::fake();
    fakeGoogle(Http::sequence()->push([], 401)->push(['photoData' => PHOTO]));

    get(avatarUrl())->assertRedirect();
    get(avatarUrl('ben@strathmore.test'))->assertOk();

    Http::assertSentCount(4);
});

it('never sends an address of another domain to Google', function (): void {
    fakeGoogle();
    expect(avatarUrl('ann@gmail.test'))->toStartWith('https://ui-avatars.com/')
        ->and(avatarUrl('ann@sub.strathmore.test'))->toStartWith('https://ui-avatars.com/')
        ->and(avatarUrl('nobody'))->toStartWith('https://ui-avatars.com/');

    config()->set('workspace-avatars.domains', ['strathmore.test', ' Gmail.test']);
    expect(avatarUrl('ann@gmail.test'))->toContain('/workspace-avatars/');
});

it('shows initials while it is not set up', function (string $key): void {
    config()->set("workspace-avatars.{$key}", null);

    expect(avatarUrl())->toStartWith('https://ui-avatars.com/');
})->with(['admin_email', 'client_email', 'private_key']);

it('shows initials for a record without an email address', function (): void {
    User::preventAccessingMissingAttributes();

    expect(Filament::getUserAvatarUrl(User::query()->findOrFail(1)))->toStartWith('https://ui-avatars.com/')
        ->and(resolve(WorkspaceAvatarProvider::class)->get(User::query()->select('name', 'id')->findOrFail(1)))->toStartWith('https://ui-avatars.com/');
})->after(fn () => User::preventAccessingMissingAttributes(false));

it('is closed for guests', function (): void {
    fakeGoogle();
    $url = avatarUrl();
    auth()->logout();

    get($url)->assertRedirect('/admin/login');
    Http::assertNothingSent();
});

it('does not accept an address it did not make', function (string $photo): void {
    fakeGoogle();
    get("/admin/workspace-avatars/{$photo}")->assertNotFound();
    Http::assertNothingSent();
})->with(['nonsense' => ['abc'], 'another secret of the application' => [fn (): string => mb_rtrim(strtr(Crypt::encryptString('ann@strathmore.test'), '+/', '-_'), '=')]]);

it('uses the provider the panel had, or the one you choose', function (): void {
    $panel = Panel::make()->id('a')->defaultAvatarProvider(InlineInitials::class)->plugin(WorkspaceAvatarsPlugin::make());
    $chosen = Panel::make()->id('b')->plugin(WorkspaceAvatarsPlugin::make()->fallback(InlineInitials::class));
    $user = User::query()->make(['name' => 'Ann']);

    expect($panel->getDefaultAvatarProvider())->toBe(WorkspaceAvatarProvider::class)
        ->and(WorkspaceAvatarsPlugin::on($panel)?->fallbackFor($user))->toBe(InlineInitials::$url)
        ->and(WorkspaceAvatarsPlugin::on($chosen)?->fallbackFor($user))->toBe(InlineInitials::$url);
});

it('serves initials that are an image inside the address', function (string $url): void {
    fakeGoogle(Http::response([], 404));
    InlineInitials::$url = $url;
    WorkspaceAvatarsPlugin::on(Filament::getPanel('admin'))?->fallback(InlineInitials::class);

    $response = get(avatarUrl())->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

    expect($response->getContent())->toBe('<svg/>')->and($response->headers->get('Content-Security-Policy'))->toContain('sandbox');
})->with(['data:image/svg+xml;base64,PHN2Zy8+', 'data:image/svg+xml;utf8,%3Csvg%2F%3E']);

it('answers not found when the cache was emptied and there is no photo', function (): void {
    fakeGoogle(Http::response([], 404));
    $url = avatarUrl();
    Cache::flush();

    get($url)->assertNotFound();
});

it('keeps the page working when the cache is broken', function (): void {
    Exceptions::fake();
    config()->set('workspace-avatars.cache.store', 'missing');

    expect(avatarUrl())->toStartWith('https://ui-avatars.com/');
    Exceptions::assertReportedCount(1);
});

it('forgets a photo', function (): void {
    fakeGoogle();
    get(avatarUrl());
    resolve(WorkspaceAvatars::class)->forget('Ann@strathmore.test');
    get(avatarUrl());

    Http::assertSentCount(3);
});
