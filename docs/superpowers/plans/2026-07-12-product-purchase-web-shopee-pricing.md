# Product Purchase, Web, and Shopee Pricing Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let administrators enter a purchase price and receive editable, Rp250-rounded web and Shopee price recommendations that protect a 20% margin using an 8% safe Shopee deduction estimate.

**Architecture:** A focused PHP pricing module owns rounding, recommendations, settings, and validation. Migration 031 adds nullable purchase/Shopee prices and a global commerce setting, while the existing `products.price` remains the authoritative web price. The admin page persists explicit overrides and mirrors the PHP rules in JavaScript for live previews.

**Tech Stack:** PHP 8.3, mysqli, MariaDB 11.4, vanilla JavaScript, Tailwind CSS, Docker Compose.

## Global Constraints

- Web markup target is exactly 20% over purchase price.
- Safe Shopee deduction defaults to exactly 8% and uses gross-up, not additive markup.
- Every recommendation rounds upward to the nearest Rp250.
- Existing `products.price` remains the public web/storefront price.
- Existing product prices are never rewritten by the migration.
- Manual web and Shopee overrides must be preserved, even below recommendation.
- Preserve unrelated dirty-worktree changes.

---

### Task 1: Pricing domain module

**Files:**
- Create: `inc/product_pricing.php`
- Create: `tests/product_pricing_domain_test.php`

**Interfaces:**
- Produces: `product_price_round_up(float,int): float`, `product_price_recommend_web(float,float): float`, `product_price_recommend_shopee(float,float): float`, `product_price_margin_percent(float,float): ?float`, `product_price_is_below_recommendation(float,float): bool`, and `product_pricing_resolve_prices(?float,?float,?float,float): array`.

- [ ] **Step 1: Write the failing domain test**

```php
require_once __DIR__ . '/../inc/product_pricing.php';
pricing_assert(product_price_round_up(50679) === 50750.0, 'Rp50.679 must round to Rp50.750.');
pricing_assert(product_price_round_up(50000) === 50000.0, 'Exact increments must stay unchanged.');
pricing_assert(product_price_recommend_web(100000) === 120000.0, 'Web recommendation mismatch.');
pricing_assert(product_price_recommend_shopee(120000, 8) === 130500.0, 'Shopee gross-up mismatch.');
pricing_assert(product_price_recommend_shopee(125000, 8) === 136000.0, 'Custom web price must drive Shopee recommendation.');
pricing_assert(product_price_is_below_recommendation(119750, 120000), 'Below-target price must warn.');
```

- [ ] **Step 2: Run the test and verify RED**

Run: `docker exec -w /var/www/html inosakti-cloud-web php tests/product_pricing_domain_test.php`

Expected: FAIL because `inc/product_pricing.php` or its functions do not exist.

- [ ] **Step 3: Implement the pricing functions**

```php
const PRODUCT_WEB_MARGIN_PERCENT = 20.0;
const PRODUCT_SHOPEE_SAFE_FEE_PERCENT = 8.0;
const PRODUCT_PRICE_INCREMENT = 250;

function product_price_round_up(float $value, int $increment = PRODUCT_PRICE_INCREMENT): float {
    if ($value < 0 || $increment < 1) throw new InvalidArgumentException('Nilai harga tidak valid.');
    return (float)(ceil($value / $increment) * $increment);
}

function product_price_recommend_web(float $purchasePrice, float $marginPercent = PRODUCT_WEB_MARGIN_PERCENT): float {
    if ($marginPercent < 0) throw new InvalidArgumentException('Margin tidak valid.');
    return product_price_round_up($purchasePrice * (1 + $marginPercent / 100));
}

function product_price_recommend_shopee(float $webPrice, float $feePercent = PRODUCT_SHOPEE_SAFE_FEE_PERCENT): float {
    if ($feePercent < 0 || $feePercent >= 100) throw new InvalidArgumentException('Prediksi potongan tidak valid.');
    return product_price_round_up($webPrice / (1 - $feePercent / 100));
}

function product_pricing_resolve_prices(?float $purchase, ?float $web, ?float $shopee, float $fee): array {
    $recommendedWeb = $purchase === null ? null : product_price_recommend_web($purchase);
    $selectedWeb = $web ?? $recommendedWeb;
    if ($selectedWeb === null) throw new InvalidArgumentException('Harga web wajib diisi.');
    $recommendedShopee = product_price_recommend_shopee($selectedWeb, $fee);
    return [
        'purchase_price' => $purchase,
        'web_price' => $selectedWeb,
        'shopee_price' => $shopee ?? $recommendedShopee,
        'recommended_web_price' => $recommendedWeb,
        'recommended_shopee_price' => $recommendedShopee,
    ];
}
```

