# my-gallery v2.0.0 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship `cwsps154/my-gallery` v2.0.0: Filament 4 + 5 admin, albums, featured, captions/alt, publish state, configurable uploads, public pages + Blade components, JSON API, viewer count, ZIP download and watermarks, with a safe upgrade from v1.

**Architecture:** One Laravel package. Eloquent models with a shared "public" visibility scope are the single source of truth for what pages, API and ZIPs may expose. The Filament layer (resources, relation manager, actions) and the public layer (controllers, Blade components, API resources) both sit on that model layer; small services (`ViewCounter`, `GalleryZip`, `UploadLimits`, `WatermarkSettings`, `YouTube`) hold the logic that tests target directly.

**Tech Stack:** PHP 8.2+, Laravel 11.28+/12/13, Filament `^4.0|^5.0`, `filament/spatie-laravel-media-library-plugin` `^4.0|^5.0`, spatie/laravel-medialibrary 11, spatie/image (watermarks), spatie/laravel-package-tools, Pest + Orchestra Testbench `^9.0|^10.0|^11.0` (setup copied from `filamentphp/plugin-skeleton` `tests/TestCase.php`).

**Spec:** `docs/superpowers/specs/2026-12-12-my-gallery-v2-design.md` (in `~/OtherProjects/Laravel`). Read it before starting; this plan does not repeat its tables.

## Global Constraints

- Work in a clone at `~/OtherProjects/Laravel/my-gallery`. The owner's CLAUDE.md applies: never commit on `main`; **ask the owner for the ticket/branch name before the first commit**; no `Co-Authored-By: Claude` lines; show the PR link after every push; nothing is merged or released without the owner's OK.
- No local PHP. Run everything in Docker: `docker run --rm -v "$PWD:/app" -w /app common-laravel-php83 <cmd>` (abbreviated below as `dr <cmd>`). Composer: `dr composer ...`.
- Before branching, create branch `1.x` from tag `v1.0.0` and push it (Filament 3 line, no features).
- `composer.json` v2: `"php": "^8.2"`, `"filament/filament": "^4.0|^5.0"`, `"filament/spatie-laravel-media-library-plugin": "^4.0|^5.0"`, drop `joshembling/image-optimizer`. Laravel floor = whatever Filament 4 requires (11.28); confirm with `dr composer why-not laravel/framework 11.0` and record it in README.
- The package must work with **and without** `cwsps154/users-roles-permissions` installed.
- "Public" = `status = published` AND (`published_at` null OR ≤ now) AND (no album OR album public). Non-public → **404**, never 403.
- Public routes register **only** when `my-gallery.public.path` is non-empty (env `MY_GALLERY_PATH`, default `null`). API registers only when `my-gallery.api.enabled` (default `false`).
- Public pages ship self-contained CSS + vanilla JS. No Tailwind, Alpine, Livewire or build step on the host site.
- Never store raw IPs. `visitor_hash = hash('sha256', app key . ip . user_agent . date('Y-m-d'))`.
- Upgrading v1 data: existing galleries → slug from title, `status = published`, `allow_download = false`. Nothing becomes public without a configured path.
- Every user-facing string goes through translation files (`my-gallery::gallery`, new `my-gallery::albums`).
- Verify in both host apps at the end: `~/OtherProjects/Laravel/CommonLaravel` (Laravel 12 + Filament 4) and `~/OtherProjects/Laravel/CommonLaravelFilament5` (Laravel 13 + Filament 5), each with users-roles-permissions. Before running host tests: `php artisan optimize:clear` (the host TestCase fails on cached config).

## Review Focus

1. **Search combined with filters leaking drafts.** A search like `?search=a` plus `album=` must never return drafts or other albums' galleries (v1's `where…orWhereLike` pattern escapes constraints). Test owned by Task 5 (`scopeSearch`) and exercised again in Tasks 9 and 10.
2. **Titles that slug to nothing or collide** (Malayalam/emoji-only titles, two galleries titled "Onam"). Expect a fallback slug (`gallery-{id}` / `album-{id}`) and `-2`, `-3` suffixes. Task 5.
3. **Galleries with no files or external-link galleries** on the public page, API and ZIP. Expect: listed normally, external detail route redirects, ZIP of an empty gallery returns 404 with no zero-byte file. Tasks 9, 10, 12.
4. **Album visibility overriding gallery visibility.** A published gallery inside a draft or scheduled album is hidden everywhere (pages, API, ZIP, featured strip, sitemap of links). Task 5 scope test, re-checked in Tasks 9 and 10.
5. **Malformed media input**: a YouTube URL without host/query, a video upload when `video_types` is empty, a file above the effective limit. Expect validation errors, never exceptions. Tasks 3 and 4.

---

## File Structure

