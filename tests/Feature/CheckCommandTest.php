<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config()->set('workspace-avatars.admin_email', 'admin@example.test');
    config()->set('workspace-avatars.client_email', 'robot@project.test');
    config()->set('workspace-avatars.private_key', privateKey());
});

function check(string $email, string $answer): void
{
    pending('workspace-avatars:check', ['email' => $email])->expectsOutputToContain($answer)->run();
}

it('says what it found', function (): void {
    fakeGoogle();
    check('ann@example.test', 'Found the photo');
    check('ann@gmail.test', 'WORKSPACE_AVATARS_DOMAINS');
});

it('says that there is no photo', function (): void {
    fakeGoogle(Http::response([], 404));
    check('ann@example.test', 'has no photo');
});

it('gives the reason of Google', function (): void {
    Http::fake(['*' => Http::response(['error' => 'unauthorized_client', 'error_description' => 'Client is unauthorized'], 401)]);
    pending('workspace-avatars:check', ['email' => 'ann@example.test'])->expectsOutputToContain('401 Client is unauthorized')->assertFailed();
});

it('says that the setup is not complete or the key is wrong', function (): void {
    Http::preventStrayRequests();
    config()->set('workspace-avatars.private_key', 'nonsense');
    check('ann@example.test', 'not a private key');

    config()->set('workspace-avatars.private_key', '');
    check('ann@example.test', 'GOOGLE_PRIVATE_KEY first');
});
