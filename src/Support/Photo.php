<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Support;

use Atendwa\FilamentWorkspaceAvatars\Exceptions\WorkspaceError;
use finfo;

final readonly class Photo
{
    private const array TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    private function __construct(public string $bytes, public string $type) {}

    /**
     * @throws WorkspaceError
     */
    public static function fromBytes(string $bytes): self
    {
        $type = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        throw_if(! in_array($type, self::TYPES, true), WorkspaceError::unknownImage());

        return new self($bytes, $type);
    }

    /**
     * @throws WorkspaceError
     */
    public static function fromGoogle(string $data): self
    {
        return self::fromBytes(base64_decode(mb_rtrim(strtr($data, '-_', '+/'), '*.='), strict: false));
    }
}
