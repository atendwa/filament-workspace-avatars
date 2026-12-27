---
title: From user to photo
summary: Two requests, one for the page and one for each picture.
kind: concept
needs: [what-it-is]
---

## The page

```codebook
show: src/WorkspaceAvatarProvider.php#WorkspaceAvatarProvider.get
```

The address holds the email address, encrypted. It stays the same until the cache runs out, so the browser can keep the picture. Only the cache is read here,
never Google.

## The picture

```codebook
show: src/WorkspaceAvatars.php#WorkspaceAvatars.photo
```

When Google has no photo, the cache notes that for as long as a photo would stay. The next page then gives the initials directly. After a failure it does so for
five minutes only.

## Google

A service account signs a small text with its private key, in the name of an administrator. Google gives a token for it that works for an hour, and the token
opens the photos.

```codebook
show: src/Support/GoogleDirectory.php#GoogleDirectory.assertion
```

These are two plain requests, which is why Google's own library is not needed.

```quiz
ask: Google is down, and a list shows fifty users. What does the visitor notice?
right: Initials in place of photos
wrong: The page loads only after Google gives up
wrong: An error page
why: The page only hands out addresses. Each picture is its own request, and ends in initials when Google does not answer.
```
