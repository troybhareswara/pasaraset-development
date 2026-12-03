# Brand Identity — Pasar Aset

The design foundation for the PasarAset website. Source: the brand identity folder on Google Drive,
copied to `design-system/pasaraset/brand/`. Everything below comes from the official PDF unless marked *(recommendation)*.

> **Correction (2026-12-02):** an earlier version of this file said the PDF had 1 page and that colors and fonts were
> unconfirmed. The PDF has **7 pages**, and pages 2–3 define the official palette, typography and logo set. This version reflects them.

---

## 1. Source files

| File | Contents |
|---|---|
| `brand/PASAR ASET BRAND IDENTITY.pdf` | 7 pages, 16:9 (see §2) |
| `brand/LOGO PASAR ASET BRANDING.psd` | Master Photoshop file, 193 MB. **Not stored in Git** (over GitHub's 100 MB limit). |
| `brand/logo/PASAR ASET LOGO.psd` | Logo PSD, 17 MB. Not stored in Git. |
| `brand/logo/Artboard 1–5.png` | Logo exports, 1080×1080, transparent (see §4) |
| `public/images/brand/` | Web-ready assets cut from the artboards: trimmed logos, favicon/app icons, default OG image |

Original folder: <https://drive.google.com/drive/folders/1km2c-2-R4tuBCL45_guevxNTzcSL4BjP>

## 2. What the PDF contains

| Page | Content |
|---|---|
| 1 | Cover: horizontal logo over a dark building façade |
| 2 | **Brand elements**: logo construction grid, official color palette, typography, meaning of the monogram and cube |
| 3 | **Logo set**: main logo, logo with text, icon logo (dark and light), alternate logo |
| 4 | Mockups: gold monogram signage on a dark building, reception wall |
| 5 | Mockup: black business card with gold foil |
| 6 | **Website mockup — hero**: night villa photo, serif headline in two tones, gold buttons |
| 7 | **Website mockup — featured listings**: tall photo cards, large serif numerals, round gold arrow buttons |

---

## 3. Brand meaning (PDF p. 2)

- **Geometric monogram**: the logo is built on the letter P as one solid, integrated geometric symbol. Its firm structure
  represents a strong foundation, stability, and order in building asset value.
- **Cube dimension**: a square with a dimensional side creates a solid, layered impression. It symbolizes a solid
  foundation, security, and a structured asset ecosystem.

Mood across all pages: **dark, solid, premium; gold is the only accent.**

---

## 4. Logo (PDF p. 3)

| Name in PDF | File | Use on the web |
|---|---|---|
| Main logo: badge (gold P on charcoal cube) | inside `Artboard 1/3` | Favicon, app icon |
| Main logo: gold monogram | `Artboard 2.png` → `public/images/brand/logo-mark-gold.png` | Admin light mode, watermark |
| Main logo: white monogram | `Artboard 5.png` → `logo-mark-white.png` | Over photos |
| Main logo with text (horizontal) | `Artboard 3.png` → `logo-horizontal-white.webp` | **Website header**, admin, OG image |
| Main logo with text (stacked) | `Artboard 1.png` → `logo-stacked-white.png` | **Website footer** |
| Icon logo (dark / light) | dark: `icon-*.png`; light: black monogram `Artboard 4.png` on `#F2F2F2` | Favicon; printed matter |
| Alternate logo (stacked, optional divider line) | not exported yet | — |

Rules *(recommendation)*: clear space ≥ 2× the small accent square; horizontal logo ≥ 120 px wide; never recolor the gold,
stretch, add shadows/outlines, or retype the wordmark.

---

## 5. Color (PDF p. 2 — official)

| Swatch | Hex | Web token | Role |
|---|---|---|---|
| Off-white | **#F2F2F2** | `offwhite` | Main text on dark; light backgrounds in print |
| Deep black-brown | **#110D03** | `charcoal-950` | Page canvas |
| Charcoal | **#252422** | `charcoal-900` | Surfaces: cards, panels |
| Gold gradient | **#F8E9A6 → #C8A149 → #FFF0B0** | `gold-200` / `gold-500` / `gold-100`, utility `bg-gold-metal` | Accent, primary buttons, logo |

Derived UI tones (not in the PDF): `gold-300 #E6CF86` (gold text on dark), `gold-400 #D8B864` (focus/hover),
`charcoal-800 #2E2C29` (inputs), muted text `stone-400` and up.

### Contrast rules (WCAG AA)
| Pair | Ratio |
|---|---|
| `#F2F2F2` on `#110D03` / `#252422` | 17.3 / 13.9 ✅ |
| `gold-300` on `#110D03` / `#252422` | 12.6 / 10.1 ✅ |
| `gold-500` on `#110D03` / `#252422` | 8.0 / 6.4 ✅ |
| `#110D03` text on any part of the gold gradient | ≥ 8.0 ✅ (gold buttons always use dark text) |
| `stone-400` on `#252422` | 6.2 ✅ — the lowest gray allowed for text (`stone-500` is 4.0 ❌) |

---

## 6. Typography

| Use | Font | Source |
|---|---|---|
| UI, navigation, body, labels, prices in lists | **Montserrat** (Regular/Medium/Semibold/Bold) | **Official — PDF p. 2.** Self-hosted (`@fontsource-variable/montserrat`). |
| Headlines, card titles, large numerals, featured prices | **Cormorant Garamond** | The PDF's website mockups (p. 6–7) use an elegant high-contrast serif for headlines. Cormorant Garamond is the closest open match. Self-hosted. Use **lining numerals** (`lining-nums`) — its default old-style figures make "01" read as "OI". |

- Navigation: Montserrat uppercase with wide letter spacing and `|` separators (as in the mockups).
- Small uppercase labels ("FEATURED" in the mockup → `kicker` utility) are used on cards and a few markers only, not above every section.

---

## 7. Website design language (PDF p. 6–7)

- **Fully dark theme** on `#110D03`, surfaces `#252422`, hairline dividers (white at 10%).
- **Hero**: full-height night/dusk property photo; two-tone serif headline (first sentence off-white, second gold);
  the header sits transparently on the photo and turns solid on scroll.
- **Buttons**: solid gold gradient (primary) and gold outline (secondary); round gold arrow buttons for carousels.
- **Featured listings**: tall full-bleed photo cards, label top-left, serif title, gold price, large serif numeral `01`,
  a `01 / 03` counter with prev/next arrows.
- **Imagery**: warm-lit properties at dusk or night, dark and moody (also p. 4–5). Gold never tints photos.
- **Geometry** *(recommendation)*: small corner radii (the logo has no curves); the 45° cut corner from the monogram
  is used sparingly (closing CTA panel).

---

## 8. Implementation status

- **2026-12-02 — applied.** Full dark theme, official palette, Montserrat + Cormorant Garamond, logo set, favicon and OG image,
  mockup-based home page (hero, featured carousel), dark admin panel with the gold palette.
  Tokens: `resources/css/app.css`. Component rules: `design-system/pasaraset/MASTER.md` → "Brand Overrides".
- Site language: Indonesian. A language switcher (Indonesian/English) is a possible later feature — not built yet.

### Assets to request from the designer
- [ ] **SVG** versions of all logo variants.
- [ ] The **alternate logo** (stacked with divider) exported as PNG/SVG.
- [ ] A **dark-wordmark** horizontal logo for light backgrounds (print, documents).
- [ ] The exact headline serif used in the website mockup, if it differs from Cormorant Garamond.
- [ ] Night/dusk photos of real listings for the hero (upload in Pengaturan Situs → hero image).
