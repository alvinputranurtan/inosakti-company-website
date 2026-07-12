# InoSakti Admin UX Redesign — Phase 1 Design

## Goal

Redesign the primary InoSakti administration experience so an unfamiliar, non-technical operator can understand what needs attention, complete common work with minimal steps, and receive clear feedback from any supported device.

Phase 1 covers the shared admin shell, dashboard, products, orders, blog posts, and users. It also restricts the storefront header cart icon to the shop page and fixes product-image uploads so newly uploaded images are attached without a second repository-selection step.

Phase 2 will cover login/registration, courses and their complex editors, presentation/video/file management, role-specific portal surfaces, and every remaining administration view. Phase 1 must establish reusable components so Phase 2 extends the system instead of redesigning it again.

## Design Direction

The visual direction follows the approved Plus Jakarta Sans mockup family, adapted to the InoSakti logo rather than copying mockup colors directly.

### Brand palette

- Deep navy `#06133F`: sidebar, identity, and high-emphasis surfaces.
- Electric blue `#0868E8`: primary actions, active navigation, links, and progress.
- Cyan `#18C4F5`: focus states, informational accents, and lightweight highlights.
- White and cool silver: cards, page backgrounds, dividers, and neutral controls.
- Logo red-orange: destructive actions, blocking errors, cancellation, and urgent warnings only.

Semantic success, warning, and error colors must retain accessible contrast and must not rely on color alone. Every status includes text and, where useful, an icon.

### Typography and density

- Plus Jakarta Sans remains the administration typeface.
- Page titles, section headings, labels, body copy, and helper text use a documented hierarchy shared by all Phase 1 pages.
- Desktop layouts prioritize efficient scanning without reducing targets below 44 px.
- Mobile layouts use single-column cards and drawers instead of compressed desktop tables.

## Information Architecture

The shared navigation contains:

1. Ringkasan
2. Konten: Blog, Kursus
3. Penjualan: Produk, Order
4. Administrasi: Pengguna

Only permitted destinations render for the current role. Navigation labels are Indonesian and use familiar nouns. The active item uses electric blue/cyan emphasis and a visible indicator.

The shared header contains:

- mobile navigation trigger;
- page title and one-line purpose;
- optional page-local search;
- a single primary action;
- a link back to the website;
- user menu.

The admin shell owns consistent breadcrumbs, flash messages, confirmations, drawers, responsive behavior, and focus management.

## Shared UI Components

Phase 1 introduces reusable PHP partials/helpers and Tailwind component classes for:

- page header and primary action;
- grouped sidebar navigation;
- KPI/attention card;
- filter bar and result count;
- desktop data table;
- mobile entity card;
- status badge;
- empty state;
- inline field help and validation error;
- success/error/warning alert;
- destructive confirmation dialog;
- right-side detail drawer;
- loading and disabled states;
- pagination or dynamic loading feedback.

Components must accept content and state rather than embedding page-specific database logic.

## Dashboard

The dashboard answers “what should I do next?” before showing broad totals.

### Attention queue

Cards link directly to filtered work:

- orders waiting for payment proof;
- submitted QRIS proofs awaiting verification;
- low-stock or unavailable products;
- products without a public price;
- draft blog posts.

Each card displays the count, a plain-language explanation, urgency, and a clear action.

### Operational summary

Secondary cards show active products, active orders, published posts, and active users using live database values. A recent-activity section uses available timestamps and status transitions; it must not invent data when a source table lacks an event history.

### Quick actions

Quick actions include adding a product, reviewing payments, and creating a blog post. They are role-aware.

## Products

### List experience

The product page includes:

- free-text search by name, SKU, or slug;
- category, active status, stock state, and price-state filters;
- visible result count;
- desktop table and mobile cards;
- purchase, web, and Shopee prices with clear labels;
- warning badges for missing prices, low stock, or unsafe custom prices;
- direct edit and activate/deactivate actions.

Filters remain in the URL so refresh, back navigation, and shared links preserve state.

### Product form

The form is divided into understandable sections:

1. Informasi dasar
2. Harga dan margin
3. Stok dan kategori
4. Gambar produk
5. Deskripsi
6. Status publikasi

The form can be opened from the primary “Tambah Produk” action or edit action. On desktop it may use a wide panel; on mobile it is a full-width flow. Existing pricing behavior remains authoritative:

- purchase price generates editable web and Shopee recommendations;
- custom prices are preserved;
- warnings explain margin risk;
- global safe Shopee fee remains configurable.

On validation failure, input and selected/uploaded image state remain visible. Errors appear next to the relevant section and a summary moves focus to the first error.

### Image upload fix

The current two-step behavior is removed.

When files are selected:

1. client-side previews appear immediately;
2. each file is marked as “Gambar baru — akan disimpan”;
3. uploaded files are included in the ordered image set automatically;
4. the first image becomes primary if no primary image exists;
5. successful server upload appends the final repository path to the product within the same save transaction;
6. after redirect, the new image is checked, displayed in the gallery, and included in `products.image_path`;
7. the administrator never needs to choose the same image again from the repository list.

Filename collisions continue to receive a safe numeric suffix. Invalid type, size, or upload errors identify the affected filename. Partial upload failure must not silently save an incomplete selection: the product save reports exactly which files failed.

Existing repository images can still be selected, ordered, made primary, or removed from the product without deleting physical files unintentionally.

## Orders

The order page emphasizes payment validity and next action.

### List and filters

- search by order number, customer name, email, or phone;
- filter by order status, payment status, proof-review status, and date;
- status badge text in Indonesian;
- desktop table and mobile cards;
- clear indication of expired, cancelled, awaiting upload, submitted, approved, and rejected states.

