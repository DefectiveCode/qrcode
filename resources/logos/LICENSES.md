# Bundled logos

These files are not covered by the package's MIT licence. Each keeps the licence and attribution of its source. Every `<name>.png` is rendered from `<name>.svg` by `tools/logos.php` (1024 px on the longest side, with alpha) and carries the same terms.

| File | Title | Author | Source | Licence | Attribution |
| --- | --- | --- | --- | --- | --- |
| `bitcoin.svg` | Bitcoin logo | Bitboy, Jonas Schnelli | [`src/qt/res/src/bitcoin.svg`](https://github.com/bitcoin/bitcoin/blob/master/src/qt/res/src/bitcoin.svg) in Bitcoin Core | Public domain, per Bitcoin Core's [`contrib/debian/copyright`](https://github.com/bitcoin/bitcoin/blob/master/contrib/debian/copyright) (the file's own header comment says MIT) | Bitcoin logo, public domain (Bitboy, Jonas Schnelli) |
| `lightning.svg` | Lightning bolt | Bitcoin Design Community | [`svg/filled/lightning.svg`](https://github.com/BitcoinDesign/Bitcoin-Icons/blob/main/svg/filled/lightning.svg) in Bitcoin Icons | [MIT](https://github.com/BitcoinDesign/Bitcoin-Icons/blob/main/LICENSE-MIT) | Lightning bolt from Bitcoin Icons, MIT |
| `ethereum.svg` | ETH diamond (black) | ethereum.org | [`eth-diamond-black.svg`](https://ethereum.org/images/assets/svgs/eth-diamond-black.svg) from [ethereum.org/en/assets](https://ethereum.org/en/assets/) | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) | ETH diamond by ethereum.org, CC BY 4.0, https://ethereum.org/en/assets/ |
| `monero.svg` | Monero logo | The Monero Project | [`images/monero-vector.svg`](https://github.com/monero-project/monero-gui/blob/master/images/monero-vector.svg) in monero-gui | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) | Monero logo by The Monero Project, CC BY-SA 4.0, https://creativecommons.org/licenses/by-sa/4.0/ |
| `bitcoin-cash.svg` | Bitcoin Cash logo (green circle) | bitcoincash.org | [`img/green/bitcoin-cash-circle.svg`](https://bitcoincash.org/img/green/bitcoin-cash-circle.svg) from [bitcoincash.org/graphics](https://bitcoincash.org/graphics/) | Display grant: "can be used for display in online services, retail establishments, press or other promotional purposes" | Bitcoin Cash logo, bitcoincash.org graphics |
| `dogecoin.svg` | Dogecoin logo | The Dogecoin Core developers | [`share/pixmaps/dogecoin256.svg`](https://github.com/dogecoin/dogecoin/blob/master/share/pixmaps/dogecoin256.svg) in Dogecoin Core | MIT ([`COPYING`](https://github.com/dogecoin/dogecoin/blob/master/COPYING), [`contrib/debian/copyright`](https://github.com/dogecoin/dogecoin/blob/master/contrib/debian/copyright)) | Dogecoin logo from Dogecoin Core, MIT |
| `swiss-cross.svg` | Swiss cross, 7 × 7 mm | SIC Ltd | `CH-Kreuz_7mm/CH-Kreuz_7mm.svg` in [swiss-cross-graphic-en.zip](https://www.six-group.com/dam/download/banking-services/standardization/qr-bill/swiss-cross-graphic-en.zip) | © SIC Ltd, published for QR-bill implementers | Swiss cross © SIC Ltd; for Swiss QR-bills only (SIX IG v2.3 §6.4) |

## Changes from the source files

- `bitcoin.svg`: the `<!DOCTYPE svg PUBLIC …>` line is removed, because `Logo` rejects any DOCTYPE. Nothing else differs.
- Every other SVG is byte-identical to its source.

## Terms that reach your rendered codes

- **Ethereum (CC BY 4.0) and Monero (CC BY-SA 4.0):** the licences ask for attribution wherever the mark is reproduced, which includes every QR code you render with it. Credit the mark with the attribution line above wherever the code is published, or turn the mark off with `typeLogoOverrides: ['crypto.ethereum' => false, 'crypto.monero' => false]` (or `typeLogos: false` for every type).
- **Dogecoin:** the coin face is drawn from Atsuko Sato's 2010 photograph of Kabosu. Dogecoin Core's MIT licence cannot cover that photograph, whose rights were reportedly sold in 2024, so the chain of rights is unverified. The Dogecoin Foundation also holds EU trademarks on the name and logos.
- **Bitcoin Cash:** the grant is informal and names no rights holder.
- **Lightning:** this is a generic lightning bolt from Bitcoin Icons. The Lightning Network has no owner and no official logo.
- **Swiss cross:** it may only be used on Swiss QR-bill codes, at the fixed 7 × 7 mm on 46 × 46 mm geometry and in black and white ([Swiss Implementation Guidelines for the QR-bill v2.3](https://www.six-group.com/dam/download/banking-services/standardization/qr-bill/ig-qr-bill-v2.3-en.pdf)). `SwissQrBill::overlay()` is the only place the package draws it.

None of these marks implies endorsement by its owner. Brands without a bundled file (Polygon, BNB Smart Chain, Arbitrum, Optimism, Base, Avalanche, Solana, Litecoin, Pix, PromptPay, UPI, Tether, USDC) can be supplied through `typeLogoOverrides`.