```
src/
  MyGalleryServiceProvider.php            (modify) config, routes, commands, migrations, assets, views
  MyGalleryPlugin.php                     (modify) resources + can* abilities incl. albums & download
  Enums/PublishStatus.php                 Draft|Published, label(), color()
  Concerns/HasUniqueSlug.php              slug generation for Gallery + Album
  Concerns/HasPublicVisibility.php        scopePublic(), isPublic()
  Models/Gallery.php  Album.php  GalleryView.php  YouTubeLink.php
  Support/YouTube.php                     videoId(), embedUrl(), thumbnailUrl(), isValid()
  Support/UploadLimits.php                per-type package + outer limits, effective()
  Support/WatermarkSettings.php           from config, fingerprint(), isStale()
  Support/Routes.php                      registerPublic(), registerApi(), collision check
  Services/ViewCounter.php                record(Gallery, Request): bool
  Services/StaffViewerCheck.php           default views.exclude_using
  Services/GalleryZip.php                 stream(Gallery, bool $originals): StreamedResponse
  Filament/Resources/GalleryResource.php (+ Pages/, RelationManagers/MediaRelationManager.php)
  Filament/Resources/AlbumResource.php    (+ Pages/)
  Filament/Actions/DownloadGalleryZipAction.php
  Filament/Forms/UploadFields.php         builds the three upload fields from UploadLimits
  Http/Controllers/Web/{GalleryIndex,GalleryShow,GalleryDownload,AlbumIndex,AlbumShow}Controller.php
  Http/Controllers/Api/{GalleryController,AlbumController}.php
  Http/Resources/{GalleryData,GalleryMediaData,AlbumData,YouTubeLinkData}.php
  Jobs/RegenerateGalleryConversions.php
  Console/{UpgradeCommand,CheckCommand,RegenerateWatermarksCommand,PruneViewsCommand}.php
routes/web.php  routes/api.php
resources/views/public/{layout,index,show,albums,album}.blade.php
resources/views/components/{gallery-grid,gallery,album-grid,featured,assets,seo}.blade.php
resources/dist/my-gallery.css  resources/dist/my-gallery.js  resources/dist/placeholder.webp
resources/lang/en/{gallery,albums}.php
database/migrations/*.php.stub            (existing 2 + 3 new, listed in Task 5)
tests/TestCase.php  tests/Pest.php  tests/Feature/**  tests/Unit/**
workbench/                                 test panel provider + User model
.github/workflows/tests.yml
```

Delete: `src/Jobs/SaveGalleryImagesJob.php`.

PR split (one branch each, stacked, merge commits): **PR 1** Tasks 1–4 (compat + fixes + uploads), **PR 2** Tasks 5–8 (data + admin), **PR 3** Tasks 9–10 (public pages + API), **PR 4** Tasks 11–13 (views, ZIP, watermarks), **PR 5** Task 14 (docs + release prep).

---

### Task 1: Test harness, composer constraints, CI

**Files:**
- Modify: `composer.json`
- Create: `tests/TestCase.php`, `tests/Pest.php`, `tests/Feature/BootTest.php`, `workbench/app/Providers/TestPanelProvider.php`, `workbench/app/Models/User.php`, `phpunit.xml.dist`, `.github/workflows/tests.yml`

**Interfaces:**
- Produces: `Tests\TestCase` (Testbench + Filament providers per plugin-skeleton, plus `MediaLibraryServiceProvider`, `MyGalleryServiceProvider`, `TestPanelProvider`); panel id `admin`, path `admin`, with `MyGalleryPlugin::make()`; helper `actingAsAdmin(): User` in `tests/Pest.php`.

- [ ] **Step 1:** Create branch `1.x` from `v1.0.0`, push; then create the PR 1 branch (name from owner).
- [ ] **Step 2:** Update `composer.json` per Global Constraints; add dev deps from plugin-skeleton (`orchestra/testbench ^9.0|^10.0|^11.0`, `pestphp/pest ^3.7|^4.0`, `pestphp/pest-plugin-laravel`, `pestphp/pest-plugin-livewire`, `laravel/pint`). Run `dr composer update`. Expected: resolves with Filament 5.
- [ ] **Step 3: Write failing tests** in `tests/Feature/BootTest.php`:

```php
it('boots the package and registers the gallery resource on the admin panel', function () {
    expect(filament()->getPanel('admin')->hasPlugin('my-gallery'))->toBeTrue()
        ->and(filament()->getPanel('admin')->getResources())
        ->toContain(\CWSPS154\MyGallery\Filament\Resources\GalleryResource::class);
});

it('caches config, routes and views without errors', function () {
    expect(Artisan::call('optimize'))->toBe(0);
    Artisan::call('optimize:clear');
});
```

