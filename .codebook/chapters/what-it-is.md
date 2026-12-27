---
title: What it is
summary: An avatar provider for Filament that asks Google, but never makes a page wait.
kind: introduction
---

Filament asks an avatar provider for the address of a picture, for each user on the page. This package gives an address in the panel itself. The photo is fetched
when the browser asks for it. For how to use and set it up, read the README.

**The rule that must never break: a page never waits for Google, and never fails because of it.** Whatever goes wrong, the user gets initials.

| You want to change | Go to |
|---|---|
| The address that Filament gets | [WorkspaceAvatarProvider](src/WorkspaceAvatarProvider.php#WorkspaceAvatarProvider) |
| What is remembered, and for how long | [WorkspaceAvatars](src/WorkspaceAvatars.php#WorkspaceAvatars) |
| The answer to the browser | [ShowAvatarController](src/Http/ShowAvatarController.php#ShowAvatarController) |
| The requests to Google | [GoogleDirectory](src/Support/GoogleDirectory.php#GoogleDirectory) |
| Whose address may go to Google | [WorkspaceDomains](src/Support/WorkspaceDomains.php#WorkspaceDomains) |
| The route, and the initials | [WorkspaceAvatarsPlugin](src/WorkspaceAvatarsPlugin.php#WorkspaceAvatarsPlugin) |

## Run it here

```bash
composer install
composer quality         # Pint, Rector, Sloppy, PHPStan and Pest
composer test:coverage   # needs pcov
```

The tests never reach Google: they give its answers themselves. To try a real Workspace, use `workspace-avatars:check` in an application.

```list
of: packages
filament/filament: Asks for the avatars, and protects the route.
illuminate/support: Fixes which versions of Laravel work.
illuminate/http: The requests to Google.
illuminate/console: The command that checks the setup.
```
