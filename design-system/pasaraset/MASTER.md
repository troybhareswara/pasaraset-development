# Design System Master File — PasarAset

## ⚠️ Brand Overrides (MENGALAHKAN semua saran skill di bawah)

> Sumber: **`design-system/pasaraset/brand.md`** — PDF brand identity resmi (7 halaman): palet & tipografi hlm. 2,
> mockup website hlm. 6–7. Diterapkan 2026-12-02. Jika bagian "Global Rules" dst. di bawah bertentangan, **blok ini yang berlaku**.
> Token di `resources/css/app.css` (`@theme`). Komponen **hanya** memakai token, tanpa hex mentah.

### Konsep
**Diperbarui 2026-12-08 (redesign Figma, ARSITEKTUR #28):** header, hero, kepala katalog, langkah, dan footer tetap gelap; katalog, detail listing, kartu, dan pita Pilihan/Baru ditambahkan memakai permukaan terang (`surface-light` #F2F2F2, `surface-white`), teks tinta, emas tua `gold-700` untuk teks emas di latar terang, radius 2 px. Bagian di bawah ini menjelaskan konsep awal.

**Tema gelap penuh, mewah & tenang — mengikuti mockup website di PDF.** Kanvas `#110D03`, permukaan `#252422`,
garis rambut putih 10%, emas satu-satunya aksen. Foto properti malam/senja hangat sebagai pusat perhatian.

### Token warna (resmi PDF + turunan)
| Peran | Token | Nilai / kontras |
|---|---|---|
| Kanvas halaman | `charcoal-950` | `#110D03` (resmi) |
| Permukaan (kartu, panel) | `charcoal-900` | `#252422` (resmi); input `charcoal-800` |
| Teks utama | `offwhite` | `#F2F2F2` (resmi) — 17.3:1 / 13.9:1 |
| Teks redup | `stone-300` / `stone-400` | minimal `stone-400` (6.2:1 di permukaan); `stone-500` tidak untuk teks |
| Aksen / teks emas | `gold-300` (teks), `gold-500` (garis, ikon) | 12.6:1 / 8.0:1 di kanvas |
| Tombol primer | `bg-gold-metal` (#F8E9A6 → #C8A149 → #FFF0B0) + teks `charcoal-950` | ≥ 8:1 |
| Fokus | `outline-gold-400` | 10:1 |
| Status | Tersedia `emerald-300` · Booking `orange-300` (beda dari emas) · Selesai label terang | diredam (latar 10%) |

### Tipografi
- **Montserrat** (resmi PDF) untuk UI, isi, navigasi (kapital + spasi lebar + pemisah `|`), label.
- **Cormorant Garamond** (serif mockup) untuk judul (`heading`), judul kartu, angka besar `01`, harga sorotan — selalu `lining-nums`.
- Label kecil kapital (`kicker`) hanya di kartu & beberapa penanda — bukan eyebrow di atas setiap section.

### Komponen (ringkas)
- **Tombol**: `btn-primary` (emas metalik), `btn-outline` (garis emas), `btn-secondary` (garis putih), `btn-round` (panah bulat).
- **Header**: transparan di atas hero beranda, solid saat digulir; logo horizontal putih; CTA `btn-outline` "Hubungi Kami".
- **Hero**: foto penuh tinggi layar, judul serif dua warna (kalimat pertama putih, sisanya emas — diatur dari Pengaturan Situs).
- **Pencarian**: tab kapital bergaris bawah emas + bar gelap bergaris emas tipis.
- **Properti Pilihan**: carousel kartu tinggi 3:4 foto penuh, angka serif besar, panah bulat + penghitung `01 / 03`.
- **Card**: `charcoal-900`, ring putih 6%, judul serif, harga `gold-300`; hover naik 4 px + ring emas.
- **Form**: utility `field` (latar `charcoal-800`, fokus emas). `color-scheme: dark`.
- **Gerak**: 300–1000 ms ease-out-quint (lebih lambat = tenang), zoom foto halus saat hover, `prefers-reduced-motion` dihormati.
- **z-index**: header 30, bar WA mobile 30, sheet/menu 40, lightbox 50.

---

# (Output asli skill di bawah — hanya rujukan; lihat override di atas)

> **LOGIC:** When building a specific page, first check `design-system/pages/[page-name].md`.
> If that file exists, its rules **override** this Master file.
> If not, strictly follow the rules below.

---

**Project:** PasarAset
**Generated:** 2026-11-22 09:42:23
**Category:** Real Estate/Property
**Design Dials:** Variance 3/10 (Centered / Minimal) | Motion 3/10 (Subtle) | Density 4/10 (Standard)

---

## Global Rules

### Color Palette

| Role | Hex | CSS Variable |
|------|-----|--------------|
| Primary | `#0F766E` | `--color-primary` |
| On Primary | `#FFFFFF` | `--color-on-primary` |
| Secondary | `#14B8A6` | `--color-secondary` |
| Accent/CTA | `#0369A1` | `--color-accent` |
| Background | `#F0FDFA` | `--color-background` |
| Foreground | `#134E4A` | `--color-foreground` |
| Muted | `#E8F0F3` | `--color-muted` |
| Border | `#99F6E4` | `--color-border` |
| Destructive | `#DC2626` | `--color-destructive` |
| Ring | `#0F766E` | `--color-ring` |

**Color Notes:** Trust teal + professional blue

### Typography

- **Heading Font:** Cinzel
- **Body Font:** Josefin Sans
- **Mood:** real estate, luxury, elegant, sophisticated, property, premium
- **Google Fonts:** [Cinzel + Josefin Sans](https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Josefin+Sans:wght@300;400;500;600;700&display=swap)

**CSS Import:**
```css
@import url('https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Josefin+Sans:wght@300;400;500;600;700&display=swap');
```

### Spacing Variables

*Density: 4/10 — Standard*

| Token | Value | Usage |
|-------|-------|-------|
| `--space-xs` | `4px` / `0.25rem` | Tight gaps |
| `--space-sm` | `8px` / `0.5rem` | Icon gaps, inline spacing |
| `--space-md` | `16px` / `1rem` | Standard padding |
| `--space-lg` | `24px` / `1.5rem` | Section padding |
| `--space-xl` | `32px` / `2rem` | Large gaps |
| `--space-2xl` | `48px` / `3rem` | Section margins |
| `--space-3xl` | `64px` / `4rem` | Hero padding |

### Shadow Depths

| Level | Value | Usage |
|-------|-------|-------|
| `--shadow-sm` | `0 1px 2px rgba(0,0,0,0.05)` | Subtle lift |
| `--shadow-md` | `0 4px 6px rgba(0,0,0,0.1)` | Cards, buttons |
| `--shadow-lg` | `0 10px 15px rgba(0,0,0,0.1)` | Modals, dropdowns |
| `--shadow-xl` | `0 20px 25px rgba(0,0,0,0.15)` | Hero images, featured cards |

---

## Component Specs

### Buttons

```css
/* Primary Button */
.btn-primary {
  background: #0369A1;
  color: white;
  padding: 12px 24px;
  border-radius: 8px;
  font-weight: 600;
  transition: all 200ms ease;
  cursor: pointer;
}

.btn-primary:hover {
  opacity: 0.9;
  transform: translateY(-1px);
}

/* Secondary Button */
.btn-secondary {
  background: transparent;
  color: #0F766E;
  border: 2px solid #0F766E;
  padding: 12px 24px;
  border-radius: 8px;
  font-weight: 600;
  transition: all 200ms ease;
  cursor: pointer;
}
```

### Cards

```css
.card {
  background: #F0FDFA;
  border-radius: 12px;
  padding: 24px;
  box-shadow: var(--shadow-md);
  transition: all 200ms ease;
  cursor: pointer;
}

.card:hover {
  box-shadow: var(--shadow-lg);
  transform: translateY(-2px);
}
```

### Inputs

```css
.input {
  padding: 12px 16px;
  border: 1px solid #E2E8F0;
  border-radius: 8px;
  font-size: 16px;
  transition: border-color 200ms ease;
}

.input:focus {
  border-color: #0F766E;
  outline: none;
  box-shadow: 0 0 0 3px #0F766E20;
}
```

### Modals

```css
.modal-overlay {
  background: rgba(0, 0, 0, 0.5);
  backdrop-filter: blur(4px);
}

.modal {
  background: white;
  border-radius: 16px;
  padding: 32px;
  box-shadow: var(--shadow-xl);
  max-width: 500px;
  width: 90%;
}
```

---

## Style Guidelines

**Style:** Exaggerated Minimalism

**Keywords:** Bold minimalism, oversized typography, high contrast, negative space, loud minimal, statement design

**Best For:** Fashion, architecture, portfolios, agency landing pages, luxury brands, editorial

**Key Effects:** font-size: clamp(3rem 10vw 12rem), font-weight: 900, letter-spacing: -0.05em, massive whitespace

### Page Pattern

**Pattern Name:** Marketplace / Directory

- **Conversion Strategy:** Search bar is the CTA. Reduce friction to search. Popular searches suggestions.
- **CTA Placement:** Hero Search Bar + Navbar 'List your item'
- **Section Order:** 1. Hero (Search focused), 2. Categories, 3. Featured Listings, 4. Trust/Safety, 5. CTA (Become a host/seller)

---

## Motion

**Page Transition** (Subtle) — Trigger: route change | Duration: 200-300ms | Easing: `power1.inOut`

```js
gsap.to(main, { opacity: 0, duration: 0.2, onComplete: () => { navigate(); gsap.fromTo(main, { opacity: 0 }, { opacity: 1, duration: 0.2 }); } });
```

**Framework notes:** Pair with the router's transition hooks (Next.js App Router transitions, React Router's useNavigate, Vue Router's beforeEach/afterEach)

- ✅ Preload the destination route's critical assets before the exit tween finishes
- ❌ Don't block navigation on animation; cap exit duration at ~250ms so the app never feels unresponsive
- ⚡ Exit animation should always resolve faster than entrance (asymmetric timing) so back/forward feels snappy

---

## Anti-Patterns (Do NOT Use)

- ❌ Poor photos
- ❌ No virtual tours

### Additional Forbidden Patterns

- ❌ **Emojis as icons** — Use SVG icons (Heroicons, Lucide, Simple Icons)
- ❌ **Missing cursor:pointer** — All clickable elements must have cursor:pointer
- ❌ **Layout-shifting hovers** — Avoid scale transforms that shift layout
- ❌ **Low contrast text** — Maintain 4.5:1 minimum contrast ratio
- ❌ **Instant state changes** — Always use transitions (150-300ms)
- ❌ **Invisible focus states** — Focus states must be visible for a11y

---

## Pre-Delivery Checklist

Before delivering any UI code, verify:

- [ ] No emojis used as icons (use SVG instead)
- [ ] All icons from consistent icon set (Heroicons/Lucide)
- [ ] `cursor-pointer` on all clickable elements
- [ ] Hover states with smooth transitions (150-300ms)
- [ ] Light mode: text contrast 4.5:1 minimum
- [ ] Focus states visible for keyboard navigation
- [ ] `prefers-reduced-motion` respected
- [ ] Responsive: 375px, 768px, 1024px, 1440px
- [ ] No content hidden behind fixed navbars
- [ ] No horizontal scroll on mobile