- [ ] **Step 4:** Run `dr vendor/bin/pest tests/Feature/BootTest.php`. Expected: FAIL (Filament 3 classes, e.g. `Filament\Forms\Form` not found).
- [ ] **Step 5:** Add `tests.yml`: matrix `php: [8.2, 8.3, 8.4]` × `filament: ['^4.0', '^5.0']` (exclude combos composer can't resolve), `composer require "filament/filament:${{ matrix.filament }}" -W`, then `vendor/bin/pest`. Commit with Steps 1–5 once Task 2 makes Step 3 pass (commit together with Task 2).

### Task 2: Port the admin to Filament 4/5 and fix uploads

**Files:**
- Modify: `src/Filament/Resources/GalleryResource.php`, `src/Filament/Resources/GalleryResource/Pages/*.php`, `src/MyGalleryPlugin.php`, `resources/views/filament/pages/list-galleries.blade.php`, `src/Models/Gallery.php`
- Delete: `src/Jobs/SaveGalleryImagesJob.php`
- Test: `tests/Feature/Admin/GalleryCrudTest.php`

**Interfaces:**
- Produces: `GalleryResource::form(Schema $schema): Schema`; plugin `checkAccess(string $method, ?Model $record = null): bool` that returns `false` when the current panel lacks the plugin.

- [ ] **Step 1: Write failing tests:**

```php
it('creates a gallery with cover and files stored by media-library, not a job', function () {
    Queue::fake(); Storage::fake('public'); actingAsAdmin();
    livewire(CreateGallery::class)->fillForm([
        'title' => 'Onam 2026', 'date' => '2026-09-05',
        'media' => [UploadedFile::fake()->image('cover.jpg')],
        'items.media' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
    ])->call('create')->assertHasNoFormErrors();
    $g = Gallery::sole();
    expect($g->getMedia('cover-collection'))->toHaveCount(1)
        ->and($g->getMedia('gallery-collection'))->toHaveCount(2);
});
it('edits and deletes a gallery'); // fill title → assert updated; DeleteAction → assert missing
it('lists galleries on the card page and searches by title');
it('denies the resource when canViewAny is false', fn () => /* plugin closure returns false → 403 on index */);
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Port: `Form`→`Schema`; `Forms\Get/Set`→`Filament\Schemas\Components\Utilities\Get/Set`; `Section`, `Group`→`Filament\Schemas\Components\*`; `Split`→`Flex`; `$navigationIcon` typed `string|BackedEnum|null`; `ListGalleries::$view` becomes non-static `protected string $view`; `$cluster` typed per Filament 4. Remove `saveUploadedFileUsing` closures, `optimize('webp')` and the job. Media conversions use `->nonQueued()` only for `thumb`; others queued.
- [ ] **Step 4:** Run Task 1 + Task 2 tests. Expected: PASS on Filament 5; then `dr composer require filament/filament:^4.0 -W` and rerun. Expected: PASS. Restore lock.
- [ ] **Step 5:** Commit `feat!: support Filament 4 and 5` (with Task 1 files).

### Task 3: YouTube helper and v1 bug fixes

**Files:**
- Create: `src/Support/YouTube.php`, `resources/dist/placeholder.webp`
- Modify: `src/Models/Gallery.php`, `src/MyGalleryServiceProvider.php`, `README.md` (typo only), `src/Filament/Resources/GalleryResource.php`
- Test: `tests/Unit/YouTubeTest.php`, `tests/Feature/MediaConversionsTest.php`

**Interfaces:**
- Produces: `YouTube::videoId(string $url): ?string`, `YouTube::embedUrl(string $url): ?string`, `YouTube::thumbnailUrl(string $url): ?string`, `YouTube::isValid(string $url): bool`. `Gallery::convertToEmbedUrl()` / `getYouTubeThumbnail()` stay as deprecated wrappers.

- [ ] **Step 1: Write failing tests:**

```php
it('extracts video ids', function (string $url, ?string $id) {
    expect(YouTube::videoId($url))->toBe($id);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://m.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/watch', null],
    ['https://vimeo.com/123', null],
    ['not a url', null],
]);
it('rejects an invalid YouTube link in the admin form'); // fillForm youtubeVideos url 'https://youtube.com/watch' → assertHasFormErrors
it('registers distinct image and video conversions and a local fallback'); // conversion names: thumb, preview, cover, video-poster; fallback url ends with placeholder.webp
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement `YouTube` (11-char id regex `[A-Za-z0-9_-]{11}`; hosts `youtube.com`, `www.`, `m.`, `youtu.be`). Fix: fallback uses published `vendor/my-gallery/placeholder.webp`; conversions `thumb`(384×384 crop webp), `preview`(max 1920 webp), `cover`(384×384), `video-poster`(frame at 1s, `gallery-collection` videos only); install command stars `CWSPS154/my-gallery`; README `PanelProvider`; `checkAccess` fails closed.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `fix: YouTube parsing, media conversions and small v1 bugs`.

### Task 4: Configurable uploads, effective limit, `my-gallery:check`

**Files:**
- Create: `src/Support/UploadLimits.php`, `src/Filament/Forms/UploadFields.php`, `src/Console/CheckCommand.php`
- Modify: `config/my-gallery.php`, `GalleryResource.php`
- Test: `tests/Unit/UploadLimitsTest.php`, `tests/Feature/Admin/UploadValidationTest.php`, `tests/Feature/CheckCommandTest.php`

**Interfaces:**
- Produces: `UploadLimits::for(string $type): array{package:int,php:int,livewire:int,medialibrary:int,effective:int}` (KB; `$type` ∈ `image|video|cover`); `UploadLimits::types(string $type): array<string>`; `UploadFields::galleryFiles(): SpatieMediaLibraryFileUpload`, `::cover(string $collection = 'cover-collection'): SpatieMediaLibraryFileUpload`.
- Config keys exactly as the spec's Uploads table, each with an env var `MY_GALLERY_<KEY_UPPER>`.

- [ ] **Step 1: Write failing tests:**

```php
it('takes the smallest of package, php, livewire and media-library limits', function () {
    config(['my-gallery.uploads.video_max_file_size_kb' => 51200,
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:12288'],
            'media-library.max_file_size' => 1024 * 1024 * 100]);
    UploadLimits::fakePhpIni(['upload_max_filesize' => '64M', 'post_max_size' => '64M']);
    expect(UploadLimits::for('video'))->toMatchArray(['package' => 51200, 'livewire' => 12288, 'effective' => 12288]);
});
it('rejects a video when video_types is empty');            // assertHasFormErrors(['items.media'])
it('rejects an image over image_max_file_size_kb but accepts a video under video_max_file_size_kb');
it('shows the effective limit in the helper text');          // assertSee('12 MB')
it('warns from my-gallery:check when a package limit exceeds an outer limit'); // expectsOutputToContain('higher than Livewire')
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. Per-type size check: the gallery field accepts `image_types ∪ video_types`, `maxSize` = largest effective of the two, plus a custom rule that applies the image or video limit by MIME. `fakePhpIni()` is a test seam (static override). `CheckCommand` prints a table per type plus queue driver, disks, `ffmpeg` presence (`Process::run('ffmpeg -version')`).
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat: configurable upload limits and my-gallery:check`. Push; open **PR 1** to `main` with test evidence; show the PR link.

### Task 5: v2 data model, slugs, visibility, upgrade path

**Files:**
- Create: `src/Enums/PublishStatus.php`, `src/Concerns/HasUniqueSlug.php`, `src/Concerns/HasPublicVisibility.php`, `src/Models/Album.php`, `src/Models/GalleryView.php`, `src/Console/UpgradeCommand.php`, `database/migrations/create_albums_table.php.stub`, `database/migrations/upgrade_galleries_table_for_v2.php.stub`, `database/migrations/create_gallery_views_table.php.stub`, `database/factories/{GalleryFactory,AlbumFactory}.php`
- Modify: `src/Models/Gallery.php`, `src/MyGalleryServiceProvider.php` (migration list + install flow)
- Test: `tests/Feature/Models/VisibilityTest.php`, `tests/Feature/Models/SlugTest.php`, `tests/Feature/UpgradeTest.php`

**Interfaces:**
- Produces: `Gallery::scopePublic(Builder)`, `Gallery::scopeSearch(Builder, ?string)` (grouped), `Gallery::scopeSorted(Builder, string $sort)` (`latest|oldest|popular|title`; latest = `date desc, created_at desc`), `Gallery::scopeFeatured(Builder)` (`featured_order asc, date desc`), `isPublic(): bool`; same visibility on `Album`; `Gallery::album(): BelongsTo`, `Album::galleries(): HasMany`; casts `status => PublishStatus`, `published_at => datetime`.
- Columns exactly as the spec's data model; `gallery_views` unique (`gallery_id`,`visitor_hash`,`viewed_on`).

- [ ] **Step 1: Write failing tests:**

```php
it('treats draft, scheduled and album-hidden galleries as not public', function () {
    $draftAlbum = Album::factory()->draft()->create();
    $visible = Gallery::factory()->published()->create();
    Gallery::factory()->draft()->create();
    Gallery::factory()->published()->create(['published_at' => now()->addDay()]);
    Gallery::factory()->published()->for($draftAlbum)->create();
    expect(Gallery::public()->pluck('id')->all())->toBe([$visible->id]);
});
it('keeps drafts out when search and album filters are combined', function () {
    $a = Album::factory()->published()->create();
    Gallery::factory()->draft()->for($a)->create(['title' => 'Alpha']);
    $ok = Gallery::factory()->published()->for($a)->create(['title' => 'Alpha 2']);
    expect(Gallery::public()->where('album_id', $a->id)->search('Alpha')->pluck('id')->all())->toBe([$ok->id]);
});
it('makes unique slugs with suffixes and a fallback for unsluggable titles', function () {
    expect(Gallery::factory()->create(['title' => 'Onam'])->slug)->toBe('onam')
        ->and(Gallery::factory()->create(['title' => 'Onam'])->slug)->toBe('onam-2')
        ->and(($g = Gallery::factory()->create(['title' => 'ഓണം']))->slug)->toBe("gallery-{$g->id}");
});
it('upgrades v1 rows: slug, published, downloads off, nothing public without a path', function () {
    // run v1 stubs, insert two v1 rows, run v2 stubs
    expect(Gallery::pluck('status')->unique()->all())->toBe([PublishStatus::Published])
        ->and(Gallery::where('allow_download', true)->count())->toBe(0)
        ->and(Route::has('my-gallery.index'))->toBeFalse();
});
it('asks for a public path in my-gallery:upgrade and writes MY_GALLERY_PATH to .env');
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. Slug: `Str::slug($title)`; empty → `{type}-{id}` (set in `created` event); collision → `-2`, `-3`…; editing title doesn't change an existing slug. Upgrade migration backfills in chunks. `UpgradeCommand` (`my-gallery:upgrade`): publishes new stubs, offers to migrate, asks "Turn on public gallery pages?" and path (suggest `gallery`), validates via `Routes::collides(string $path): bool` (Task 9 owns the full class; add the method here), writes `.env`. The install command (`my-gallery:install`) runs the same path question after migrations, so new and upgraded installs behave the same.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat: v2 data model, slugs, publish state and upgrade path`.

### Task 6: Albums admin

**Files:**
- Create: `src/Filament/Resources/AlbumResource.php`, `.../AlbumResource/Pages/{ListAlbums,CreateAlbum,EditAlbum}.php`, `resources/lang/en/albums.php`
- Modify: `src/MyGalleryPlugin.php`, `config/my-gallery.php` (`album-resource`, `album-resource-pages`)
- Test: `tests/Feature/Admin/AlbumCrudTest.php`

**Interfaces:**
- Produces: plugin methods `canViewAnyAlbums|canCreateAlbums|canEditAlbums|canDeleteAlbums(bool|Closure|string $ability = true, $arguments = null): static` with matching getters, same semantics as the gallery `can*` methods.

- [ ] **Step 1: Write failing tests:** create album (name → slug, status, publish date, sort order, cover upload); table shows gallery count; delete album sets its galleries' `album_id` null; `canViewAnyAlbums(false)` hides the resource.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement with Schema API; navigation group = gallery group; album cover collection `album-cover` (single file, `UploadFields::cover('album-cover')`). `Album::coverUrl(string $size = 'cover'): string` falls back to the newest public gallery's cover, then the placeholder (add a test: album without cover returns its newest gallery's cover URL).
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat: albums`.

### Task 7: Gallery admin fields, list page, captions/alt/order

**Files:**
- Create: `src/Filament/Resources/GalleryResource/RelationManagers/MediaRelationManager.php`
- Modify: `GalleryResource.php`, `Pages/ListGalleries.php`, `list-galleries.blade.php`, `resources/lang/en/gallery.php`
- Test: `tests/Feature/Admin/GalleryFieldsTest.php`, `tests/Feature/Admin/MediaRelationManagerTest.php`

**Interfaces:**
- Consumes: Task 5 scopes and columns; Task 4 `UploadFields`.
- Produces: media custom properties `caption` and `alt` (strings, nullable); order via media `order_column`.

- [ ] **Step 1: Write failing tests:**

```php
it('saves album, description, status, publish date, featured, watermark and download flags');
it('defaults watermark and allow_download from config on create'); // config true → fields default true
it('filters the list by album, status and featured and sorts by most viewed');
it('shows draft / scheduled / published badges and the views count on cards');
it('edits caption and alt per media item and reorders', function () {
    // MediaRelationManager: edit action sets custom properties; reorder updates order_column
    expect($media->fresh()->getCustomProperty('caption'))->toBe('Pookalam');
});
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. Relation manager over `media` relation filtered to `gallery-collection`, columns thumbnail/caption/alt/type, edit action with caption + alt, `->reorderable('order_column')`. List page keeps cards; filters + sort live as Livewire properties; card shows badge, star, album, `views_count`.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat: gallery publishing fields, list filters and per-photo captions`.

### Task 8: Permissions config and download ability

**Files:**
- Modify: `config/cwsps-permissions.php`, `src/Models/Album.php` (permission constants), `src/MyGalleryPlugin.php`, `README.md` (usage snippet)
- Test: `tests/Feature/PermissionsConfigTest.php`, `tests/Feature/Admin/AccessAbilitiesTest.php`

**Interfaces:**
- Produces: constants `Album::ALBUM|VIEW_ALBUM|CREATE_ALBUM|EDIT_ALBUM|DELETE_ALBUM`, `Gallery::DOWNLOAD_GALLERY = 'download-gallery'`; plugin `canDownload(bool|Closure|string $ability = true, $arguments = null): static`, `getCanDownload(): array|bool`; `GalleryResource::canDownload(?Model $record = null): bool`.

- [ ] **Step 1: Write failing tests:** permissions config lists the album tree and `download-gallery` with album routes (`resources.albums.index|create|edit`); `canDownload(fn () => false)` → `GalleryResource::canDownload()` false; `canDownload('have-access', Gallery::DOWNLOAD_GALLERY)` calls `Gate::allows` with those arguments (`Gate::define` stub in test).
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run full suite. Expected: PASS.
- [ ] **Step 5:** Commit `feat: album and download permissions`. Push; open **PR 2** (base: PR 1 branch); show link.

### Task 9: Public routes, pages, components, lightbox, SEO

**Files:**
- Create: `src/Support/Routes.php`, `routes/web.php`, `src/Http/Controllers/Web/*.php` (5), `resources/views/public/*.blade.php` (5), `resources/views/components/*.blade.php` (6), `resources/dist/my-gallery.css`, `resources/dist/my-gallery.js`
- Modify: `src/MyGalleryServiceProvider.php`, `config/my-gallery.php` (`public` block)
- Test: `tests/Feature/Web/RoutingTest.php`, `tests/Feature/Web/PagesTest.php`, `tests/Feature/Web/SeoTest.php`

**Interfaces:**
- Consumes: Task 5 scopes; Task 7 caption/alt.
- Produces: route names `my-gallery.index`, `my-gallery.albums`, `my-gallery.album`, `my-gallery.show`, `my-gallery.download` (controller added in Task 12; route registered here only when downloads enabled); `Routes::registerPublic(): void`, `Routes::collides(string $path): bool`; components `x-my-gallery::gallery-grid`, `::gallery`, `::album-grid`, `::featured`, `::assets`, `::seo`; config `public.path|middleware|domain|segments.albums|segments.download|layout|per_page`.

- [ ] **Step 1: Write failing tests:**

```php
it('registers no public routes when path is null', fn () => expect(Route::has('my-gallery.index'))->toBeFalse());
it('registers routes under the configured path', function () {
    config(['my-gallery.public.path' => 'photos']); Routes::registerPublic();
    expect(route('my-gallery.index', absolute: false))->toBe('/photos');
});
it('refuses a path that collides with an existing route', function () {
    Route::get('photos', fn () => 'x'); config(['my-gallery.public.path' => 'photos']);
    expect(fn () => Routes::registerPublic())->toThrow(\RuntimeException::class, 'photos');
});
it('lists only public galleries with featured first, search and album filter');
it('returns 404 for draft, scheduled and album-hidden galleries and albums');
it('redirects external-link galleries to their url');
it('renders captions, alt text, YouTube embeds and the lightbox markup');
it('outputs title, description, canonical, og:image and ImageGallery JSON-LD');
it('renders inside the site layout when public.layout is set');
it('ships no Tailwind/Alpine dependency', fn () => expect(file_get_contents(__DIR__.'/../../../resources/dist/my-gallery.js'))->not->toContain('Alpine'));
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3a:** Add a "View on site" header action on `EditGallery` and a card action on the list, visible only when `Route::has('my-gallery.show')` and the gallery `isPublic()` (test: hidden for drafts and when no path is set; URL equals `route('my-gallery.show', $gallery)`).
- [ ] **Step 3:** Implement. Register routes in the provider's `packageBooted()` after app routes (`$this->app->booted(...)`) so `collides()` sees host routes. Assets: `vendor:publish --tag=my-gallery-assets` copies `resources/dist` to `public/vendor/my-gallery`; `x-my-gallery::assets` emits `<link>`/`<script defer>` with `filemtime` version. Lightbox: dialog element, prev/next, Esc, arrow keys, swipe (pointer events), fullscreen API, `<video controls>`, YouTube iframe on open; images `loading="lazy"` with `srcset` from `thumb`/`preview`. Layout: `public.layout` null → package layout; string component name → `<x-dynamic-component>`; `['view' => …, 'section' => …]` → `@extends`.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat: public gallery pages and Blade components`.

### Task 10: JSON API

**Files:**
- Create: `routes/api.php`, `src/Http/Controllers/Api/{GalleryController,AlbumController}.php`, `src/Http/Resources/{GalleryData,GalleryMediaData,AlbumData,YouTubeLinkData}.php`
- Modify: `src/Support/Routes.php` (`registerApi()`), `config/my-gallery.php` (`api` block)
- Test: `tests/Feature/Api/GalleryApiTest.php`, `tests/Feature/Api/AlbumApiTest.php`

**Interfaces:**
- Consumes: Task 5 scopes, Task 3 `YouTube`, Task 13 `WatermarkSettings` (URL choice: watermarked conversion when the gallery is watermarked — until Task 13 lands, always `preview`).
- Produces: endpoints and fields exactly as the spec's API table; `per_page` capped at `api.per_page_max` (default 50).

- [ ] **Step 1: Write failing tests:**

```php
it('is off by default', fn () => $this->getJson('/api/gallery/galleries')->assertNotFound());
it('lists public galleries with filters and sorts', function () {
    enableApi();
    $this->getJson('/api/gallery/galleries?featured=1&sort=popular&per_page=500')
        ->assertOk()->assertJsonPath('meta.per_page', 50)->assertJsonCount(…, 'data');
});
it('shows a gallery with media urls, caption, alt, youtube embed and download url only when allowed');
it('404s for non-public galleries and albums');
it('applies configured middleware such as throttle');
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement with API Resources; pagination via `->paginate()->withQueryString()`.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat: read-only JSON API`. Push; open **PR 3**; show link.

### Task 11: Viewer count

**Files:**
- Create: `src/Services/ViewCounter.php`, `src/Services/StaffViewerCheck.php`, `src/Console/PruneViewsCommand.php`
- Modify: `GalleryShowController`, `Api\GalleryController@show`, `config/my-gallery.php` (`views` block), provider (schedule prune daily)
- Test: `tests/Feature/ViewCounterTest.php`

**Interfaces:**
- Produces: `ViewCounter::record(Gallery $gallery, Request $request): bool` (true when counted); `views.exclude_using` = invokable class `(Request $request): bool`, default `StaffViewerCheck`; `my-gallery:prune-views {--days=}`.

- [ ] **Step 1: Write failing tests:**

```php
it('counts one view per visitor per gallery per day', function () {
    $g = Gallery::factory()->published()->create();
    $this->get(route('my-gallery.show', $g))->assertOk();
    $this->get(route('my-gallery.show', $g))->assertOk();
    expect($g->fresh()->views_count)->toBe(1);
    $this->travel(1)->day(); $this->get(route('my-gallery.show', $g));
    expect($g->fresh()->views_count)->toBe(2);
});
it('does not count bots', fn () => /* User-Agent Googlebot → 0 */);
it('does not count panel users previewing'); // actingAs user with canAccessPanel true → 0
it('counts API show unless views.count_api is false');
it('stores no raw ip', fn () => expect(GalleryView::first()->visitor_hash)->toHaveLength(64)->not->toContain('127.0.0.1'));
it('prunes view rows older than prune_days but keeps views_count');
it('does nothing when views.enabled is false');
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement: `insertOrIgnore` then `increment('views_count')` only if a row was inserted; bot regex from `views.bot_patterns` (default list: `bot|crawl|spider|slurp|facebookexternalhit|preview`). `StaffViewerCheck`: `web` guard user implements `FilamentUser` and `canAccessPanel($panel)` is true for any panel with the plugin.
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat: viewer count`.

### Task 12: ZIP download

**Files:**
- Create: `src/Services/GalleryZip.php`, `src/Http/Controllers/Web/GalleryDownloadController.php`, `src/Filament/Actions/DownloadGalleryZipAction.php`
- Modify: `EditGallery.php` (header action), `ListGalleries` card actions, `config/my-gallery.php` (`download` block), `Routes.php` (rate limiter `my-gallery-download`)
- Test: `tests/Feature/DownloadTest.php`

**Interfaces:**
- Consumes: Task 8 `GalleryResource::canDownload()`; Task 13 watermark choice (`GalleryZip` takes `bool $originals`; public = `false` → watermarked conversion when gallery is watermarked, else original or `large` when originals disk is private).
- Produces: `GalleryZip::stream(Gallery $gallery, bool $originals): StreamedResponse`; `GalleryZip::totalSize(Gallery $gallery, bool $originals): int`.

- [ ] **Step 1: Write failing tests:** public download streams a zip named `{slug}.zip` with N entries; 404 when gallery not public, `allow_download` false, `download.enabled` false, or gallery has no files; videos excluded when `include_videos` false; refused with a message above `max_size_mb`; rate limited (`download.rate_limit`, e.g. `10,1`); admin action downloads a draft gallery's originals and is hidden when `canDownload` is false.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement with `Spatie\MediaLibrary\Support\MediaStream::create("{$slug}.zip")->addMedia(...)`; for conversions, add each conversion path as a zip entry (custom `MediaStream` subclass or `ZipStream` directly — pick one, note it in the PR).
- [ ] **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** Commit `feat: ZIP downloads`.

### Task 13: Watermarks and disks

**Files:**
- Create: `src/Support/WatermarkSettings.php`, `src/Jobs/RegenerateGalleryConversions.php`, `src/Console/RegenerateWatermarksCommand.php`
- Modify: `src/Models/Gallery.php` (conversions + `saved` hook), `config/my-gallery.php` (`disk`, `conversions_disk`, `watermark`), `GalleryResource` (stale-settings notice), Web/API/ZIP URL selection
- Test: `tests/Feature/WatermarkTest.php`

**Interfaces:**
- Produces: `WatermarkSettings::fromConfig(): self`, `->fingerprint(): string`, `WatermarkSettings::isStale(): bool` (compares to fingerprint stored in cache key `my-gallery.watermark.fingerprint`, written by the regenerate command); conversions `thumb-wm`, `preview-wm`, `cover-wm` (only when gallery `watermark` is true), `large` (only when `disk` is non-public); `Gallery::publicUrl(Media $media, string $size): string` (`thumb|preview|cover|full`) used by Web, API and ZIP.

- [ ] **Step 1: Write failing tests:**

```php
it('serves watermarked conversions on public pages, API and ZIP for watermarked galleries only');
it('never exposes original urls when the originals disk is private'); // disk=local, conversions_disk=public → full uses 'large'
it('queues regeneration for one gallery when its watermark flag changes', function () {
    Queue::fake(); $g->update(['watermark' => true]);
    Queue::assertPushed(RegenerateGalleryConversions::class, fn ($j) => $j->galleryId === $g->id);
});
it('regenerates all watermarked galleries from the command and stores the fingerprint');
it('reports stale settings after the config changes', function () {
    Artisan::call('my-gallery:regenerate-watermarks');
    config(['my-gallery.watermark.opacity' => 30]);
    expect(WatermarkSettings::isStale())->toBeTrue();
});
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement with Spatie Image `->watermark(path, position, paddingX, paddingY, width, widthUnit, height, heightUnit, fit, alpha)` from config (position: one of 9 `AlignPosition` values; size as % width). Media collections use `->useDisk(config('my-gallery.disk'))` and conversions `->storeConversionsOnDisk(config('my-gallery.conversions_disk'))`. Stale notice: Filament persistent notification on the gallery list for users who can edit.
- [ ] **Step 4:** Run full suite on Filament 5 and Filament 4. Expected: PASS.
- [ ] **Step 5:** Commit `feat: watermarks and separate conversions disk`. Push; open **PR 4**; show link.

### Task 14: Docs, host-app verification, release prep

**Files:**
- Modify: `README.md`, `composer.json` (keywords), `resources/lang/en/*.php`
- Create: `CHANGELOG.md`, `SECURITY.md` (same shape as users-roles-permissions'), screenshots under `screenshots/` (rename from `screenshorts/`)
- Host apps: `~/OtherProjects/Laravel/CommonLaravel*/` (composer path repo to the clone, `tests/Feature/MyGallery*Test.php`)

- [ ] **Step 1:** README per spec "Quality": requirements table (2.x: PHP 8.2+, Laravel 11.28+–13, Filament 4/5; 1.x: Filament 3), install, upgrade from 1.x (`my-gallery:upgrade`), admin usage incl. users-roles-permissions snippet, public pages + path setup, components, API reference, config reference, "Allowing bigger uploads", watermark disk caveat, screenshots.
- [ ] **Step 2:** In both host apps add a path repository to the clone, `composer require cwsps154/my-gallery:@dev -W`, run `my-gallery:install`, set `MY_GALLERY_PATH=photos`, and add host feature tests: admin create/edit gallery with users-roles-permissions gates, `/photos` shows the gallery, draft 404s, API off by default, `php artisan optimize` passes. Run `dr php artisan optimize:clear && dr php artisan test` in each. Expected: all pass, no regressions in existing host tests.
- [ ] **Step 3:** Manual check in the running host containers (ports 8004/8005): upload, caption, publish, view on site, lightbox, ZIP, watermark toggle. Record results in the PR.
- [ ] **Step 4:** Commit `docs: v2 README, changelog and security policy`. Push; open **PR 5**; show link.
- [ ] **Step 5:** Stop. Ask the owner to review PRs 1–5. Only after their OK: merge in order, tag `v2.0.0`, publish release notes, confirm Packagist, update the Filament plugin listing (versions v3 stays for 1.x, add v4/v5; docs URL = main README).

---

## Self-review notes

- Spec coverage: compatibility (T1–2), bugs 1–10 (T2–3; bug 9 = T1 optimize test), uploads (T4), data/upgrade (T5), albums (T6), admin fields/captions/list (T7), permissions + canDownload (T8), public pages/components/SEO/no default path/collision (T9), API (T10), views incl. staff/bots/prune (T11), ZIP (T12), watermarks/disks/regeneration/fingerprint (T13), README/tests/release (T14).
- Cross-task names checked: `GalleryResource::canDownload()`, `Gallery::publicUrl()`, `Routes::collides()`, `ViewCounter::record()`, `GalleryZip::stream()`, `WatermarkSettings::isStale()`.
