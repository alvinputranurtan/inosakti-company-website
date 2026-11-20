# QRIS Refresh and Price-Priority Catalog Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Publish the replacement QRIS image and ensure products with a valid price appear before products whose price is not yet available.

**Architecture:** Keep the existing QRIS asset path and append its filesystem modification time as a cache version. Add a purchasability price bucket before the catalog's existing selected sort expression so every sort mode preserves its current behavior within priced and unpriced groups.

**Tech Stack:** PHP 8.3, mysqli, MariaDB 11.4, Tailwind CSS, Docker, Tailscale Serve.

## Global Constraints

- Do not hide products without prices; move them below priced products.
- Preserve the user's selected secondary sorting mode.
- Keep `assets/img/qris.png` as the QRIS source.
- Preserve unrelated dirty-worktree changes.

---

### Task 1: Price-priority catalog sorting

**Files:**
- Modify: `pages/products/shop.php`

**Interfaces:**
- Consumes: `products.price` and the existing `$orderBy`/`$direction` filter selection.
- Produces: SQL ordering with priced products first and the selected sort second.

- [x] Change the product query to `ORDER BY CASE WHEN p.price > 0 THEN 0 ELSE 1 END ASC, {$orderBy} {$direction}`.
- [x] Lint PHP and verify every priced product precedes the first zero-priced product for newest and price-low sorting.

### Task 2: QRIS cache refresh

**Files:**
- Modify: `pages/products/qris-payment.php`
- Deploy: `assets/img/qris.png`

**Interfaces:**
- Consumes: replacement `assets/img/qris.png` and its filesystem modification time.
- Produces: QRIS image URL ending in `?v=<mtime>`.

- [x] Derive a stable cache version from `filemtime()`.
- [x] Append the version to the QRIS image URL, lint PHP, and verify the rendered image hash matches the replacement file.

### Task 3: Deploy and production verification

**Files:**
- Verify: `pages/products/shop.php`
- Verify: `pages/products/qris-payment.php`
- Verify: `assets/img/qris.png`

**Interfaces:**
- Consumes: local final files.
- Produces: synchronized Docker, public production, and tailnet endpoints.

- [x] Copy changed files into the active web container.
- [x] Run PHP lint, domain tests, SQL ordering assertions, and `git diff --check` for scoped files.
- [x] Verify the public QRIS hash, catalog ordering, public site, and tailnet endpoint.
