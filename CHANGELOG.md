# Changelog

All notable changes to `atendwa/filament-workspace-avatars` are documented here, in the form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [2.0.0] - 2026-12-27

A new design. [How to upgrade](https://github.com/atendwa/filament-workspace-avatars/blob/develop/README.md#upgrading-from-1x).

### Added

- A Filament plugin that shows the photo of every user, not only of the one who is signed in.
- `workspace-avatars:check` tells what is wrong with the setup.
- A cache for photos, and a list of domains to ask Google about.
- Initials for users without a photo, from Filament or your own provider.

### Changed

- The browser loads photos from your panel. Signing in and opening a page no longer wait for Google.
- Needs PHP 8.3, Laravel 12.20 or 13 and Filament 5, and nothing that is missing from Packagist.

### Removed

- `google/apiclient`, the trait `UsesWorkspaceAvatar` and the interface `HasWorkspaceAvatar`.

### Fixed

- The private key was written to a temporary file each time.
- Failures were hidden. They are reported now.
- The address that Google gives for a photo can expire or be private. The photo itself is fetched now.

## [1.0.0] - 2025-07-07

- First version.
