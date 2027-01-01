# like.photos WordPress API

This file is the source of truth for the plugin. The plugin must not call endpoints,
send fields or rely on actions that are not listed here. If something is missing, stop
and ask before building against it.

## Endpoint

```
POST https://like.photos/functions/wpApi
```

Headers:

| Header         | Value                                                    |
| -------------- | -------------------------------------------------------- |
| `Content-Type` | `application/json`                                       |
| `X-Api-Key`    | The photographer's personal key. It starts with `lkp_`.  |

Do **not** send the key in the `Authorization` header.

Body: JSON with an `action` field. All responses are JSON with `"ok": true|false`.

## Actions

### `account`

Request:

```json
{ "action": "account" }
```

Response:

```json
{
  "ok": true,
  "account": {
    "email": "…",
    "plan": "FREE" | "PRO" | "STUDIO",
    "photos_used": 0,
    "photos_limit": 0,
    "galleries_used": 0,
    "galleries_limit": null
  }
}
```

`galleries_limit: null` means unlimited.

### `galleries`

Request (the `cursor` field is optional):

```json
{ "action": "galleries", "cursor": "…" }
```

Response:

```json
{
  "ok": true,
  "galleries": [
    {
      "id": "…",
      "name": "…",
      "status": "…",
      "photo_count": 0,
      "selected_count": 0,
      "clients_total": 0,
      "clients_finished": 0,
      "cover_url": null,
      "url": null,
      "created_at": "…",
      "expires_at": null
    }
  ],
  "next_cursor": "…",
  "has_more": false
}
```

- 50 galleries per page, newest first, active galleries only.
- `cover_url`, `url` and `expires_at` may be `null`.

### `results`

Request:

```json
{ "action": "results", "gallery_id": "…" }
```

Response:

```json
{
  "ok": true,
  "gallery": { "id": "…", "name": "…", "photo_count": 0, "url": "…" },
  "clients": [
    {
      "email": "…",
      "finished": false,
      "finished_at": null,
      "selected_count": 0,
      "message": "…",
      "filenames": []
    }
  ]
}
```

`filenames` is filled only after the client has finished selecting.

## Errors

| HTTP | Body                                  | Meaning                                   |
| ---- | ------------------------------------- | ----------------------------------------- |
| 401  | `{ "ok": false, "code": "INVALID_KEY" }` | The key is missing or wrong.           |
| 404  | `{ "ok": false, "error": "not_found" }`  | The requested thing does not exist.    |
| 400  |                                       | Bad request.                              |
| 429  | with a `Retry-After` header           | Too many requests.                        |
| 503  |                                       | Temporary failure. Safe to retry later.   |

## Not available yet

Do not build against these:

- creating galleries,
- uploading photos,
- embedding a gallery in an iframe.

## Related links (not API)

| Purpose                 | URL                                                       |
| ----------------------- | --------------------------------------------------------- |
| Get a key               | `https://like.photos/wordpress-connect?utm_source=wordpress` |
| Plans (launch offer)    | `https://like.photos/Subscription?utm_source=wordpress`   |
| Terms                   | `https://like.photos/Terms`                               |
| Privacy                 | `https://like.photos/Privacy`                             |
