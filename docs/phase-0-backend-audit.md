# Vibely Phase 0 Backend Audit

This is the pre-change audit for the requested Phase 0 checklist. It reflects the
repository as inspected before applying Phase 0 fixes.

## Backend overview

- **Controllers and services:** Card creation, song enrichment, captions, API
  integration management, and stem separation are implemented in controllers.
  Some business logic runs directly in controllers; stem separation is currently
  synchronous.
- **Models and authorization:** `ApiKey` uses Laravel encrypted casts, and the
  base controller already includes `AuthorizesRequests`. Workspace policies
  exist, but there are no card or saved-song ownership policies.
- **Middleware:** Inertia shares the full authenticated `User` model and eagerly
  runs two unread-notification queries on each request.
- **Configuration:** Queue and cache defaults already use `QUEUE_CONNECTION`
  and `CACHE_STORE`. The example environment file has database queue/cache
  defaults and placeholder Spotify/Gemini/OpenAI credentials, but identifies
  the app as Laravel and does not document Redis as the production choice.
- **Tests:** Existing feature tests cover authentication, workspaces/Spotify,
  AI services, API integration display, and selected UI flash behavior. The
  requested card/saved-song ownership, caption, stem-upload, credential-cache,
  and shared-props privacy cases are not covered.

## Checklist findings

| Item | Pre-change finding |
| --- | --- |
| 0.1 | The named Saved Songs, Upgrade, Privacy, Terms, Analytics, Settings, and Admin Accounts Vue pages already exist. The two Blog routes remain registered, but their Vue targets do not exist; no frontend blog links were found. |
| 0.2 | `CardController` authorization calls work because the base controller has `AuthorizesRequests`, but `CardPolicy` and `SavedSongPolicy` are missing. Saved-song deletion uses a manual owner check. |
| 0.3 | `SearchController::show` places request-supplied metadata in a shared `rememberForever` cache keyed only by the route ID. It also makes an unrestricted server-side HTTP request to request-supplied artwork URLs and embeds successful responses without checking host, size, or image type. |
| 0.4 | `SpotifyService` caches app access tokens, while the inspected services do not use the reported forever-cached `ApiKey` model. API-key writes nevertheless use `array_filter`, which drops explicit empty values, and cache invalidation targets keys not used by the inspected credential readers. Gemini is already listed and accepted, but its connection test sends the key in the URL rather than `x-goog-api-key`. |
| 0.5 | `OpenAIService::estimateBpmAndKey` returns fabricated `120` BPM and `C Maj` values when credentials or a usable response are missing. Search labels these fallback values as estimates. |
| 0.6 | Caption generation has no Form Request or route throttle. `MusicAIService` already applies a configurable daily AI request counter, but the controller returns `is_ai: true` even when it uses its own canned fallback. Prompt fields are interpolated without explicit data delimiting. |
| 0.7 | Stem separation accepts JSON base64, runs Spleeter in the web request, and returns all stems as base64. It has no upload validation, queued status record, signed download URLs, or scheduled cleanup. The existing `AudioTrimmer.vue` client is coupled to this JSON contract, which conflicts with the prompt's backend-only scope. |
| 0.8 | Both named root scraping scripts exist; `test_spotify.php` scrapes Spotify play counts. No code path was found populating cards from that scraping, but card creation accepts a client-provided `stream_count`, so it is not guaranteed to be legitimate. |
| 0.9 | Inertia shares the entire User model and performs both notification queries eagerly. |
| 0.10 | A migration widened `cards.album_art_url` to `LONGTEXT`, and card creation accepts and stores base64 artwork directly. Existing card readers use `album_art_url`, so legacy rows must remain readable. |
| 0.11 | The official February 2026 Spotify changelog removes `/browse/new-releases`, caps search `limit` at 10, removes `preview_url`, and replaces playlist `/tracks` item routes with `/items`. `SpotifyService` still calls the removed new-releases endpoint, passes arbitrary search limits, and reads `preview_url`; playlist operations still use `/tracks` and user-specific playlist creation. The existing Recent Songs page already uses the iTunes RSS feed, and Trending already uses Last.fm/iTunes. `GET /tracks/{id}` remains listed as available. |
| 0.12 | Queue/cache are already environment-driven and the example includes secret placeholders, but the app name and production Redis guidance need correction. Focused tests for the listed fixes are missing. |

Spotify source verified against the official migration changelog:
<https://developer.spotify.com/documentation/web-api/tutorials/february-2026-migration-guide>

## Scope note

Item 0.7 cannot both replace the JSON-base64 request with multipart upload/status
polling and leave the existing client untouched. The smallest complete change
required adapting `resources/js/Components/AudioTrimmer.vue` to upload the file
and poll for signed result URLs. That protocol-only client update was made to
complete the end-to-end flow; the interface was not redesigned.

## Runtime readiness follow-up

- The Docker entrypoint now runs migrations and Laravel cache optimization only
  for the app service, and correctly executes the command passed to queue,
  scheduler, and worker containers.
- Redis is used by the Compose cache, session, and queue drivers. The default
  worker handles regular jobs; Spleeter runs in a separate `stem-worker` image
  and queue so CPU-heavy work does not block AI or Spotify jobs. The regular
  worker service can be scaled with `docker compose up -d --scale queue=3`.
- The admin dashboard reports database, cache, storage, queue backlog and
  failures, worker heartbeats, and scheduler heartbeats. API status remains the
  latest saved connection test; loading the dashboard does not call external
  providers.
- The Docker build uses `npm ci`, separates frontend assets from the PHP image,
  enables the Redis PHP extension, and isolates the Python/Spleeter runtime to
  the stem-worker target.
