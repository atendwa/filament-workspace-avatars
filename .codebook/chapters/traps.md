---
title: Traps
summary: Looks safe and is not, or looks odd and is right.
kind: reference
needs: [the-photo]
---

## The address in a user's data at Google is no use

Google has a field `thumbnailPhotoUrl`, and version 1 used it. Google says that it may be temporary or private. So the photo itself is fetched and kept.

## Google writes base64 its own way

```codebook
show: src/Support/Photo.php#Photo.fromGoogle
```

Two signs are replaced, as in web addresses, and the end is filled up with `*` or `.` where others use `=`.

## The type is looked up, not believed

```codebook
show: src/Support/Photo.php#Photo.fromBytes
```

These bytes are served from the address of the application. Something that is not an image must never get out.

## Encrypted is not enough

```codebook
show: src/WorkspaceAvatars.php#WorkspaceAvatars.email
```

An application encrypts more than this. The text starts with a purpose, so that another secret of the application cannot be used as an address.

> [!careful]
> Only addresses at your own domains may go to Google. An application can have users from outside, and Google has no business with their addresses.

```quiz
ask: Why is the route made by the plugin, and not in a file with routes?
right: The panel then protects it with its own sign-in
wrong: Plugins cannot load files with routes
wrong: The address must be different for each user
why: A panel can have its own guard. Routes that belong to the panel follow it without any setting.
```
