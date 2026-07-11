# Task 5 report

## Completed

- Added UUID-v4 idempotency-key validation at the API boundary and retained the repository-level guard for non-HTTP callers.
- Replaying an applied action returns its persisted result; replaying a failed or rejected action now produces the API's existing `409` response path.
- Extended API coverage with an approval-twice assertion, including a direct read of the temporary database product row to prove exactly one stock mutation.
- Kept the mutating assertion behind `INOSAKTI_TEST_ALLOW_INVENTORY_MUTATION=1`, so it cannot alter a non-test database accidentally.

## Validation

- Built an isolated `inventory-task5-web` image.
- Started disposable MariaDB and PHP containers with distinct names, network, database, credentials, and no production volume.
- Loaded only the core schema plus migrations `024_stock_opname_20260711.sql` and `028_inventory_agent.sql` into that temporary database.
- Ran `tests/inventory_agent_api_test.php` twice with assertions enabled and mutation testing enabled; both runs printed `Inventory API preview passed.`
- PHP lint passed for `tests/inventory_agent_api_test.php`, `inc/inventory_repository.php`, and `api/inventory-agent.php`.

## Environment note

The project Apache vhost does not forward the `Authorization` request header to PHP, so the disposable test used PHP's built-in server to exercise the same API code. This pre-existing vhost issue is outside Task 5's requested files and was not changed.

## Review follow-up

- Added explicit `reply` and `inline` approval modes. Reply approval now writes only `approved_at`; inline approval writes both `approved_at` and `applied_at`.
- Extended the disposable API test to prove those persisted timestamp semantics, require the complete repeated approval response to equal the persisted original, and replay a directly persisted failed action. The terminal replay returns HTTP 409 while leaving its status, timestamps, and mutation count unchanged.
- Rebuilt the isolated web image and ran the mutation-enabled API test twice; both runs passed. PHP lint also passed for all three Task 5 source/test files.
