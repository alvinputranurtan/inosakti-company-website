# InoSakti Admin UX Redesign Phase 1 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver an intuitive, responsive, branded administration experience for the shared shell, dashboard, products, orders, blog posts, and users while fixing one-step product image upload and shop-only cart visibility.

**Architecture:** Preserve existing PHP/mysqli actions and authorization, add a focused server-rendered UI component layer, and progressively adapt each Phase 1 page. Shared brand tokens and interaction scripts live in the admin shell; page files retain only page-specific queries/actions. Route visibility and image-merge behavior are isolated in testable helpers.

**Tech Stack:** PHP 8.3, mysqli, MariaDB 11.4, vanilla JavaScript, Tailwind CSS 3.4, Playwright Chromium, Docker Compose.

## Global Constraints

- Phase 1 covers shared shell, dashboard, products, orders, blog posts, and users.
- Use logo-derived navy `#06133F`, electric blue `#0868E8`, cyan `#18C4F5`, cool silver/white, and red-orange only for danger/urgent feedback.
- Keep existing authentication, authorization, commerce, product pricing, cart, QRIS, blog, and user business rules server-side.
- The storefront header cart icon renders only on `/pages/products/shop`.
- A newly uploaded product image attaches during the same save and never requires a second repository click.
- Minimum practical target size is 44 px; every Phase 1 page must avoid horizontal overflow at 390 px.
- Preserve unrelated dirty-worktree changes and clean all QA data/files/sessions.

---

### Task 1: Shared admin design system and shell

**Files:**
- Create: `admin/inc/ui.php`
- Modify: `admin/inc/layout.php`
- Modify: `resources/css/tailwind.css`
- Modify: `tailwind.config.js`
- Create: `tests/admin_ui_domain_test.php`

**Interfaces:**
- Produces: `admin_ui_page_header(array): void`, `admin_ui_status_badge(string,string): void`, `admin_ui_empty_state(array): void`, `admin_ui_attention_card(array): void`, and `admin_ui_query_url(string,array): string`.
- Consumes: `admin_url`, `admin_e`, role/navigation helpers, flash/session helpers.

- [ ] Write a failing domain test for escaped labels, query URL preservation, Indonesian status labels, and required accessible names.
- [ ] Run the test inside `inosakti-cloud-web`; verify failure because `admin/inc/ui.php` does not exist.
- [ ] Implement small UI render helpers that accept data only and escape all content.
- [ ] Replace flat navigation with grouped Ringkasan/Konten/Penjualan/Administrasi navigation and logo asset.
- [ ] Add shared page-purpose text, user menu, accessible mobile sidebar, focus restoration, reduced-motion styles, alert styling, button/input/card/table utilities, and confirmation hooks.
- [ ] Add logo-derived Tailwind tokens and build local CSS.
- [ ] Run domain test, PHP lint, desktop/mobile shell browser smoke, keyboard sidebar test, console check, and overflow check.

### Task 2: Shop-only cart and one-step image upload

**Files:**
- Create: `inc/storefront_route.php`
- Modify: `inc/header.php`
- Create: `inc/product_images.php`
- Modify: `admin/products.php`
- Create: `tests/storefront_cart_visibility_test.php`
- Create: `tests/product_image_selection_test.php`

**Interfaces:**
- Produces: `storefront_normalize_path(string): string`, `storefront_should_show_cart(string): bool`, `product_image_merge_selection(array,array,?string): array`, and `product_image_safe_filename(string,string,array): string`.
- Consumes: existing `parse_product_image_paths`, repository paths, upload metadata, persistent-cart helpers only when the route requires the cart.

- [ ] Write failing route tests for shop, query strings, `.php`/extensionless access, homepage, cart, checkout, payment, blog, and services.
- [ ] Implement route normalization and guard all header cart database/session work plus markup with `storefront_should_show_cart`.
- [ ] Write failing image tests proving uploaded paths append automatically, deduplicate, preserve ordering, select first primary when empty, and suffix filename collisions.
- [ ] Implement image helper and use it in the server upload branch so the final uploaded path enters `products.image_path` during the same save.
- [ ] Update client previews to label every selected file “Gambar baru — akan disimpan” and retain it in ordered preview state.
- [ ] Add filename-specific validation messages and prevent partial silent success.
- [ ] Run tests and a real QA upload through the admin form; verify one POST stores/selects the image, then remove QA row and file.

### Task 3: Action-oriented dashboard

**Files:**
- Modify: `admin/index.php`
- Test: `tests/admin_dashboard_domain_test.php`

**Interfaces:**
- Consumes: shared UI helpers, `admin_count_or_zero`, live order/payment/proof/product/post/user tables.
- Produces: attention counts and role-aware action URLs.