- [ ] **Step 4: Run the domain test and verify GREEN**

Run: `docker exec -w /var/www/html inosakti-cloud-web php tests/product_pricing_domain_test.php`

Expected: `Product pricing domain validation passed.`

- [ ] **Step 5: Commit the isolated domain module**

```bash
git add inc/product_pricing.php tests/product_pricing_domain_test.php
git commit -m "feat: add product pricing recommendations"
```

### Task 2: Pricing schema and settings repository

**Files:**
- Create: `database/031_product_purchase_shopee_pricing.sql`
- Create: `tests/product_pricing_schema_test.php`
- Modify: `inc/product_pricing.php`

**Interfaces:**
- Consumes: pricing constants from Task 1.
- Produces: nullable `products.purchase_price`, nullable `products.shopee_price`, `commerce_settings`, `product_pricing_safe_fee(mysqli): float`, and `product_pricing_update_safe_fee(mysqli,float): void`.

- [ ] **Step 1: Write the failing schema test**

```php
$columns = $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME IN ('purchase_price','shopee_price')")->fetch_all(MYSQLI_ASSOC);
pricing_schema_assert(count($columns) === 2, 'Pricing columns are missing.');
$setting = $db->query("SELECT setting_value FROM commerce_settings WHERE setting_key='shopee_safe_fee_percent'")->fetch_assoc();
pricing_schema_assert((float)$setting['setting_value'] === 8.0, 'Safe fee default must be 8%.');
```

- [ ] **Step 2: Run the schema test and verify RED**

Run: `docker exec -w /var/www/html inosakti-cloud-web php tests/product_pricing_schema_test.php`

Expected: FAIL because migration 031 has not been applied.

- [ ] **Step 3: Create and apply migration 031**

```sql
ALTER TABLE products
  ADD COLUMN IF NOT EXISTS purchase_price DECIMAL(12,2) NULL AFTER image_path,
  ADD COLUMN IF NOT EXISTS shopee_price DECIMAL(12,2) NULL AFTER price;

CREATE TABLE IF NOT EXISTS commerce_settings (
  setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO commerce_settings(setting_key,setting_value)
VALUES('shopee_safe_fee_percent','8')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);
```

Apply inside `inosakti-cloud-db`, then insert `031_product_purchase_shopee_pricing.sql` into `schema_migrations`.

- [ ] **Step 4: Implement setting read/update helpers**

Use a prepared SELECT with an 8% fallback and reject values outside `0 <= fee < 100`. Save using `INSERT ... ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)`.

- [ ] **Step 5: Run domain and schema tests**

Run: `php tests/product_pricing_domain_test.php && php tests/product_pricing_schema_test.php`

Expected: both PASS and existing `products.price` values unchanged.

- [ ] **Step 6: Commit schema and repository changes**

```bash
git add database/031_product_purchase_shopee_pricing.sql inc/product_pricing.php tests/product_pricing_schema_test.php
git commit -m "feat: store purchase and Shopee prices"
```

### Task 3: Admin save semantics

**Files:**
- Modify: `admin/products.php`
- Create: `tests/product_pricing_admin_integration_test.php`

**Interfaces:**
- Consumes: all Task 1 and Task 2 pricing helpers and schema columns.
- Produces: persisted purchase, web, and Shopee prices plus global fee updates.

- [ ] **Step 1: Write a database integration test for automatic and custom prices**

The test creates a unique inactive QA product, resolves purchase price Rp100,000 through `product_pricing_resolve_prices`, persists its returned values, asserts recommended prices Rp120,000 and Rp130,500, resolves and persists explicit Rp125,000/Rp140,000 overrides, asserts they remain unchanged, and deletes the QA row in `finally`.

- [ ] **Step 2: Run the integration test and verify RED**

Run: `docker exec -w /var/www/html inosakti-cloud-web php tests/product_pricing_admin_integration_test.php`

Expected: FAIL because the admin save path does not persist the new columns.

- [ ] **Step 3: Update POST parsing and validation**

```php
$purchaseRaw = trim((string)($_POST['purchase_price'] ?? ''));
$webRaw = trim((string)($_POST['price'] ?? ''));
$shopeeRaw = trim((string)($_POST['shopee_price'] ?? ''));
$purchasePrice = $purchaseRaw === '' ? null : (float)$purchaseRaw;
$feePercent = product_pricing_safe_fee(admin_db());
$resolvedPrices = product_pricing_resolve_prices(
    $purchasePrice,
    $webRaw === '' ? null : (float)$webRaw,
    $shopeeRaw === '' ? null : (float)$shopeeRaw,
    $feePercent
);
$price = $resolvedPrices['web_price'];
$shopeePrice = $resolvedPrices['shopee_price'];
```

