# Product Purchase, Web, and Shopee Pricing Design

## Goal

Reduce product-pricing input to one primary value, the purchase price, while preserving an intended 20% web margin and protecting that margin against an estimated 8% Shopee deduction. Both generated selling prices remain editable for exceptional cases.

## Scope

This change applies to catalog products managed through `admin/products.php`.

It adds:

- a purchase price per product;
- a web selling price recommendation with optional manual override;
- a Shopee selling price recommendation with optional manual override;
- server-side and browser-side calculation using identical rules;
- warnings when a manual price falls below its safe recommendation;
- a global safe Shopee deduction rate initially set to 8%.

It does not change checkout calculations, payment processing, Shopee integrations, or existing product prices automatically.

## Pricing Rules

All recommendations are rounded upward to the nearest Rp250:

```text
round_up_250(value) = ceil(value / 250) * 250
```

The recommended web price targets a 20% markup over purchase price:

```text
recommended_web_price = round_up_250(purchase_price * 1.20)
```

The recommended Shopee price uses gross-up so that an 8% deduction leaves approximately the selected web price:

```text
recommended_shopee_price = round_up_250(web_price / (1 - 0.08))
```

Example for a Rp100,000 purchase price:

```text
recommended_web_price    = Rp120,000
recommended_shopee_price = Rp130,500
estimated_shopee_net     = Rp120,060
```

The Shopee recommendation is based on the actual selected web price, including a manual web-price override.

## Data Model

Add two decimal columns to `products`:

- `purchase_price DECIMAL(12,2) NULL`
- `shopee_price DECIMAL(12,2) NULL`

The existing `products.price` column remains the authoritative web/storefront price. This preserves compatibility with the catalog, cart, checkout, order items, and existing reports.

The global safe Shopee deduction rate is stored in a commerce settings table rather than duplicated per product:

```text
commerce_settings.setting_key = shopee_safe_fee_percent
commerce_settings.setting_value = 8
```

The application must use 8% as a safe fallback if the setting row is missing or invalid.

An administrator can update this one global percentage from the product-management page. Changing it does not rewrite saved Shopee prices; it updates recommendations and warning states the next time products are viewed or edited.

Existing products retain their current `price`. Their new purchase and Shopee prices remain null until an administrator enters a purchase price or explicitly saves those values.

## Pricing Domain Module

Create a focused pricing helper that exposes:

```php
product_price_round_up(float $value, int $increment = 250): float
product_price_recommend_web(float $purchasePrice, float $marginPercent = 20): float
product_price_recommend_shopee(float $webPrice, float $feePercent = 8): float
product_price_margin_percent(float $purchasePrice, float $sellingPrice): ?float
product_price_is_below_recommendation(float $actual, float $recommended): bool
```

The module is the source of truth for validation and server-side recommendations. JavaScript mirrors these rules only for immediate form previews.

Invalid negative prices are rejected. Empty purchase price is represented as null for legacy products. A fee percentage must be at least 0 and below 100.

## Admin Form Behavior

The existing price field becomes “Harga Web”. The pricing section contains:

1. `Harga Beli`
2. `Harga Web`
3. `Harga Shopee`

The page also contains a separate global “Prediksi Potongan Shopee” setting, defaulting to 8%. It is saved independently from an individual product so routine product entry still requires only the purchase price.

When Harga Beli changes:

- the recommended web and Shopee prices are recalculated;
- fields that have not been manually overridden are filled automatically;
- manually overridden fields keep their values and receive an updated warning if below the recommendation.

When Harga Web changes:

- its manual override state is recorded in the browser;
- the Shopee recommendation is recalculated from the selected web price;
- an untouched Shopee field updates automatically;
- a manually overridden Shopee field remains unchanged and is re-evaluated against the new recommendation.

When Harga Shopee changes, it becomes a manual override.

Each selling-price field provides a “Gunakan Harga Rekomendasi” action. Using it replaces the current value with the recommendation and clears the manual override state.

The form displays:

- recommended price;
- estimated markup or Shopee net proceeds;
- a warning when web price is below the 20% recommendation;
- a warning when Shopee price is below the safe gross-up recommendation.

## Save Semantics

On POST, the server:

1. parses purchase, web, and Shopee prices;
2. rejects negative or malformed values;
3. loads the safe Shopee fee rate;
4. calculates both recommendations using the domain helper;
5. accepts explicit custom selling prices, including values below recommendation;
6. stores purchase price as null when omitted;
7. preserves the existing web price for a legacy product when purchase price is omitted;
8. records the selected web and Shopee prices.

Warnings do not block saving because manual overrides are an explicit requirement. The server never silently replaces a submitted custom price.

For a newly created product with a purchase price but blank selling prices, the server fills both recommendations. For a new product without a purchase price, the existing requirement for an explicit web price remains.

## Product List and Detail Display

The admin product table and detail view show:

- purchase price, or “Belum diisi”;
- web price;
- Shopee price, or “Belum dihitung”;
- warning badges when either selling price is below recommendation.

The public storefront continues to display only `products.price`. Shopee price is an internal reference and is not exposed publicly.

## Migration and Compatibility

Create the next schema migration to:

- add nullable `purchase_price` and `shopee_price` columns;
- create `commerce_settings` if it does not exist;
- insert the default `shopee_safe_fee_percent = 8` setting idempotently;
- register the migration in `schema_migrations`.

No existing product prices are rewritten. The migration is safe to rerun.

## Testing

Domain tests cover:

- Rp50,679 rounds upward to Rp50,750;
- an exact Rp250 value remains unchanged;
- purchase price to 20% web recommendation;
- web price to 8% Shopee gross-up recommendation;
- custom web price becomes the basis of the Shopee recommendation;
- below-recommendation warning checks;
- invalid negative prices and invalid fee percentages.

Integration tests cover:

- migration columns and default fee setting;
- saving a product with only purchase price fills both recommendations;
- custom web and Shopee prices are preserved;
- a legacy product with null purchase price keeps its existing web price;
- the public storefront still reads the existing `price` column.

Browser verification covers automatic field updates, manual override persistence, recommendation reset buttons, warning visibility, and mobile/desktop form layout.

## Deployment

Apply the migration before deploying the updated admin page. Copy/build the updated application into `inosakti-cloud-web`, run PHP lint and pricing tests, verify an isolated QA product through create/edit/delete, then smoke-test the public storefront, production admin login, and Tailnet access. QA data must be removed after verification.
