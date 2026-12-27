<?php

declare(strict_types=1);

namespace Atendwa\FilamentWorkspaceAvatars\Console\Commands;

use Atendwa\FilamentWorkspaceAvatars\Support\GoogleDirectory;
use Atendwa\FilamentWorkspaceAvatars\Support\Photo;
use Atendwa\FilamentWorkspaceAvatars\Support\WorkspaceDomains;
use Atendwa\FilamentWorkspaceAvatars\WorkspaceAvatars;
use Illuminate\Console\Command;
use Throwable;

final class CheckWorkspaceAvatarsCommand extends Command
{
    protected $signature = 'workspace-avatars:check {email : A user of your Workspace}';

    protected $description = 'Ask Google for the photo of one user, and say what is wrong if that fails';

    public function handle(GoogleDirectory $google, WorkspaceAvatars $avatars): int
    {
        $email = $this->argument('email');
        $email = is_string($email) ? $email : '';

        try {
            $photo = $google->photo($email);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $avatars->forget($email);

        $this->components->info($photo instanceof Photo ? "Found the photo of {$email}." : "Google answers, but {$email} has no photo or does not exist.");

        if (! WorkspaceDomains::cover($email)) {
            $this->components->warn('This domain is not in WORKSPACE_AVATARS_DOMAINS, so the panel does not ask for this photo.');
        }

        return self::SUCCESS;
    }
}
