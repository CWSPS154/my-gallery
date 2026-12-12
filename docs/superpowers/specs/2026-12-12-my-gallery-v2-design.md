# my-gallery v2.0.0 — design

Package: `cwsps154/my-gallery` (https://github.com/CWSPS154/my-gallery).
Today: v1.0.0, Filament 3 only, admin-only gallery manager.

## Intent

Bring my-gallery up to date and make it a complete gallery package:

- Admins keep managing galleries in Filament, now on **Filament 4 and 5**, alongside `cwsps154/users-roles-permissions` 1.0.5 / 2.0.0.
- Galleries reach people in two ways: **ready-made public web pages** and a **JSON API** (for mobile apps or separate frontends).
- New features: albums, featured galleries, per-photo captions/alt text, publish state, ZIP download, watermarks, and a viewer count.

Why: the package currently stops at the admin panel and can't be installed next to the current users-roles-permissions releases, so it is effectively unusable for new projects. The owner wants it to be a strong, listable Filament plugin.

## Goals

1. Works on Filament 4 and Filament 5 in one release line (v2.x).
2. All bugs found in the v1 review fixed (list below).
3. A site gets working gallery pages right after install, with no frontend build step.
4. The same data is available over a read-only JSON API.
5. Existing v1 installs upgrade without losing galleries or media.

## Non-goals

- Password-protected galleries (explicitly declined).
- Many-to-many tags/categories (albums are one level, one album per gallery).
- Public uploads, comments, likes, ratings.
- Analytics beyond a per-gallery view count (no charts, referrers, time series UI).
- Video transcoding.
- Filament 3 support in v2 (stays on v1.x).

## Anti-goals (failure even if it "works")

- Drafts, scheduled or unpublished galleries/albums visible on public pages, in the API, or in ZIP downloads.
- An upgrade that hides or deletes galleries that existing installs already have.
- Forcing Tailwind, Alpine or a JS build on the host site for the public pages.
- View counts inflated by refreshes, bots, or admins previewing.
- Storing raw visitor IPs.

## Approaches considered (public side)

- **A. Ready-made pages + API, built from reusable components — chosen.** The package registers its own routes (toggle in config), ships styled views and a lightbox, and exposes a JSON API. The pages are composed from Blade components that sites can also use directly with routes turned off. Works immediately; the risk is looking acceptable on unknown sites, handled by self-contained CSS and publishable views.
- **B. Components + API only, no routes.** Maximum design freedom, but every user must build pages before seeing anything. Rejected because A includes B's components.
- (Dropped early) Livewire-driven public pages: would require Livewire on the public site and add interactivity the pages don't need.

## Compatibility and versioning (owner-approved direction, details are builder calls)

- `1.x` branch created from v1.0.0 for Filament 3; no new features there.
- v2.0.0 requires `filament/filament: ^4.0|^5.0` and `filament/spatie-laravel-media-library-plugin: ^4.0|^5.0`. PHP and Laravel constraints: the widest range both Filament majors allow (builder confirms exact minimums; Filament 5 sets the floor for its line).
- Must be tested in both local host apps: `~/OtherProjects/Laravel/CommonLaravel` (Laravel 12 + Filament 4) and `~/OtherProjects/Laravel/CommonLaravelFilament5` (Laravel 13 + Filament 5), each with users-roles-permissions installed.
- Optional integration with users-roles-permissions stays optional: the package must work without it.

## Bugs to fix (from the v1 review)

1. Uploads can be lost: the upload fields hand a queued job Livewire's temporary file path, which can be deleted before a queue worker runs. Remove the custom `saveUploadedFileUsing` + `SaveGalleryImagesJob` and let `SpatieMediaLibraryFileUpload` store media itself. (Heavy work like conversions stays queued through media-library's own queueing.)
2. YouTube URL parsing reads `$parsedUrl['query']` without checking it; also support `youtube.com/shorts/…`, `m.youtube.com`, `youtube.com/embed/…`, and `youtu.be` with query strings. Invalid YouTube URLs are rejected by validation in the admin.
3. `useFallbackPath(public_path('<https URL>'))` passes a URL as a path; ship a local fallback image instead.
4. Two conversions named `thumbnail` are registered; give videos and images distinct, correct conversions.
5. Install command asks to star `CWSPS154/filament-gallery`; should be `CWSPS154/my-gallery`.
6. README typo `PannelProvider`.
7. Search uses `whereLike()` (Laravel 11+) — fine once constraints are declared; also the `orWhereLike` currently escapes any other query constraints (search must be grouped so it can't bypass published/album filters).
8. Plugin `checkAccess()` calls a method on a possibly-null plugin when the resource is used outside a panel that registers it; fail closed.
9. Verify `php artisan optimize` passes (users-roles-permissions had a `hasViews()` crash; here views exist, but add the same test).
10. `joshembling/image-optimizer` (`->optimize('webp')`): drop it unless it supports Filament 4/5; WebP output is already produced by media conversions.

## Data model

### galleries (existing table, new columns)

| Column | Notes |
| --- | --- |
| `slug` | unique, generated from title, editable in admin |
| `album_id` | nullable FK → albums, `nullOnDelete` |
| `description` | nullable text, used on the public page and as SEO description |
| `status` | `draft` / `published` |
| `published_at` | nullable datetime; a published gallery with a future date is "scheduled" and not public until then |
| `is_featured` | boolean, default false |
| `featured_order` | nullable int, ordering among featured |
| `watermark` | boolean; default comes from config when created |
| `allow_download` | boolean; default from config |
| `views_count` | unsigned int, default 0 |

"Public" everywhere means: `status = published` AND (`published_at` is null OR ≤ now) AND (no album OR album is public).

**Ordering (call):** "latest"/"oldest" sort by the existing event `date`, then `created_at` as the tie-breaker. That's the date already shown in titles and used by v1. `published_at` only controls visibility. Pages, the API and JSON-LD show `date`. Featured galleries order by `featured_order`, then `date`.

### albums (new)

`id, name, slug (unique), description, status, published_at, sort_order, timestamps` + a single-file cover via media-library (falls back to the newest gallery cover in it). One level, no nesting.

### gallery_views (new)

`gallery_id, visitor_hash (char 64), viewed_on (date)`, unique on all three. `visitor_hash = sha256(app key + ip + user agent + date)`, so it rotates daily and can't be reversed to an IP. Old rows pruned by a scheduled `my-gallery:prune-views` command (default keep 30 days); `views_count` on galleries is the durable total.

### Media

- Collections stay `cover-collection` (single) and `gallery-collection` (images + videos); existing media keeps working.
- Per-item **caption** and **alt text** stored as media-library custom properties (`caption`, `alt`). Order uses media-library `order_column`.
- Conversions: `thumb` (grid), `preview` (lightbox, e.g. max 1920px), `cover`; video gets a poster frame conversion. When watermarking is on for the gallery, public conversions are watermarked (see below).

### Existing v1 data (upgrade)

New publishable migration stubs add columns/tables. Existing galleries get a slug from their title (deduplicated), **status = published** (nothing disappears from the admin) and **`allow_download = false`** (no ZIPs of existing galleries until an admin turns it on). Public pages stay off until the site sets a path (see Public web pages), so an upgrade never makes anything public by itself. The install command publishes and offers to run them; README gets an "Upgrading from 1.x" section.

## Admin (Filament)

- **GalleryResource** (Schema API): title, slug, album select (with inline create), description, date, status + publish date, featured toggle + order, watermark toggle, allow-download toggle, cover, gallery files, YouTube links, external-link mode (kept).
- **Photos management**: a relation manager (or equivalent) on the edit page listing gallery media with thumbnail, caption, alt, and drag-to-reorder; edit caption/alt per item. (Exact UI is a builder call.)
- **List page** keeps the card grid, adds status badge (draft/scheduled/published), featured star, album name, views count, filters (album, status, featured) and sort (latest, oldest, most viewed, title).
- **Header/record actions**: "View on site" (when public routes are enabled and gallery is public), "Download ZIP" (admins can always download, including drafts).
- **AlbumResource**: name, slug, description, status/publish date, sort order, cover; table with gallery count.
- Plugin keeps its `canViewAny/canCreate/canEdit/canDelete` API for galleries and gets the same for albums (e.g. `->albums(fn ($albums) => $albums->canViewAny(...))` or flat `canViewAnyAlbums(...)` — builder call, but must be documented and consistent).
- `config/cwsps-permissions.php` gains album permissions (view/create/edit/delete album) and a `download-gallery` permission, so users-roles-permissions can manage them.
- Translations: every new string goes through the existing `my-gallery::gallery` lang file (plus an albums group).

## Uploads (all configurable, owner decision)

v1 hard-codes 10 MB per file and 20 files. In v2 every upload limit comes from `config/my-gallery.php` under `uploads` (each key also readable from `.env`):

| Key | Default | Applies to |
| --- | --- | --- |
| `image_max_file_size_kb` | 10240 | each gallery image |
| `video_max_file_size_kb` | 51200 | each gallery video (checked separately from images) |
| `cover_max_file_size_kb` | 10240 | the gallery cover and album cover |
| `max_files` | 20 | files per gallery upload field (`null` = unlimited) |
| `image_types` | `image/jpeg, image/png, image/webp, image/gif` | accepted image MIME types |
| `video_types` | `video/mp4, video/webm, video/quicktime` | accepted video MIME types (empty list = no video uploads) |
| `cover_types` | same as `image_types` | accepted cover types |
| `image_max_dimensions` | `null` | optional max width/height in px for images |
| `youtube_max_links` | `null` | optional cap on YouTube links per gallery |

Upload fields read these values; nothing is hard-coded. Image and video size limits are enforced per file type, not by one shared max.

**Effective limit.** Three limits outside the package also apply, and the smallest wins: PHP (`upload_max_filesize`, `post_max_size`), Livewire's temporary upload rule (`livewire.temporary_file_upload.rules`, 12 MB by default), and media-library's `max_file_size` (10 MB by default). The package:
- computes the effective per-file limit (smallest of package, PHP, Livewire, media-library) and shows it in each upload field's helper text, so admins see the real limit;
- ships `php artisan my-gallery:check`, which prints all four limits per file type and warns when a package value is higher than any outer limit (also reports queue driver, disks, and whether ffmpeg is available for video posters);
- documents in the README ("Allowing bigger uploads") exactly which settings to raise and where.

The package does not change PHP, Livewire or media-library settings itself.

## Public web pages

**No default URL (owner decision).** The package never claims a path on its own. Public routes are registered only when `my-gallery.public.path` is set (default `null`, read from `MY_GALLERY_PATH` in `.env`). The install command and the upgrade command ask whether to turn on public pages and which path to use, and write it to `.env`. Before registering, the package checks the path doesn't collide with an existing route and stops with a clear error if it does. Also configurable: middleware (default `['web']`), domain, and every page's path segment (`albums`, `download`). Route names (`my-gallery.index`, `my-gallery.show`, …) are stable and documented, so links never hard-code a path.

Below, `{path}` is whatever the site configured (for example `photos`).

| Route | Page |
| --- | --- |
| `GET /{path}` | Featured galleries strip, album filter, search, grid of public galleries, pagination |
| `GET /{path}/albums` | Grid of public albums |
| `GET /{path}/albums/{album:slug}` | Album page: its public galleries |
| `GET /{path}/{gallery:slug}` | Gallery page: title, date, description, photo/video grid, YouTube embeds, lightbox, download button (if allowed) |
| `GET /{path}/{gallery:slug}/download` | ZIP download (if enabled for the gallery and globally) |

Non-public galleries/albums return 404 (not 403), so drafts aren't discoverable. External-link galleries link out from the grid; their detail route redirects to the URL.

**Look and behaviour**
- Self-contained CSS and a small vanilla-JS lightbox shipped by the package (no Tailwind/Alpine/Livewire, no build step on the host). Assets are served/published with the package (builder picks: Filament asset registration is admin-only, so use `vendor:publish --tag=my-gallery-assets` and/or a route-served asset).
- Lightbox: next/prev, keyboard, swipe, fullscreen, captions, video playback, YouTube embeds, lazy-loaded images with `srcset`.
- Responsive grid; respects `prefers-color-scheme`; accessible (alt text, focus management, Esc closes).
- **Layout**: by default a minimal standalone HTML layout from the package. Config `my-gallery.public.layout` lets a site render inside its own layout (a Blade component or a layout view + section name).
- **SEO**: `<title>`, meta description, canonical URL, Open Graph/Twitter tags with the cover (watermarked if applicable), and `ImageGallery` JSON-LD.
- Views are publishable (`--tag=my-gallery-views`) for restyling.

**Blade components** (the building blocks the pages use, usable without routes):
`<x-my-gallery::gallery-grid :galleries="…" />`, `<x-my-gallery::gallery :gallery="…" />` (photos + lightbox), `<x-my-gallery::album-grid :albums="…" />`, `<x-my-gallery::featured :limit="6" />`, `<x-my-gallery::assets />` (CSS/JS tags).

## JSON API

Enabled with `my-gallery.api.enabled` (default **false**, sites opt in), prefix configurable (default `api/gallery` when enabled; the examples below use it), middleware default `['api', 'throttle:60,1']` (configurable, e.g. add `auth:sanctum`). Read-only, public content only, Laravel API Resources, standard pagination meta/links.

| Endpoint | Notes |
| --- | --- |
| `GET /api/gallery/galleries` | filters: `album`, `featured`, `search`; sort: `latest`, `oldest`, `popular`, `title`; `per_page` capped |
| `GET /api/gallery/galleries/{slug}` | gallery with media (urls for thumb/preview/original-or-watermarked, caption, alt, type, size), YouTube links (url, embed url, thumbnail), album, views_count, download url when allowed |
| `GET /api/gallery/albums` | public albums with gallery counts |
| `GET /api/gallery/albums/{slug}` | album + paginated public galleries |

Viewing a gallery through the API counts as a view (config `my-gallery.views.count_api`, default true).

## Viewer count

- Counted on the public gallery page and API detail endpoint, after the gallery resolves as public.
- One view per visitor (daily-rotating hash) per gallery per day; `insertOrIgnore` into `gallery_views`, increment `views_count` only when a row was inserted.
- Skipped for requests whose user agent matches a configurable bot pattern list.
- **Admin previews (call):** skipped when a configurable callback says the viewer is staff. Default: the request has an authenticated `web` user who `canAccessPanel()` on at least one panel that registers the plugin (works on public routes without a "current panel"). Sites override it with `my-gallery.views.exclude_using` (an invokable class). API requests have no session by default, so API views are counted unless the site adds token auth, in which case the same check applies.
- Shown in admin cards/table, available as "most viewed" sort in admin, public list (`?sort=popular`) and API.
- Counting can be disabled (`my-gallery.views.enabled`).

## ZIP download

- Global switch `my-gallery.download.enabled` (default true) and per-gallery `allow_download` (default from config, `true`).
- Streams a ZIP of the gallery's images (and videos unless `include_videos` is false) using media-library's `MediaStream`, no temp files. File name from the gallery slug.
- If the gallery is watermarked, the ZIP contains the watermarked versions, never the originals.
- Rate limited (separate limiter, configurable) and optional max total size (refuse with a clear message above it).
- **Admin download (call):** the admin "Download ZIP" action is gated by a new plugin ability `canDownload(...)` (same signature as the other `can*` methods, default `true`). With users-roles-permissions it maps to the new `download-gallery` permission. Allowed admins can download any gallery, including drafts, with original files.

## Watermarks

- Configured in `my-gallery.watermark`: `enabled` (global default for new galleries, default false), `image` (path to a PNG), `position` (one of 9 positions), `opacity`, `size` (% of width), `padding`.
- Implemented as media conversions with Spatie Image's watermark support, applied only when the gallery's `watermark` flag is on. Public pages, API and ZIP serve watermarked conversions for those galleries; admin shows originals.
- Toggling the flag or changing settings queues regeneration of that gallery's conversions (`media-library:regenerate` scoped to the gallery, or equivalent).
- **Disks (call made while designing):** two config keys, `my-gallery.disk` (originals, default `public`) and `my-gallery.conversions_disk` (default same as `disk`). To protect originals, a site sets `disk` to a private disk and `conversions_disk` to a public one. Public pages, the API and ZIPs of watermarked galleries only ever use conversion URLs. No media-streaming route is needed. When the originals disk is private, non-watermarked galleries are served from a full-size `large` conversion instead of the original. Admin downloads of originals stream through Filament (authorized), never by public URL.
- README states it plainly: with the default single public disk, originals stay reachable by direct URL. Videos and YouTube links aren't watermarked.
- **Regeneration (call):** toggling a gallery's flag queues regeneration for that gallery. Global setting changes (config file) are applied by running `php artisan my-gallery:regenerate-watermarks` (all watermarked galleries, queued). The README and the command's own output say so. The package stores a hash of the watermark settings and logs a warning plus a Filament notice when it no longer matches, so a forgotten regeneration is visible.

## Configuration summary

`config/my-gallery.php` keeps resource/page class overrides and adds: `uploads` (see Uploads), `disk`, `conversions_disk`, `public` (path — null by default, middleware, domain, segment names, layout, per_page), `api` (enabled, prefix, middleware, per_page_max), `views` (enabled, count_api, bot_patterns, prune_days), `download` (enabled, default_allow, include_videos, max_size_mb, rate_limit), `watermark` (enabled, image, position, opacity, size, padding), `album-resource` class override.

## Quality

- Tests for: upload limits per file type and the effective-limit calculation, `my-gallery:check` output, upgrade from v1 data, publish/scheduling visibility (pages, API, ZIP, album rules), slugs, view de-duplication and bot/admin exclusion, ZIP contents (watermarked vs original), watermark conversion toggling, YouTube parsing cases, admin CRUD for galleries/albums/captions, plugin access closures and users-roles-permissions gates, `php artisan optimize`.
- Run in both host apps (Filament 4 and 5); add a package-level CI workflow if practical (builder call).
- README rewritten: requirements table (2.x vs 1.x), install, upgrade from 1.x, admin usage, public pages, components, API reference, config reference, watermark caveat, screenshots.
- Release like users-roles-permissions: PRs to `main`, owner reviews, then v2.0.0 tag + release notes; Filament plugin listing updated to v4/v5 (v3 stays for 1.x).

## Left to the builder

- Exact PHP/Laravel constraint floors per Filament line.
- How the photos (caption/alt/order) editor is built in Filament.
- Plugin API naming for album permissions.
- Asset delivery mechanism for public CSS/JS.
- Lightbox implementation details (must stay dependency-free).
- Migration stub naming/order, and whether to split work into several PRs.
- Default per-page sizes, conversion sizes, bot pattern list.
