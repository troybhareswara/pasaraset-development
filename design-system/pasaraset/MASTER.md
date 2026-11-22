# Design System Master File — PasarAset

## ⚠️ Brand Overrides (MENGALAHKAN semua saran skill di bawah)

> Sumber: ARSITEKTUR.md §9. Jika bagian "Global Rules" dst. di bawah bertentangan dengan blok ini, **blok ini yang berlaku**.
> Token diimplementasikan di `resources/css/app.css` (`@theme`). Komponen **hanya** memakai token, tanpa hex mentah.

### Yang ditolak dari output skill (dan alasannya)
| Saran skill | Diganti dengan | Alasan |
|---|---|---|
| Teal `#0F766E` + biru `#0369A1` | **Hijau brand** `brand-50…950` (primary `brand-600`) | Warna brand owner (§9.2), satu warna aksen saja |
| Latar `#F0FDFA`, border teal | Netral **stone** (latar `stone-50`, card putih, border `stone-200`) | Nuansa hangat Bali, foto jadi fokus |
| Cinzel / Josefin Sans | **Plus Jakarta Sans** (self-host, heading & body) | §9.3; Cinzel kapital dekoratif sulit dibaca untuk harga/spesifikasi |
| "Exaggerated Minimalism" (judul 12rem, weight 900) | **Minimal & rapi**: skala 36/30/24/20/18, weight 600–700 | Foto properti adalah bintang, bukan tipografi raksasa |
| GSAP page transition | **Tanpa** library animasi; transisi CSS 150–250 ms | Halaman server-rendered, Alpine saja; dial motion 3 = halus |
| Bayangan `shadow-md` di card, hover `translateY` + shadow-lg | **Border 1px** `stone-200`; hover: border `brand-300` + `shadow-sm` + naik 2px | §9.4 "border tipis > bayangan tebal" |
| Modal `backdrop-filter: blur` | Scrim gelap solid (`stone-950/80`), tanpa blur | §9.4 melarang glassmorphism |
| Section "Trust/Safety" + "Become a seller" | Ikuti §6.2 (Pilihan, Terbaru, Wilayah, Cara membeli 3 langkah, CTA WA) | Satu owner, tanpa statistik/testimoni palsu |

### Yang dipertahankan dari skill
- Pola **Marketplace/Directory**: kotak pencarian di hero adalah CTA utama.
- Dial: variance 3 (rata tengah/minimal), motion 3 (halus), density 4 (spasi standar 4–64 px, kelipatan 4/8).
- Radius: tombol & input **8 px** (`rounded-lg`), card **12 px** (`rounded-xl`). Modal/lightbox tanpa radius besar.
- Input: padding 12×16, font 16 px (hindari auto-zoom iOS), fokus = border brand + ring.
- Pre-Delivery Checklist di bagian bawah file ini.

### Token warna
| Peran | Token Tailwind | Nilai |
|---|---|---|
| Primary (tombol, link) | `brand-600` | `#2A734E` — teks putih 5.74:1 |
| Primary hover/pressed | `brand-700` | `#235C40` — 7.85:1 |
| Tint lembut (badge, latar pilihan aktif) | `brand-50` / `brand-100` | `#F1F8F3` / `#DCEFE2` |
| Footer | `brand-950` latar, teks `stone-300` (11.2:1), heading putih | |
| Latar halaman | `stone-50` | |
| Permukaan (card, panel) | `white` | |
| Border | `stone-200` (hover `brand-300`) | |
| Teks utama / sekunder | `stone-900` (16.7:1) / `stone-600` (7.3:1) | |
| Status Tersedia | `brand-50` + teks `brand-700` (7.27:1) | |
| Status Booking | `amber-50` + teks `amber-800` (6.84:1) | |
| Status Terjual/Tersewa | `stone-800` + teks putih (15.2:1) | |
| Error | `red-600` / latar `red-50` | |
| Fokus | `ring-2 ring-brand-600 ring-offset-2` (selalu `focus-visible`) | |

### Tipografi
- Plus Jakarta Sans Variable, body 16 px / line-height 1.6, `antialiased`.
- Heading desktop 36/30/24/20/18 (`text-4xl/3xl/2xl/xl/lg`), mobile satu tingkat lebih kecil; weight 700 (h1–h2), 600 (h3+). `tracking-tight` hanya di h1–h2.
- Harga: `font-semibold tabular-nums`. Label kecil/meta: 14 px `stone-600`, minimal 12 px.
- Deskripsi rich text: kelas `.prose-pa`, maks. ~70 karakter per baris (`max-w-prose`).

### Komponen (ringkas)
- **Tombol primary**: `bg-brand-600 text-white rounded-lg px-5 min-h-11 font-semibold hover:bg-brand-700`, transisi warna 150 ms.
- **Tombol sekunder**: `bg-white border border-stone-300 text-stone-900 hover:border-stone-400 hover:bg-stone-50`.
- **Tombol WhatsApp**: sama dengan primary (hijau brand) + ikon chat. Tidak memakai hijau WhatsApp agar tetap satu warna aksen.
- **Card**: `bg-white border border-stone-200 rounded-xl overflow-hidden`; foto 4:3 di atas; seluruh card satu `<a>`.
- **Badge**: `rounded-md px-2 py-0.5 text-xs font-semibold`; di atas foto memakai latar putih solid (`bg-white/95`), bukan blur.
- **Chip filter aktif**: `rounded-full border border-brand-200 bg-brand-50 text-brand-800` + tombol hapus ≥ 44 px area sentuh.
- **Ikon**: Heroicons outline 20/24 px, stroke bawaan (1.5), warna `stone-500`/`currentColor`. Tanpa emoji.
- **Container**: `max-w-7xl px-4 sm:px-6 lg:px-8`. Section vertikal `py-12 lg:py-16`.
- **z-index**: header 30, bar WA mobile 30, bottom sheet/menu 40, lightbox 50.
- **Gerak**: hanya warna/border/transform ≤ 250 ms; `motion-reduce:transition-none motion-reduce:transform-none`. Tidak ada animasi masuk saat scroll.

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
