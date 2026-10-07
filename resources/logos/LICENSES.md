# Bundled logos

These files are not covered by the package's MIT licence. Each keeps the licence and attribution of its source.

| File | Title | Author | Source | Licence | Attribution |
| --- | --- | --- | --- | --- | --- |
| `swiss-cross.svg` | Swiss cross, 7 × 7 mm | SIC Ltd | `CH-Kreuz_7mm/CH-Kreuz_7mm.svg` in [swiss-cross-graphic-en.zip](https://www.six-group.com/dam/download/banking-services/standardization/qr-bill/swiss-cross-graphic-en.zip) | © SIC Ltd, published for QR-bill implementers | Swiss cross © SIC Ltd; for Swiss QR-bills only (SIX IG v2.3 §6.4) |

The Swiss cross may only be used on Swiss QR-bill codes, at the fixed 7 × 7 mm on 46 × 46 mm geometry and in black and white ([Swiss Implementation Guidelines for the QR-bill v2.3](https://www.six-group.com/dam/download/banking-services/standardization/qr-bill/ig-qr-bill-v2.3-en.pdf)). `SwissQrBill::overlay()` is the only place the package draws it.
