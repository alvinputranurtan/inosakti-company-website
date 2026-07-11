# Hermes Agentic Inventory Design

## Purpose

Allow the owner's private Telegram chat with Hermes to update the Inosakti
inventory using natural Indonesian. Hermes interprets the message, prepares a
reviewable action, and commits it only after the owner approves it, unless the
same message explicitly says `disetujui` and the request is unambiguous.

The integration must not give Hermes database credentials or unrestricted
database access.

## Scope

The first release supports:

- setting an absolute stock quantity, for example `ESP32 DOIT tinggal 4 pcs`;
- incrementing stock, for example `level shifter I2C tambah 5 pcs`;
- creating a product from a name and quantity;
- enriching a new or existing product with market data;
- selecting the enrichment scope in natural language:
  - `lengkapi data` or `lengkapi semua data`: price, image, and description;
  - `lengkapi harga`: price only;
  - `lengkapi gambar`: image only;
  - `lengkapi data kosong`: fill only fields that have no value.

Out of scope: automatic purchase ordering, supplier payments, multi-warehouse
inventory, and accepting stock commands from anyone other than the owner.

## Architecture

```text
Owner's Telegram DM
        |
        v
Hermes inventory skill
  - parse intent and approval marker
  - resolve product aliases
  - research/enrich only when requested
        |
        v
Authenticated Inosakti inventory API
  - validate and create draft action
  - apply approved mutation transactionally
  - write audit trail
        |
        v
Inosakti products, categories, and audit tables
```

The inventory API is a dedicated, server-side PHP endpoint. Hermes uses a
scoped bearer token stored outside the website repository. The endpoint accepts
requests only from Hermes and validates the owner identity supplied by the
Telegram integration; it does not expose database credentials or generic SQL.

## Message Handling

Hermes produces a structured action before any write:

```json
{
  "operation": "set_stock | add_stock | create_product | enrich_product",
  "product_match": {"id": 0, "confidence": 0},
  "quantity": 0,
  "enrichment": "all | price | image | empty | none",
  "approved_inline": false
}
```

`tinggal N` means set the final stock to `N`; `tambah N` means add `N` to the
current stock. Hermes must not commit when several products are plausible, no
product has a sufficient match confidence, a quantity is invalid, or a mutation
would make stock negative.

For a normal message, Hermes sends a concise summary containing an action ID.
The owner confirms by replying `setuju` to that summary. An inline word such as
`disetujui` authorizes immediate execution only when validation passes. Hermes
always sends the final result, including the product, stock before/after, and
the action ID.

## New Products and Drafts

A new item without a `lengkapi` instruction is created as a draft: supplied
name and stock are stored, text fields use safe empty defaults required by the
schema, price is zero, category may be unset, and `is_active` is false. The
draft is therefore absent from the public shop until the catalog data is ready.

The API generates a unique SKU and slug server-side. It does not infer price,
description, or image unless requested.

## Enrichment

When requested, Hermes finds multiple comparable Indonesian marketplace
listings. It must compare the product identity, key variant/specification, and
unit/count before calculating a price. Listings that cannot be normalized to a
comparable unit are excluded. The calculated reference purchase price is the
average of the eligible listings; selling price is the reference price plus
20%, rounded according to a documented currency rule.

For images, Hermes may use a suitable marketplace listing image as authorized
by the owner. The asset is downloaded, validated as an image, normalized to a
safe size/format, and composited with
`assets/img/frame.png`. The resulting image is stored in the product image
directory; the source URL and processing result are retained in the audit log.

For descriptions, Hermes uses the approved Inosakti structure:

1. Deskripsi Produk
2. Spesifikasi Produk
3. Penjelasan Spesifikasi Produk
4. Fungsi Utama Alat Ini
5. Contoh Penggunaan Nyata
6. Kenapa Beli di Inosakti
7. Closing call to action

Generated claims must be grounded in the matched product variant and research
sources. Missing or uncertain specifications are omitted rather than invented.

`all` may replace price, image, and description. `price` and `image` change
only their respective fields. `empty` changes only fields currently empty (or
price zero), preserving the existing catalog data.

## API and Persistence

The internal API will expose separate operations for product lookup, draft
creation, draft inspection, action approval, stock mutation, and enrichment.
Each write is transactional and protects against concurrent updates by reading
the current product row within the transaction before writing it.

New tables:

- `inventory_agent_actions`: pending/approved/applied/failed action, parsed
  payload, Telegram owner ID, original message, timestamps, and result.
- `inventory_stock_mutations`: product ID, action ID, mutation type, quantity,
  stock before/after, and timestamp.
- `inventory_enrichment_sources`: action/product ID, source type, source URL,
  normalized price/variant facts, and image processing metadata.

The existing `products` and `product_categories` tables remain the catalog
source of truth. Every request receives an idempotency key so a Telegram retry
cannot apply the same stock mutation twice.

## Security and Error Handling

- Only the configured private Telegram owner may create or approve actions.
- The API bearer token is scoped to inventory actions, stored outside version
  control, and compared securely by the server.
- Validation errors, uncertain matches, failed image downloads, insufficient
  price evidence, and negative stock all leave the catalog unchanged.
- Enrichment has a reviewable provenance record. The owner can see which fields
  changed and which sources were used before approving a normal action.
- Public product activation is never implicit for an unenriched draft.

## Verification

Tests will cover intent payload validation, owner authorization, idempotent
approval, absolute and incremental stock mutations, negative-stock rejection,
ambiguous product matching, draft visibility, enrichment scope behavior,
transaction rollback, and generated image validation. Manual end-to-end checks
will exercise ordinary approval and inline approval from the owner's Telegram
chat.