Reject negative numeric values. Keep explicit custom values and require a web price for new legacy-style products without purchase price.

- [ ] **Step 4: Add the pricing columns to every existing INSERT/UPDATE branch**

Add `purchase_price=?` and `shopee_price=?` alongside `price=?`, with nullable values bound consistently. Do not alter image/category/full-description compatibility behavior.

- [ ] **Step 5: Add a CSRF-protected `save_pricing_setting` action**

Parse `shopee_safe_fee_percent`, call `product_pricing_update_safe_fee`, flash success, and redirect back to `/admin/products`.

- [ ] **Step 6: Expand product SELECTs and edit-button datasets**

Every result query includes `p.purchase_price,p.shopee_price`; edit buttons expose `data-purchase-price` and `data-shopee-price` without changing public queries.

- [ ] **Step 7: Run the integration and regression tests**

Run pricing tests plus catalog, cart, checkout, and stock tests. Expected: all PASS and no QA rows remain.

### Task 4: Admin pricing user interface

**Files:**
- Modify: `admin/products.php`
- Modify: `resources/css/tailwind.css` only if an existing utility is unavailable
- Rebuild: `assets/css/tailwind.css`

**Interfaces:**
- Consumes: server-provided `safeFeePercent`, purchase/web/Shopee values, and recommendations.
- Produces: live auto-fill, editable overrides, reset actions, warnings, and list/detail price visibility.

- [ ] **Step 1: Add the global Shopee fee form**

Render a compact card above the product form containing a number input with `min="0"`, `max="99.99"`, `step="0.01"`, the current 8% value, CSRF token, and independent save action.

- [ ] **Step 2: Replace the single price input with a three-field pricing panel**

Add `formPurchasePrice`, retain `formPrice` as “Harga Web”, add `formShopeePrice`, recommendation text, warning elements, and recommendation reset buttons. Selling-price inputs stay editable.

- [ ] **Step 3: Add mirrored JavaScript calculations**

```js
const roundUp = value => Math.ceil(Math.max(0, value) / 250) * 250;
const recommendWeb = purchase => roundUp(purchase * 1.20);
const recommendShopee = web => roundUp(web / (1 - safeFeePercent / 100));
```

Track `webOverridden` and `shopeeOverridden`. Purchase changes update untouched selling fields; web changes update an untouched Shopee field; manual inputs show warnings; reset buttons restore recommendations.

- [ ] **Step 4: Populate pricing state during add/edit/reset**

Edit mode loads all three stored values, considers a value overridden when it differs from the current recommendation, and renders warnings. Reset clears override state and recommendation labels.

- [ ] **Step 5: Expand mobile cards and desktop table**

Show Harga Beli, Web, and Shopee, using “Belum diisi/dihitung” for nulls and warning badges for below-recommendation custom values.

- [ ] **Step 6: Rebuild Tailwind and verify responsive rendering**

Run Tailwind CLI, then inspect desktop and mobile admin layouts with no horizontal page overflow.

### Task 5: Verification, cleanup, and deployment

**Files:**
- Verify all files above.
- Update: `README.md` with the pricing formulas and migration command.

**Interfaces:**
- Produces: verified local/container/production behavior with no QA residue.

- [ ] **Step 1: Run fresh lint and complete tests**

Lint all modified PHP files and run every existing PHP test plus the three new pricing tests inside `inosakti-cloud-web`.

- [ ] **Step 2: Run isolated admin E2E**

Create an inactive QA product using only purchase price, verify automatic Rp250-rounded values, edit both manual prices, verify warnings and persistence, then delete it and confirm stock/catalog rows are unaffected.

- [ ] **Step 3: Verify global fee behavior**

Temporarily change the safe rate on QA to a non-default value, verify recommendations change without rewriting saved product prices, then restore exactly 8%.

- [ ] **Step 4: Deploy source and built CSS**

Copy changed files into `inosakti-cloud-web`, verify source/container hashes match, and ensure the migration is registered once.

- [ ] **Step 5: Smoke-test all access paths**

Verify admin products and public shop return HTTP 200 locally, on `https://inosakti.com`, and through Tailnet. Confirm public cards still use `products.price` and do not expose purchase/Shopee prices.

- [ ] **Step 6: Confirm cleanup and document evidence**

Confirm no `qa-%` pricing products remain, the safe rate is 8%, all tests pass, and unrelated dirty-worktree files were not modified.
