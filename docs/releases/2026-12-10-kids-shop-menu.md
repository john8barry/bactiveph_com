# Kids in the Shop menu

Deployed and verified on December 11, 2026. John approved the commit, push, pull request, and deployment subject to passing checks. Severity is low.

The desktop and mobile Shop menus share the collection list in `wordpress/wp-content/mu-plugins/bactiveph-sage-header.php`. Add Kids between Men and Accessories and link it to `/collections/kids/`. The production collection returned HTTP 200 and WooCommerce reported three products. Production already includes Accessories, so this change records the existing link in source and in both menu contracts.

The change affects the storefront header. It requires one MU plugin file and no database migration. The checked production file has SHA-256 `0840180bfebe54122a1a4bf928bbed2653622592e52820ba6ecd67857c5abfe6`. The implementation adds one line to that file.

## Local validation

PHP and JavaScript syntax checks, 33 header contract assertions, 6 footer contract assertions, 11 header behavior tests, and all five theme mirror comparisons passed. The exact production hash was read over SSH, and removing the proposed Kids line from the candidate restores that hash.

The existing test dependency tree reported high-severity advisories for transitive `source-map-js` and `undici`. The audit with development packages omitted reported zero advisories. These packages are part of the local test toolchain and are outside the deployed PHP file.

## Release and rollback

Follow the production backup and release procedure in the project access runbook. Verify the exact site and file hash again, retain a private copy of the current file, and stop on unexpected drift. Lint the candidate before replacing the file and invalidate affected storefront caches.

Verify that the new link appears once under Shop on desktop and mobile, opens the Kids collection, and leaves the existing menu items in their current relative order. Read back the deployed bytes and check for new critical PHP errors.

If rollback is needed, check that the deployed file still matches the installed candidate, atomically restore the verified preimage, invalidate affected caches, and read back both menus. If another writer changed the file, inspect the current version before removing the Kids link.

## Production receipt

The Sage header workflow passed on the reviewed commit `f1591f3d2037d8740c90e9c83e31cac73de1dfce`. The production release used the exact PHP file from that commit. [Draft PR #159](https://github.com/john8barry/bactiveph_com/pull/159) · [Sage header workflow](https://github.com/john8barry/bactiveph_com/actions/runs/48742314512)

The release verified all eight off-server backup archives across all six site components and retained the exact prior file. The new file was linted, installed atomically at 1:12 a.m. Mountain time, and read back with SHA-256 `623ed14df94d17a5462d98ef62b15ae8004fae93b790cb535aa397c5b3dfbc85`. The release cleared LiteSpeed's page cache.

Browser checks at desktop and mobile widths opened Shop, followed Kids to its three-product collection, and confirmed the full menu order. Independent ordinary requests verified the updated navigation on cache hits for the homepage, Shop, and Kids collection. Accessories and cart also returned the updated menu. The empty checkout request returned to the cart.

The installed bytes and retained rollback copies passed a separate readback. There were no new critical PHP errors during 68 seconds of monitoring. The shared production writer lock was released. Private backup and rollback receipts are retained outside the repository.
