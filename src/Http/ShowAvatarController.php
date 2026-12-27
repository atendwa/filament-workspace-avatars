<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Http;

use Atendwa\FilamentWorkspaceAvatars\Exceptions\WorkspaceError;
use Atendwa\FilamentWorkspaceAvatars\Support\Photo;
use Atendwa\FilamentWorkspaceAvatars\WorkspaceAvatars;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Psr\SimpleCache\InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class ShowAvatarController
{
    private const int BROWSER_SECONDS = 3600;

    public function __construct(private WorkspaceAvatars $avatars) {}

    /**
     * @throws InvalidArgumentException
     * @throws WorkspaceError
     */
    public function __invoke(string $photo): SymfonyResponse
    {
        $email = $this->avatars->email($photo);

        abort_if($email === null, SymfonyResponse::HTTP_NOT_FOUND);

        $found = $this->avatars->photo($email);

        return $found instanceof Photo
            ? $this->image($found->bytes, $found->type)->setPrivate()->setMaxAge(self::BROWSER_SECONDS)
            : $this->instead($this->avatars->fallback($email));
    }

    private function instead(?string $fallback): SymfonyResponse
    {
        abort_if($fallback === null, SymfonyResponse::HTTP_NOT_FOUND);

        if (! str_starts_with($fallback, 'data:image/')) {
            return redirect()->away(url($fallback));
        }

        $type = Str::before(Str::between($fallback, 'data:', ','), ';');
        $data = Str::after($fallback, ',');

        return $this->image(Str::contains(Str::before($fallback, ','), ';base64') ? base64_decode($data) : rawurldecode($data), $type);
    }

    private function image(string $bytes, string $type): Response
    {
        return new Response($bytes, headers: [
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $type,
        ]);
    }
}