### Detail drawer

Selecting an order opens a right-side drawer while preserving list position and filters. It contains:

- order/customer identity;
- ordered products and totals;
- shipping address and courier;
- payment deadline and amount;
- QRIS proof, sender bank, and sender name;
- status history available from current timestamps;
- only actions valid for the current state.

The drawer traps focus, closes by Escape/backdrop/close button, and restores focus to the originating row.

Approval, rejection, cancellation, and status changes use explicit confirmation copy describing the result. Invalid actions remain blocked server-side even if the UI is manipulated.

## Blog Posts

The blog page includes search, publication-status filter, result count, desktop/mobile representations, and one primary “Tulis Artikel” action. Each item shows title, author, current status, publication/update date, and direct edit/status action.

Status language is consistent: Draft, Dijadwalkan if supported, and Terbit. Empty states explain how to create the first article. Existing post behavior and authorization remain unchanged.

## Users

The user page includes search by name/email, role and active-status filters, result count, and a comprehensible role display. Activation/deactivation is visually distinct from editing.

Destructive or access-removing actions require confirmation that names the affected user and consequence. The current administrator cannot accidentally deactivate their own active session without an explicit server-side rule and elevated confirmation.

## Storefront Cart Visibility

The shared storefront header must avoid loading persistent cart state unless the current route is the shop page.

The header cart link and badge render only when the normalized request path is `/pages/products/shop` (including rewritten extensionless access and query strings). Product-card “Tambah ke keranjang” controls remain visible on the shop page. The header cart icon does not render on the homepage, services, blog, cart, checkout, payment, or other product routes.

Cart persistence, cart-page access, checkout, and pending-payment behavior remain unchanged.

## Feedback and Error Handling

Every mutation provides one visible outcome:

- success message naming what changed;
- inline validation message identifying how to fix input;
- blocking error with retry or recovery action;
- loading/disabled state preventing duplicate submission;
- confirmation for destructive or irreversible actions.

Flash messages use a shared component and remain available after redirects. Client enhancements must not replace server validation. Pages remain usable when JavaScript is unavailable, except enhancement-only drawers/previews, which fall back to normal page/form behavior.

## Accessibility and Responsive Requirements

- Minimum interactive target: 44 × 44 px where practical.
- Visible keyboard focus on every interactive control.
- Inputs have programmatic labels and associated error/help text.
- Icon-only controls have Indonesian accessible names.
- Drawer/dialog focus is managed and Escape closes it.
- Text/background combinations target WCAG AA contrast.
- Status never depends on color alone.
- No horizontal page overflow at 390 px, tablet, or desktop widths.
- Desktop tables have a deliberate mobile card alternative rather than viewport compression.
- Reduced-motion preferences disable non-essential transitions.

## Architecture and File Boundaries

The redesign keeps existing PHP/mysqli business behavior and does not introduce a new SPA framework.

Expected boundaries:

- `admin/inc/layout.php`: shell, navigation, shared header, and shared scripts.
- focused admin UI helper/partial files: reusable components without queries.
- `admin/index.php`: dashboard queries and presentation.
- `admin/products.php`: product-specific query/action orchestration and product UI.
- `admin/orders.php`: order-specific query/action orchestration and drawer data.
- `admin/posts.php`: blog-specific query/action orchestration.
- `admin/users.php`: user-specific query/action orchestration.
- `inc/header.php`: route-scoped storefront cart rendering.
- `resources/css/tailwind.css` and `tailwind.config.js`: shared tokens/components compiled into local CSS.

Large existing files may be split only along these responsibilities. Business rules remain server-side and reusable helpers receive narrow inputs.

## Testing Strategy

### Domain and server tests

- route normalization and cart-icon visibility;
- image selection/order merge before and after upload;
- filename collision and invalid upload handling;
- product filters and preserved prices;
- order action eligibility remains enforced;
- dashboard counts match source queries;
- user/blog filters preserve existing authorization.

### Integration tests

- create/edit an inactive QA product with a newly uploaded image and verify `image_path` contains it after one save;
- verify the uploaded image is selected and primary after redirect;
- verify invalid upload reports the filename and does not silently lose state;
- exercise order filters and QRIS action visibility for each state;
- exercise product/blog/user filters with temporary QA records and cleanup.

### Browser QA

Use desktop, tablet, and 390 px mobile viewports for every Phase 1 page. Verify page identity, meaningful rendering, no framework overlay, console health, screenshots, keyboard focus, sidebar/drawer behavior, filters, forms, confirmations, and no overflow.

The cart icon is checked across shop and non-shop routes. Image upload is exercised through the real admin form. QA records, uploaded files, and sessions are removed afterward.

## Rollout

Implementation proceeds in reviewable slices:

1. shared tokens, components, and shell;
2. cart visibility and image-upload defect;
3. dashboard;
4. products;
5. orders;
6. blog and users;
7. full responsive/accessibility regression and deploy.

Each slice must keep the admin usable and preserve current permissions/data. Migration is added only if a proven UI requirement needs new persisted state; the redesign itself should not rewrite business data.

## Success Criteria

Phase 1 is complete when:

- a first-time operator can identify urgent work from the dashboard;
- common product/order/blog/user actions have one obvious entry point;
- a new product image attaches in one save with no second repository click;
- the storefront cart icon appears only on the shop page;
- every Phase 1 page works at 390 px, tablet, and desktop without overflow;
- keyboard, focus, labels, feedback, confirmations, and status text meet the requirements above;
- existing commerce, authentication, authorization, pricing, cart, checkout, QRIS, product, blog, and user regression tests pass;
- production and Tailnet smoke tests pass;
- no QA data or files remain.
