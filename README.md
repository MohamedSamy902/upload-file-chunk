# Advanced File Upload for Laravel

A highly scalable, production-ready file and media management package for Laravel. Designed for enterprise applications, it provides unified management for both centralized uploads and custom polymorphic model fields, seamlessly handling millions of files with robust memory safety and zero data loss risk.

## Features

* **Multi-Source Architecture:** Manage files from a central repository or discover fields dynamically from your existing custom Eloquent models.
* **Smart Orphaned Files Scanner:** Safely detects unused files left on your disks without causing Memory Exhaustion (OOM), using Flysystem's memory-safe generators.
* **On-the-fly Image Processing:** Automatic thumbnail generation and watermarking powered by Intervention Image v3.
* **Feature Flags:** Toggle thumbnails, watermarks, URL downloads, CDN routing, and more at runtime.
* **Security First:** Defends against SSRF, Path Traversal, and Null-Byte Injection out of the box. Includes deep SVG sanitization to prevent XML Entity Expansion attacks.
* **High Performance:** Designed to handle massive datasets using DB-level aggregation, indexed structures, and stream-based processing to maintain low CPU and memory footprints.

## Installation & Setup

1. **Install via Composer:**
   ```bash
   composer require mohamedsamy902/advanced-file-upload
   ```

2. **Publish the Configuration & Assets:**
   ```bash
   php artisan vendor:publish --tag="advanced-file-upload-config"
   ```

3. **Run Migrations:**
   ```bash
   php artisan migrate
   ```

## Commands

The package provides several powerful Artisan commands to maintain your media library:

* `php artisan file-upload:regenerate-thumbnails`
  Regenerates missing thumbnails for existing images based on the latest config dimensions. (Note: Only supports the central `FileUpload` repository. Custom Models are not supported yet).
* `php artisan file-upload:prune-unused`
  Cleans up the database by permanently removing soft-deleted or unattached file records based on retention policies.
* `php artisan file-upload:import-orphans`
  Scans your configured upload disk for orphaned physical files (files not tracked in any database table) and securely registers them in the central file repository, preventing accidental data loss during cleanups.
* `php artisan file-upload:discover-models`
  Scans your application for Eloquent models implementing the `HasMediaFields` trait and automatically registers them as Custom Media Sources.

## ⚠️ Critical Usage Warnings

Please read the following warnings carefully before deploying or modifying configurations in a production environment:

1. **Thumbnails Backfill:** You can use `php artisan file-upload:regenerate-thumbnails` to backfill missing thumbnails for files in the central repository. However, this command **does NOT support Custom Models (Multi-Source)** yet. For Custom Models, you must write a custom script.
2. **Watermark Backfill (Destructive):** Enabling `watermark.enabled` later will NOT retroactively apply watermarks to old images. Furthermore, watermarking is a **destructive operation** (it modifies the original image file directly). Once a watermark is applied, it cannot be removed.
2. **Disabling Features Risk:** "Disabling `thumbnails.enabled` or removing a model's `HasMediaFields` will detach existing files. The `PruneUnusedFiles` command might flag them as Orphaned. Proceed with caution."
3. **Caching:** "When registering a new Custom Media Model, run `php artisan config:clear` to ensure the Dashboard discovers it."

4. **Custom Sources Pagination (DB JSON arrays):** To prevent Server Crashes (OOM) on large tables, the Dashboard pagination for Custom Sources operates on **Database Rows**, not individual files. If you set `perPage = 20`, you will get 20 rows. If one of those rows contains a JSON array of 3 images, the returned page will actually display 22 files. The `total()` count in the UI reflects total rows, not files. This is a technical tradeoff for cross-database compatibility without native JSON unnesting.

## 🛑 Danger Zone: Data Loss Prevention

### 1. Removing a Custom Model from the Configuration
**CRITICAL RISK:** If you have registered a custom model (using `HasMediaFields`) and users have uploaded files to it, **DO NOT remove that model from the `file-upload.php` config without migrating the files first.**
If you remove a model from the configuration:
- The package will immediately stop scanning that model for active file paths.
- All files belonging to that removed model will now be classified as **"Orphaned Files"**.
- If an admin clicks "Delete Orphaned Files", **ALL active images for that model will be permanently deleted from the disk.**
*Always export, migrate, or ensure the table is empty before removing it from the configuration.*

### 2. Bulk Deletion Safety Net
To prevent catastrophic accidental deletions, all bulk deletions (including API, Dashboard, and Artisan commands) are protected by a centralized **Bulk Deletion Guard**:
- **Mandatory Preview:** No bulk delete can happen instantly. The system requires a preview first (which returns a token and summary of files to be deleted).
- **Threshold Warnings:** If a deletion exceeds a safe threshold (configurable, default 100 files), a secondary warning is triggered requiring explicit confirmation.
- **Dry Runs:** Artisan commands like `file-upload:prune-unused` now support `--dry-run` to preview operations before execution.

## Testing & Benchmarks

The standard test suite (`composer test`) runs all unit and feature tests. 
We also provide a separate `Benchmarks` test suite specifically for testing performance and memory regressions (e.g., OOM issues) on large data sets. These are excluded from standard CI runs because they take longer to execute.

To run the performance benchmarks manually:
```bash
vendor/bin/phpunit --testsuite=Benchmarks
```
