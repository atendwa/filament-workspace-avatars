# atendwa/filament-workspace-avatars

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/filament-workspace-avatars/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/filament-workspace-avatars)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/filament-workspace-avatars/illuminate%2Fsupport?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/filament-workspace-avatars)
[![Filament](https://img.shields.io/badge/filament-%5E5-FDAE4B)](https://filamentphp.com)
[![Release](https://img.shields.io/packagist/v/atendwa/filament-workspace-avatars?label=release&color=007EC6)](https://packagist.org/packages/atendwa/filament-workspace-avatars)
[![License](https://img.shields.io/packagist/l/atendwa/filament-workspace-avatars?label=license&color=97CA00)](https://github.com/atendwa/filament-workspace-avatars/blob/develop/LICENSE.md)
[![Tests](https://github.com/atendwa/filament-workspace-avatars/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/filament-workspace-avatars/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/filament-workspace-avatars/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/filament-workspace-avatars/actions/workflows/quality.yml)

Shows the Google Workspace photo of each user in your Filament panel, without slowing down the page.

The page never waits for Google: the browser loads each photo from your panel, which asks Google once a day. Users without a photo get initials.

<img class="filament-hidden" src="https://raw.githubusercontent.com/atendwa/filament-workspace-avatars/develop/art/cover.jpg" alt="Workspace Avatars for Filament">

## Requirements

- PHP 8.3 or newer
- Laravel 12.20 or newer, or 13
- Filament 5
- A Google Workspace, and an administrator of it for the setup

## Installation

```bash
composer require atendwa/filament-workspace-avatars
```

```php
use Atendwa\FilamentWorkspaceAvatars\WorkspaceAvatarsPlugin;

$panel->plugin(WorkspaceAvatarsPlugin::make());
```

### At Google

1. In the [Google Cloud console](https://console.cloud.google.com), choose or create a project, and turn on the **Admin SDK API**.
2. Create a **service account** in that project, and a JSON key for it.
3. In the [Admin console](https://admin.google.com), go to **Security → Access and data control → API controls → Domain-wide delegation**. Add the client ID of the
   service account, with this scope only: `https://www.googleapis.com/auth/admin.directory.user.readonly`
4. Put these in your `.env`, the last two from the JSON key:

```dotenv
GOOGLE_ADMIN_EMAIL=an-administrator@example.com
GOOGLE_CLIENT_EMAIL=avatars@my-project.iam.gserviceaccount.com
GOOGLE_PRIVATE_KEY="-----BEGIN PRIVATE KEY-----\n...\n-----END PRIVATE KEY-----\n"
```

`GOOGLE_ADMIN_EMAIL` is a user who may read the users of your Workspace. The package reads in their name.

Check it:

```bash
php artisan workspace-avatars:check ann@example.com
```

It says what is wrong if Google refuses. It can take some time before Google accepts a new delegation.

## Usage

There is nothing else to do. Every place where Filament shows a user gets the photo, by the email address of the user.

A user model with its own `getFilamentAvatarUrl()` comes first, for example for uploaded photos. Return `null` there to get the Workspace photo.

### Users without a photo

They get the avatar the panel had before: Filament's initials, or your own provider. Set your own before the plugin, or name it:

```php
WorkspaceAvatarsPlugin::make()->fallback(LocalInitials::class);
```

### Which users

Only addresses at the domain of `GOOGLE_ADMIN_EMAIL` are sent to Google. With more domains, name them all:

```dotenv
WORKSPACE_AVATARS_DOMAINS=example.com,students.example.com
```

### A new photo

It shows within a day. `php artisan workspace-avatars:check ann@example.com` shows it sooner, and so does:

```php
app(\Atendwa\FilamentWorkspaceAvatars\WorkspaceAvatars::class)->forget('ann@example.com');
```

A browser keeps a photo for an hour.

## Configuration

| Environment | Default | Meaning |
|---|---|---|
| `GOOGLE_ADMIN_EMAIL`, `GOOGLE_CLIENT_EMAIL`, `GOOGLE_PRIVATE_KEY` | | the access to Google; without one of them, everybody gets initials |
| `WORKSPACE_AVATARS_DOMAINS` | domain of the administrator | domains to ask Google about, with commas between them |
| `WORKSPACE_AVATARS_EMAIL_ATTRIBUTE` | `email` | attribute with the Workspace address |
| `WORKSPACE_AVATARS_CACHE_STORE` | your default store | where photos are cached |
| `WORKSPACE_AVATARS_CACHE_HOURS` | `24` | how long |
| `WORKSPACE_AVATARS_TIMEOUT` | `5` | seconds to wait for Google |

`php artisan vendor:publish --tag=workspace-avatars-config` publishes the config.

## Limits

- Google gives photos of 96 by 96 pixels.
- A photo is only shown to users who are signed in to the panel.
- After a failure, Google is asked again five minutes later for that user. The reason is reported to your log.
- The first view of a page with many new users asks Google once for each of them, a few at a time.

## Upgrading from 1.x

Remove the trait `UsesWorkspaceAvatar`, the interface `HasWorkspaceAvatar` and the published `config/workspace-avatar.php`, and add the plugin to your panel. Of the
`GOOGLE_*` settings, only the three above are still used.

## Testing

```bash
composer install
composer quality
```

How it works inside is in the [Codebook](https://github.com/atendwa/filament-workspace-avatars/tree/develop/.codebook/chapters).

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/filament-workspace-avatars/blob/develop/CHANGELOG.md).

## License

MIT. See [LICENSE.md](https://github.com/atendwa/filament-workspace-avatars/blob/develop/LICENSE.md).
