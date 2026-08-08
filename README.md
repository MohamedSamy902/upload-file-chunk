# Advanced File Upload for Laravel

A highly scalable, production-ready file and media management package for Laravel. It provides unified management for centralized uploads and custom polymorphic model fields, seamlessly handling URL downloads, image processing, massive datasets with robust memory safety, and chunked resumable uploads.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/mohamedsamy902/advanced-file-upload.svg?style=flat-square)](https://packagist.org/packages/mohamedsamy902/advanced-file-upload)
[![PHP Version Require](https://img.shields.io/badge/PHP-%5E8.1-blue.svg)](https://php.net)
[![Laravel Version Require](https://img.shields.io/badge/Laravel-%3E%3D10.0-red.svg)](https://laravel.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE.md)
[![Tests](https://img.shields.io/badge/Tests-159%20passed-brightgreen.svg)]()

## Table of Contents
1. [Features](#1-features)
2. [Requirements](#2-requirements)
3. [Installation](#3-installation)
4. [Configuration](#4-configuration)
5. [Usage Examples](#5-usage-examples)
6. [Response Format](#6-response-format)
7. [Database Model](#7-database-model)
8. [Dashboard & Media Manager UI](#8-dashboard--media-manager-ui)
9. [Cloud Storage Setup](#9-cloud-storage-setup)
10. [Console Commands](#10-console-commands)
11. [⚠️ Danger Zone / Known Limitations](#11-️-danger-zone--known-limitations)
12. [Testing](#12-testing)
13. [Security](#13-security)
14. [Contributing](#14-contributing)
15. [Changelog](#15-changelog)
16. [License](#16-license)

---

## 1. Features

- **Upload Handlers:** Direct File Upload, Multiple (Batch) Uploads, Chunked (Resumable) Uploads, and Uploads from URL.
- **Image Processing:** On-the-fly resizing, format conversion (e.g. `webp`), optimization, and watermarking via Intervention Image v3.
- **Storage Integration:** Out-of-the-box support for Local disks, Amazon S3, Google Cloud Storage, and CDN URL rewriting.
- **Multi-Source Media:** Auto-discovery of custom Eloquent models via the `HasMediaFields` trait alongside the central polymorphic repository (`HasUploads`).
- **Database Tracking:** Comprehensive file tracking with usage state, polymorphic ownership, and soft deletion.
- **Dashboard SPA:** Built-in UI to manage files, view statistics, and handle orphans directly.
- **Bulk Deletion Safety Net:** 2-step verification (Preview → Token → Execute) for mass deletions to prevent catastrophic data loss.
- **Security & Quotas:** Strict SSRF URL validation, user-level storage quotas, strict MIME binary validation, and SVG entity expansion sanitization.

---

## 2. Requirements

| Requirement | Version | Notes |
|-------------|---------|-------|
| PHP | `^8.1` | |
| Laravel | `>=10.0` | |
| Extensions | `ext-gd` or `ext-imagick` | Required for image processing |

---

## 3. Installation

**1. Install via Composer:**
```bash
composer require mohamedsamy902/advanced-file-upload
```

**2. Publish Configuration:**
```bash
php artisan vendor:publish --tag="advanced-file-upload-config"
```

**3. Run Migrations (Optional, requires `database.enabled = true`):**
```bash
php artisan migrate
```

---

## 4. Configuration

This package is highly customizable through `config/file-upload.php`. Below is a comprehensive list of every configuration key available.

### Storage (`storage`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `storage.disk` | string | `'public'` | The default Laravel storage disk to use. |
| `storage.path` | string | `'uploads'` | The base directory inside the selected disk. |
| `storage.default_folder` | string | `'default'` | The default subfolder used if none is specified during upload. |
| `storage.cdn.enabled` | boolean | `false` | Whether to replace the storage URL domain with a CDN domain. |
| `storage.cdn.url` | string | `''` | The base URL of your CDN. |

### Validation (`validation`)
Contains standard Laravel validation strings mapped to file types (`image`, `video`, `audio`, `document`, `other`, `custom_fields`). Used internally to validate incoming files based on rules like sizes and MIME types.

### URL Upload / Download (`url_download` & `url_upload`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `url_download.enabled` | boolean | `true` | Allow uploading files via a remote URL. |
| `url_download.chunked` | boolean | `true` | True = load into memory; False = stream to disk directly. |
| `url_download.chunk_size` | int | `5242880` | Size of streaming chunks (5MB). |
| `url_download.allowed_mimes`| array | `[...]` | Whitelisted extensions for URL downloads grouped by type. |
| `url_upload.allowed_domains`| array | `[]` | Allowed domains for SSRF protection (empty = allow all public). |
| `url_upload.timeout_seconds`| int | `10` | Hard timeout for the download HTTP request (overrides legacy `url_download.timeout`). |
| `url_upload.max_size_bytes` | int | `52428800`| Max file size allowed from a URL (50MB default) (overrides legacy `url_download.max_size`). |

### Image Processing (`image_driver` & `processing`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `image_driver` | string | `'gd'` | `'gd'` or `'imagick'` (Requires corresponding PHP extension). |
| `processing.image.enabled` | boolean | `true` | Enable/disable all image processing features. |
| `processing.image.resize` | array | `[...]` | Contains `width`, `height`, `maintain_aspect_ratio`, and `upsize`. |
| `processing.image.watermark`| array | `[...]` | Contains `enabled`, `path`, `position`, `opacity`, `x_offset`, `y_offset`. |
| `processing.image.filters` | array | `[]` | Allowed filters: `brightness`, `contrast`, `greyscale`, `blur`. |
| `processing.image.convert_to`| string\|null | `'webp'`| Global format conversion target (e.g. `webp`, `jpg`). |
| `processing.image.quality` | int | `85` | Compression quality (1-100). |
| `processing.image.optimize` | boolean | `false` | Optional integration for Spatie image optimizer. |
| `processing.video.enabled` | boolean | `false` | Enable video processing features. |
| `processing.video.convert_to`| string | `'mp4'` | Target video format. |
| `processing.video.bitrate` | string | `'1000k'` | Target video bitrate. |
| `processing.video.resolution`| string | `'1280x720'`| Target video resolution. |

### Thumbnails (`thumbnails`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `thumbnails.enabled` | boolean | `true` | Automatically generate thumbnails during image upload. |
| `thumbnails.sizes` | array | `[...]` | Associative array of sizes (e.g. `small => ['width' => 150, 'crop' => true]`). |
| `thumbnails.for_videos` | boolean | `false` | Generate thumbnails for video files (requires FFmpeg). |
| `thumbnails.seconds` | int | `5` | Second to capture for video thumbnails. |

### Quota Management (`quota`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `quota.enabled` | boolean | `false` | Enable storage quotas per user. |
| `quota.max_size_per_user` | int | `1073741824`| 1 GB default max size. |
| `quota.key_column` | string | `'user_id'` | DB column to identify owner. Change to `tenant_id` for multi-tenant. |
| `quota.warning_threshold` | float | `0.9` | Fraction (e.g. 0.9 = 90%) to trigger `QuotaWarning` event. |
| `quota.check_method` | string | `'database'`| Method for checking quota (`database` or `session`). |

### Multi-Source & DB Tracking (`media_models`, `database`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `media_models` | array | `[]` | List of Custom Eloquent models using `HasMediaFields`. |
| `max_orphan_scan_limit` | int | `100000` | Cap on files scanned per run to prevent memory exhaustion. |
| `database.enabled` | boolean | `true` | Track uploads in the `file_uploads` table. |
| `database.model` | string | `FileUpload::class` | Class reference for the database model. |
| `database.table` | string | `'file_uploads'`| Database table name. |
| `database.prune_after` | int\|null| `30` | Days to retain soft-deleted/unused records before physical prune. |

### Security & Chunks (`security`, `chunked`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `security.bulk_delete_warning_threshold`| int | `100` | Deletions exceeding this require an extra warning. |
| `security.strict_mime_validation`| boolean | `true` | Validate file binary magic bytes against declared MIME type. |
| `security.rate_limit.enabled`| boolean | `false` | Enable upload rate limiting. |
| `security.rate_limit.max_uploads`| int | `60` | Max uploads per time window. |
| `security.rate_limit.per_minutes`| int | `1` | Time window in minutes. |
| `security.virus_scan.enabled`| boolean | `false` | Enable ClamAV virus scanning. |
| `security.virus_scan.driver`| string | `'clamav'`| Virus scanning driver. |
| `security.virus_scan.path`| string | `'/usr/bin/clamscan'`| Path to the ClamAV executable. |
| `chunked.session_ttl_hours` | int | `24` | Hours to keep pending resumable upload sessions before expiration. |

### Advanced Features (`temp_url`, `compression`, `logging`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `temp_url.route_prefix` | string | `'file-uploads'`| Prefix for temporary signed URL routes. |
| `temp_url.middleware` | array | `[]` | Middleware for temporary signed URLs. |
| `compression.enabled` | boolean | `false` | Enable file compression (e.g., zip) before storage. |
| `compression.types` | array | `[...]` | File extensions eligible for compression. |
| `compression.quality` | int | `80` | Compression quality level. |
| `logging.enabled` | boolean | `true` | Enable internal operation logging. |
| `logging.level` | string | `'info'` | The log level to use. |

### UI Dashboard (`ui`)
| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `ui.route_prefix` | string | `'advanced-file-upload'`| Base URL for the Media Manager Dashboard. |
| `ui.middleware` | array | `['web']` | **CRITICAL:** Add `'auth'` to protect the dashboard! |
| `ui.allow_anonymous_management`| boolean | `false` | Unsafe for production. Do not enable unless required. |

---

## 5. Usage Examples

### Single & Multiple File Upload via HTTP Request
```php
use MohamedSamy902\AdvancedFileUpload\Facades\FileUpload;
use Illuminate\Http\Request;

public function store(Request $request) {
    // Single file
    $result = FileUpload::upload($request, [
        'field_name' => 'avatar',
        'folder_name' => 'avatars',
        'convert_to' => 'webp',
        'quality' => 90
    ]);

    // Batch files (using name="files[]" in HTML)
    $results = FileUpload::upload($request, [
        'field_name' => 'files' // Automatically processes all array items
    ]);
}
```

### Direct Upload with UploadedFile
```php
use MohamedSamy902\AdvancedFileUpload\Facades\FileUpload;

// Assuming $file is an Illuminate\Http\UploadedFile instance
$result = FileUpload::upload($file, [
    'disk' => 's3',
    'folder_name' => 'documents',
]);
```

### Upload from Remote URL
```php
use MohamedSamy902\AdvancedFileUpload\Facades\FileUpload;

// Single URL
$result = FileUpload::uploadFromUrl('https://example.com/image.jpg', [
    'folder_name' => 'downloads',
    'disk' => 's3'
]);

// Multiple URLs
$results = FileUpload::uploadFromUrl([
    'https://example.com/file1.pdf',
    'https://example.com/file2.pdf'
], [
    'folder_name' => 'downloads'
]);
```

### Chunked Uploads (Resumable)
The package fully supports resumable chunked uploads through the `UploadSession` model and a 24-hour chunk TTL. When using a frontend library (like Resumable.js or pion/laravel-chunk-upload), the same `FileUpload::upload()` facade detects the chunks dynamically.
- **In-progress chunks:** Returns a JSON response indicating the completion state (`{"done": 50, "status": true}`).
- **Final chunk:** Automatically triggers consolidation, storage, and returns the standard `UploadResult`.

### Using Central DB Tracking (`HasUploads`)
Use the `HasUploads` trait to link files to your models polymorphically via the `file_uploads` table.

```php
use Illuminate\Database\Eloquent\Model;
use MohamedSamy902\AdvancedFileUpload\Traits\HasUploads;

class User extends Model {
    use HasUploads;
}

$user = User::find(1);
// Retrieve the latest image URL directly
$avatarUrl = $user->getMediaUrl('image', 'medium'); // Returns medium thumbnail or original
// Get all available thumbnails
$thumbnails = $user->getThumbnails();
```

### Multi-Source Media Setup (`HasMediaFields`)
Use the `HasMediaFields` trait on models where you want to store file paths directly in the model's table columns, bypassing the central `file_uploads` table tracking while retaining the package UI, URL resolution, and scanners.

```php
use Illuminate\Database\Eloquent\Model;
use MohamedSamy902\AdvancedFileUpload\Traits\HasMediaFields;

class Product extends Model {
    use HasMediaFields;

    // Define the custom media fields
    protected array $mediaFields = [
        'cover_image' => ['multiple' => false, 'disk' => 'public'],
        'gallery'     => ['multiple' => true,  'disk' => 's3'],
    ];
}

$product = Product::find(1);
$url = $product->getMediaUrl('cover_image');
```
Run `php artisan advanced-file-upload:discover-models` to auto-register this model in your configuration cache.

### Generating Thumbnails & Watermarks
Thumbnails and watermarks are generated automatically based on `config/file-upload.php`.
```php
// If thumbnails.enabled = true, they are generated silently on upload.
// If processing.image.watermark.enabled = true, it is applied directly to the original file.
$result = FileUpload::upload($request);

// Access thumbnails via response
$smallThumb = $result->toArray()['thumbnail_urls']['small'] ?? null;
```
**Warning:** Watermarking is a destructive operation. It overrides the original image.

### Deleting Files
```php
use MohamedSamy902\AdvancedFileUpload\Facades\FileUpload;

// Delete by Database ID
$result = FileUpload::delete(15);

// Delete by Path
$result = FileUpload::delete('uploads/default/image.webp');

// Bulk Delete by Array of IDs or Paths
$results = FileUpload::delete([15, 16, 'uploads/default/test.png']);
```

### Bulk Deletion Guard
Available in the `BulkDeletionGuard` utility service. Always preview a massive deletion action and generate a secure token to proceed.
```php
use MohamedSamy902\AdvancedFileUpload\Security\BulkDeletionGuard;
use MohamedSamy902\AdvancedFileUpload\Contracts\FileRepositoryInterface;

$guard = new BulkDeletionGuard(app(FileRepositoryInterface::class));

// Step 1: Preview and obtain a token
$preview = $guard->preview($paths, 'api');
// returns: ['token' => '...', 'count' => 150, 'requires_extra_warning' => true, 'sample' => [...]]

// Step 2: Execute using the token
$result = $guard->execute($preview['token'], forceHardDelete: true);
```

---

## 6. Response Format

All successful uploads return an `UploadResult` object. It seamlessly implements `ArrayAccess` and `JsonSerializable`.

```json
{
  "status": true,
  "id": 142,
  "path": "uploads/avatars/4f1a2...webp",
  "url": "https://cdn.example.com/uploads/avatars/4f1a2...webp",
  "disk": "s3",
  "original_name": "profile_pic.jpg",
  "mime_type": "image/webp",
  "size": 1048576,
  "thumbnail_urls": {
    "small": "https://cdn.example.com/uploads/avatars/thumbs/4f1a2..._small.webp",
    "medium": "https://cdn.example.com/uploads/avatars/thumbs/4f1a2..._medium.webp"
  }
}
```
Failed items in a batch upload will return an array:
```json
{
  "status": false,
  "error": "The uploaded file is invalid or missing.",
  "original_name": "bad_file.exe"
}
```

---

## 7. Database Model

If `database.enabled` is `true`, all uploads go to the `file_uploads` table. The `FileUpload` model includes powerful query scopes:

```php
use MohamedSamy902\AdvancedFileUpload\Models\FileUpload;

$images = FileUpload::images()->get();
$videos = FileUpload::videos()->forUser(auth()->id())->get();
$orphans = FileUpload::unused()->get();

// File properties
$file->url; // Resolves CDN automatically
$file->human_size; // "1.5 MB"
$file->existsOnDisk(); // bool
$file->owner_exists; // Safely checks if the polymorphic owner model still exists
```

---

## 8. Dashboard & Media Manager UI

The package provides a built-in Single Page Application (SPA) dashboard to manage files, view sessions, configure settings, and scan for orphaned files.

- **Route:** `your-app.com/advanced-file-upload` (Changeable via `ui.route_prefix`).
- **Security Warning:** You **must** attach the `auth` middleware (or a custom admin middleware) in `config/file-upload.php` under `ui.middleware`. Without this, your entire media library is public.
- Features include real-time cache scans, orphaned file detection, token-based bulk forces deletions, and system statistics.

---

## 9. Cloud Storage Setup

To use Amazon S3 or Google Cloud Storage, you must require their Flysystem adapters. The package will intelligently throw a clear exception if they are missing.

- **S3:** `composer require league/flysystem-aws-s3-v3:^3.0`
- **GCS:** `composer require spatie/laravel-google-cloud-storage:^2.0`

---

## 10. Console Commands

The package registers several utilities to simplify file management:

- `php artisan advanced-file-upload:discover-models` — Scans the `app/Models` directory for `HasMediaFields` usage and caches them.
- `php artisan advanced-file-upload:regenerate-thumbnails {--force}` — Iterates over the `file_uploads` table and regenerates missing sizes based on config.
- `php artisan advanced-file-upload:import-orphans {disk?}` — Scans a physical disk and imports untracked files into the `file_uploads` table to prevent them from being considered orphans.
- `php artisan file-upload:prune-unused {--days=30} {--force} {--dry-run}` — Irreversibly deletes files that have been marked as unused for `N` days.
- `php artisan file-upload:prune-sessions` — Removes expired `UploadSession` records and their physical incomplete temporary chunks.

---

## 11. ⚠️ Danger Zone / Known Limitations

> [!CAUTION]
> Pay strict attention to these operational warnings to prevent data loss in a production environment:

1. **Thumbnails Backfill Limitation:** The command `advanced-file-upload:regenerate-thumbnails` works flawlessly for the central `file_uploads` repository. However, it **does NOT support Custom Models (Multi-Source)** currently. Enabling `thumbnails.enabled` retroactively will not backfill thumbnails for custom models.
2. **Watermarks are Destructive:** Enabling `watermark.enabled` prints the watermark directly onto the original image. **There is no backfill, and there is no way to remove a watermark once applied.**
3. **Removing Custom Models = Data Loss Risk:** If you remove a model from `media_models` in the config after files have been uploaded, the scanner will immediately classify its files as "Orphaned". Running the Orphan Deletion will **permanently wipe them**. Always migrate or empty tables before changing configuration topology.
4. **Custom Sources Pagination:** To prevent Server Crashes (OOM) on huge DB tables, the Dashboard pagination for Custom Sources operates on Database Rows, not individual files. A JSON array of 5 images counts as 1 row in pagination.
5. **Caching:** If you register a new model or trait, you must run `php artisan config:clear` so the Dashboard recognizes it.

---

## 12. Testing

The package includes a comprehensive test suite. We specifically isolate heavy tests (Benchmarks) to prevent CI timeouts.

**Run Unit & Feature Tests:**
```bash
composer test
# or
vendor/bin/phpunit
```

**Run Memory & Performance Benchmarks:**
```bash
vendor/bin/phpunit --testsuite=Benchmarks
```

*(Current Test Count: 159 Passing Tests).*

---

## 13. Security

If you discover any security-related issues (such as bypasses for SSRF, traversal attacks, or token leaks in the Bulk Deletion Guard), please email `mohamedsamy902@gmail.com` directly instead of opening a public issue. Alternatively, you can use GitHub Security Advisories if enabled on the repository.

---

## 14. Contributing

1. Fork the repository.
2. Create your feature branch (`git checkout -b feature/amazing-feature`).
3. Commit your changes (`git commit -m 'Add some amazing feature'`).
4. Ensure all tests pass (`composer test`).
5. Push to the branch (`git push origin feature/amazing-feature`).
6. Open a Pull Request.

---

## 15. Changelog

Please see the [CHANGELOG.md](CHANGELOG.md) for more information on what has changed recently.

---

## 16. License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