- [ ] Write failing assertions for attention-query definitions and safe zero fallback when an optional table is unavailable.
- [ ] Add counts for awaiting proof upload, submitted proof review, low stock, products without price, and draft posts.
- [ ] Redesign dashboard with attention queue first, operational summary second, role-aware quick actions, and honest recent activity.
- [ ] Ensure every attention card links to a real filter supported by its target page.
- [ ] Verify counts against direct database queries and run desktop/mobile browser QA.

### Task 4: Product management UX

**Files:**
- Modify: `admin/products.php`
- Test: `tests/admin_product_filters_test.php`

**Interfaces:**
- Consumes: shared UI, product pricing helper, image helper, category schema, URL filters.
- Produces: `q`, `category`, `status`, `stock_state`, `price_state`, and `form=open` GET behavior.

- [ ] Write failing filter tests for normalized query values and generated SQL predicates/parameters.
- [ ] Add prepared search/filter query support with visible result count and preserved URL state.
- [ ] Replace the generic form with six clearly labeled sections and one “Tambah Produk” entry point.
- [ ] Keep pricing auto-fill/overrides, add concise help and recommendation/warning hierarchy, and prevent double submissions.
- [ ] Redesign repository selection/upload/ordered preview with obvious primary/remove/order actions and one-step uploads.
- [ ] Redesign desktop table and mobile cards with price/stock/status warnings and clear edit/activate actions.
- [ ] Add confirmation copy to activation changes and preserve form/filter state after redirects where safe.
- [ ] Run filter, pricing, image, stock, catalog, and browser interaction regression at desktop/tablet/mobile.

### Task 5: Order management UX and drawer

**Files:**
- Modify: `admin/orders.php`
- Test: `tests/admin_order_filters_test.php`

**Interfaces:**
- Consumes: shared UI, checkout action eligibility, order/payment/proof/customer/address/shipment/item data.
- Produces: `q`, `order_status`, `payment_status`, `proof_status`, `date_from`, and `date_to` filters plus accessible detail drawer data attributes.

- [ ] Write failing tests for filter normalization, Indonesian status labels, and server action visibility by state.
- [ ] Replace the unfiltered query with prepared filters and result count.
- [ ] Render compact desktop rows and mobile cards with next-action emphasis.
- [ ] Add an accessible right-side detail drawer containing identity, items, totals, shipping, deadline, QRIS proof/sender, timestamps, and valid actions only.
- [ ] Add focus trap, Escape/backdrop close, trigger-focus restoration, and no-JS readable details fallback.
- [ ] Add explicit confirmation text for approve, reject, cancel, and status updates while preserving server guards.
- [ ] Run checkout/order tests and browser QA for awaiting/submitted/approved/rejected/cancelled states.

### Task 6: Blog and user management UX

**Files:**
- Modify: `admin/posts.php`
- Modify: `admin/users.php`
- Create: `tests/admin_list_filters_test.php`

**Interfaces:**
- Consumes: shared UI, current post/user mutations and authorization.
- Produces: blog `q/status`, user `q/role/status`, result counts, mobile cards, and explicit confirmation messages.

- [ ] Write failing filter normalization tests for blog and users.
- [ ] Add prepared search/status filters to blog list without changing the existing editor/save/status/featured/order behavior.
- [ ] Add page header, primary “Tulis Artikel”, result count, consistent Indonesian badges, empty state, and mobile card/table parity.
- [ ] Add prepared search/role/status filters to users.
- [ ] Add user page header, role explanations, last-login context, mobile cards, and named activation/deactivation confirmations.
- [ ] Add server-side self-deactivation protection for the current administrator and test it.
- [ ] Run post/user tests plus desktop/tablet/mobile browser QA.

### Task 7: Full verification and deployment

**Files:**
- Modify: `README.md`
- Verify all Phase 1 files.

**Interfaces:**
- Produces: production and Tailnet Phase 1 deployment with evidence and no QA residue.

- [ ] Build Tailwind from the local CLI and verify reproducible output.
- [ ] Lint all modified PHP and run every existing plus new PHP test.
- [ ] Run Playwright desktop (1440 px), tablet (768 px), and mobile (390 px) for dashboard/products/orders/posts/users and storefront shop/non-shop routes.
- [ ] Verify page identity, meaningful content, no overlay, no console errors, keyboard focus, 44 px primary targets, drawer/sidebar behavior, confirmations, empty states, and no overflow.
- [ ] Run real QA product upload, filter, order drawer, blog filter, and user filter flows; remove QA records/files/sessions.
- [ ] Copy source/built CSS into `inosakti-cloud-web`, compare hashes, and smoke-test local, `https://inosakti.com`, and Tailnet.
- [ ] Confirm storefront cart icon only on shop, pricing remains internal, checkout/QRIS expiry timer is active, and existing public pages remain HTTP 200.
- [ ] Document Phase 1 component patterns and Phase 2 extension guidance in README.
