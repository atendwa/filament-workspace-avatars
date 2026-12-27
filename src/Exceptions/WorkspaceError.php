<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Exceptions;

use RuntimeException;

final class WorkspaceError extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('Set GOOGLE_ADMIN_EMAIL, GOOGLE_CLIENT_EMAIL and GOOGLE_PRIVATE_KEY first.');
    }

    public static function unreadableKey(): self
    {
        return new self('GOOGLE_PRIVATE_KEY is not a private key that can be read.');
    }

    public static function noToken(string $reason): self
    {
        return new self("Google gave no access: {$reason}");
    }

    public static function noPhoto(string $reason): self
    {
        return new self("Google did not answer the request for a photo: {$reason}");
    }

    public static function unknownImage(): self
    {
        return new self('Google sent something that is not an image.');
    }
}
