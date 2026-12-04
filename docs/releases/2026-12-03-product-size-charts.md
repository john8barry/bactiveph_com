# December 3 product size charts

Four B Active products previously showed generic sizing help. This change adds the original JPEGs to the product dialogs and standalone guide, with transcribed measurements for screen readers. Related tracker: [issue 74](https://github.com/john8barry/bactiveph_com/issues/74). Medium customer-sizing impact.

| Product | WooCommerce ID | Source photo time | Size range |
| --- | --- | --- | --- |
| Flow Skort | 154 | 21.38.35 | S–XL |
| Mesh Flow Skort | 1349 | 21.38.32 | S–XL |
| Mesh Overlay Biker Skort | 1394 | 21.38.31 | S–XL |
| Cross-back Bra | 1493 | 21.38.30 | S–XL |

Both Flow illustrations say “The Flow Skort.” The black piped style maps to Flow Skort, and the blue pleated mesh style maps to Mesh Flow Skort. The Cross-back Bra artwork uses inches, including a 27–30 inch shoulder-to-hem length, and gives a 1–2 cm tolerance. John selected the original artwork with a visible note asking shoppers to confirm the length. Garment measurements have not been independently confirmed.

The four additions build on the eight November charts already installed on production and retained in this worktree. The shared renderer now places product-specific notes above the illustration, including Swing Skort’s existing numeric-selector guidance.

## Verification

Both theme copies passed PHP lint and matched byte for byte. All 42 size-guide tests passed. Public acceptance requires a matching original for each attachment, correct product and standalone views, visible bra guidance, the chooser and generic fallback, responsive browser checks, and five minutes of error monitoring.

## Rollback

The private December 3 recovery directory holds the immediately preceding production theme file, the exact installed candidate, and the release receipt. Compare the live hash to the receipt before restoring the saved file atomically. If the hash has changed, reverse the chart-specific differences against the current file and lint the result first. Purge the four product pages, the Swing Skort page, the chooser, and their selected size guides. Verify the four original generic-help paths and the existing Swing note. Remove only the four new JPEGs once references have been removed and their hashes match the receipt.

## Production result

Deployed and verified December 3, 2026, Mountain Time. The production theme file SHA-256 changed from `a18d60e4eba1a081218c171930af031e0189b18a87af1cd3818228e8922a03ee` to `0d43d5ae457e3758386506b53a5004f1ad6b27a3583c3ef62b9f4a78c5ea140c`. Public checks passed for 25 product dialogs, their selected standalone guides, the chooser, and two generic-help pages. All 12 attachments matched the served images byte for byte. The accessible descriptions for the 12 products matched the reviewed source on both surfaces. All 16 browser checks passed across the four new charts at 390×844 and 1280×900. The final server readback 303 seconds after installation matched the deployed file and found zero new critical errors across the three monitored logs.

Evidence and rollback files are in the sibling directory `bactiveph-size-charts-20261203-recovery`. The size-chart commit on `codex/size-charts-20261117` includes the eight November charts and four December additions. The chart registry and renderer in that commit match the deployed release.
