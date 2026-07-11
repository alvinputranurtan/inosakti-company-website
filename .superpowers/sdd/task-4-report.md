# Task 4 report

## Completed

- Added enrichment field scope helpers and the 20%-markup, nearest-hundred sale-price rule.
- Added approval-time enrichment writes with source audit rows for price, image, and description sources. `empty` preserves populated catalog fields and `is_active` is never included in enrichment updates.
- Added HTTPS-only, redirect-disabled, capped image downloads; image content is validated, cover-cropped, framed, and stored as a `0640` WebP under the agent upload directory.
- Added GD and cURL support to the web image and ensured the agent upload directory is created and owned by `www-data` at startup.

## Validation

- `docker compose build web` passed.
- `docker compose up -d web` passed.
- `docker compose exec -T web php tests/inventory_agent_domain_test.php` passed.
- `docker compose exec -T web php -m | grep -x gd` printed `gd`.
- PHP lint passed for the changed inventory files.

## Concern

No live marketplace image was fetched: validation was intentionally limited to local/container checks.

## Security review remediation (2026-07-11)

- Restricted all enrichment source URLs to an explicit Indonesian marketplace allowlist (`tokopedia.com`, `shopee.co.id`, `bukalapak.com`, `blibli.com`, and `lazada.co.id`) and their subdomains. Source URLs reject credentials; image fetches also reject non-443 ports.
- Before every image fetch, resolves the approved hostname and rejects loopback, private, link-local, multicast, unspecified, documentation, benchmark, shared, and other reserved IPv4/IPv6 ranges. cURL is pinned with `CURLOPT_RESOLVE` to the vetted public addresses; redirects remain disabled.
- Description enrichment now requires one or more marketplace source records (`description_sources`, or the compatible `description_source_url`) and writes provenance rows inside the transaction before catalog updates.
- Added pre-GD limits of 10,000 pixels per dimension and 20,000,000 total pixels. Generated output names now use a 128-bit `random_bytes()` suffix in addition to the timestamp.

## Security validation

- `DB_ROOT_PASS=not-used docker compose build web` passed. (The unset variable otherwise prevents Compose from parsing its database service.)
- `DB_ROOT_PASS=not-used docker compose run --rm --no-deps --entrypoint php web tests/inventory_agent_domain_test.php` passed, including host allowlist/private-resolution rejection, missing description provenance, oversized dimensions, and unique output-name regression cases.
- `DB_ROOT_PASS=not-used docker compose run --rm --no-deps --entrypoint php web -m | grep -x gd` printed `gd`.
- Containerized PHP lint passed for `inc/inventory_image.php`, `inc/inventory_repository.php`, and `tests/inventory_agent_domain_test.php`.

## P2 IPv6 SSRF re-review remediation (2026-07-11)

- Extended IPv6 address screening to reject the documentation prefix `2001:db8::/32` and deprecated site-local prefix `fec0::/10`, while retaining loopback, unique-local, link-local, multicast, and unspecified exclusions.
- Added domain-test regressions proving both address classes are rejected by host validation before any cURL request is made.
- Rebuilt the web image; the containerized domain test and PHP lint for the changed image validator and test passed.
