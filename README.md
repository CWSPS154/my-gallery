
# MyGallery

Filament package for gallery

## Installation

Install Using Composer

```shell
composer require cwsps154/my-gallery
```
Run
```shell
php artisan my-gallery:install
php artisan filament:assets
```

## Usage/Examples

Add this into your Filament `PanelProvider` class `panel()`
```php
use CWSPS154\UsersRolesPermissions\MyGalleryPlugin;

$panel->plugins([MyGalleryPlugin::make()]);
```

You can limit the access to the resources
```php
use CWSPS154\UsersRolesPermissions\MyGalleryPlugin;

MyGalleryPlugin::make()
    ->canViewAny(function () {
        return true;
    })
    ->canCreate(function () {
        return true;
    })
    ->canEdit(function () {
        return true;
    })
    ->canDelete(function () {
        return true;
    })
```
If you are using `cwsps154/users-roles-permissions` plugin you can use like this

```php
use CWSPS154\MyGallery\Models\Gallery;
use CWSPS154\UsersRolesPermissions\MyGalleryPlugin;
use CWSPS154\UsersRolesPermissions\UsersRolesPermissionsServiceProvider;

MyGalleryPlugin::make()
    ->canViewAny(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Gallery::VIEW_GALLERY)
    ->canCreate(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Gallery::CREATE_GALLERY)
    ->canEdit(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Gallery::EDIT_GALLERY)
    ->canDelete(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Gallery::DELETE_GALLERY),
```

Abilities are evaluated lazily on every check (so `auth()->user()` is available inside closures). Albums have their own abilities, and downloads can be restricted too

```php
MyGalleryPlugin::make()
    ->canViewAnyAlbums(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Album::VIEW_ALBUM)
    ->canCreateAlbums(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Album::CREATE_ALBUM)
    ->canEditAlbums(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Album::EDIT_ALBUM)
    ->canDeleteAlbums(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Album::DELETE_ALBUM)
    ->canDownload(UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE, Gallery::DOWNLOAD_GALLERY),
```

**Changed in v2**

- A string ability without arguments (e.g. `->canEdit('edit-gallery')`) is now a real Gate check against the record, or the model class when there is no record. In v1 it was always allowed.
- Closures are evaluated on every check, not once at panel registration, and must return exactly `true` to allow.
- The `getCan*()` getters return the configured raw value (`bool`, `Closure` or ability string).

You can publish the config file `my-gallery.php`, by running this command

```shell
php artisan vendor:publish --tag=my-gallery-config
```

which contains these settings

```php
return [
    'settings-page' => \CWSPS154\AppSettings\Page\AppSettings::class,
];
```
You have to run queue in your local to see the saved gallery
```shell
php artisan queue:work
```
Set the cron in server for the same

## Screenshots

![MyGallery](screenshorts/list.png)

![MyGallery](screenshorts/create1.png)

![MyGallery](screenshorts/create2.png)
