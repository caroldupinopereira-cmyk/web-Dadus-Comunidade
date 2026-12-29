---
name: "DataMasyarakat Design System"
description: "Modern, accessible government administrative design system for Timor-Leste's citizen data management platform."
---

## Overview

DataMasyarakat is a national citizen data management platform for Timor-Leste, designed to feel institutional, trustworthy, clear, and efficient. The visual language pairs a crisp **Corporate / Modern** administrative aesthetic with high-legibility typography, generous breathing room, and disciplined hierarchy so civil servants and administrators can register citizens, verify household records, and review municipal analytics without visual fatigue.

Both light mode (default for daytime administrative offices) and dark mode (for extended review sessions and low-light environments) are supported as first-class experiences.

## Colors

The palette is anchored by Timor-Leste Civic Blue (`#135B91`) for primary actions and active states, paired with Deep Slate Navy (`#172638`) for the persistent navigation rail and institutional headers. Light mode uses a calm cool-gray canvas (`#F5F7FA`) with pure white cards (`#FFFFFF`) and slate muted text (`#64748B`). Dark mode steps down to deep navy neutrals (`#0B1420` background, `#111D2D` surface) to prevent halation while preserving contrast.

Semantic status colors—Success (`#16A34A`), Warning (`#F59E0B`), and Error (`#DC2626`)—are reserved strictly for verification states, duplicate warnings, validation alerts, and audit outcomes, never for decorative accents. Every status indicator pairs color with an explicit text label and Lucide icon.

```yaml
colors:
  brand-primary: "#135B91"
  brand-secondary: "#172638"
  brand-success: "#16A34A"
  brand-warning: "#F59E0B"
  brand-error: "#DC2626"
  light:
    primary: "#135B91"
    on-primary: "#FFFFFF"
    primary-container: "#E9F1FF"
    on-primary-container: "#003256"
    secondary: "#172638"
    on-secondary: "#FFFFFF"
    secondary-container: "#D4E4FC"
    on-secondary-container: "#0D1C2E"
    background: "#F5F7FA"
    on-background: "#0B1C30"
    surface: "#FFFFFF"
    on-surface: "#0B1C30"
    surface-container-low: "#F8FAFC"
    surface-container: "#EFF4FF"
    surface-container-high: "#E2E8F0"
    on-surface-variant: "#64748B"
    outline: "#94A3B8"
    outline-variant: "#E2E8F0"
    success: "#006E2D"
    on-success: "#FFFFFF"
    success-container: "#DCFCE7"
    on-success-container: "#002109"
    warning: "#855300"
    on-warning: "#FFFFFF"
    warning-container: "#FEF3C7"
    on-warning-container: "#2A1700"
    error: "#DC2626"
    on-error: "#FFFFFF"
    error-container: "#FEE2E2"
    on-error-container: "#690005"
  dark:
    primary: "#9BCBFF"
    on-primary: "#003256"
    primary-container: "#135B91"
    on-primary-container: "#E9F1FF"
    secondary: "#B8C8DF"
    on-secondary: "#172638"
    secondary-container: "#233144"
    on-secondary-container: "#D4E4FC"
    background: "#0B1420"
    on-background: "#E2E8F0"
    surface: "#111D2D"
    on-surface: "#F1F5F9"
    surface-container-low: "#162436"
    surface-container: "#1B2B3F"
    surface-container-high: "#23364D"
    on-surface-variant: "#94A3B8"
    outline: "#64748B"
    outline-variant: "#28394F"
    success: "#62DF7D"
    on-success: "#003914"
    success-container: "#005320"
    on-success-container: "#C5FFC8"
    warning: "#FFB95F"
    on-warning: "#472A00"
    warning-container: "#653E00"
    on-warning-container: "#FFEEDE"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000B"
    on-error-container: "#FFDAD6"
```

## Typography

DataMasyarakat uses **Inter** across all interface headlines, form labels, and table cells for its high x-height, crisp tabular numerals (`tabular-nums`), and clarity at small sizes. **Spline Sans Mono** is paired for citizen national IDs, household codes, audit log IDs, and timestamps.

Icons: Lucide

```yaml
typography:
  display-lg:
    fontFamily: "Inter"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 44px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Inter"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Inter"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Inter"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.15px
  title-md:
    fontFamily: "Inter"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Inter"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  body-md:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Inter"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Inter"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.2px
  mono-md:
    fontFamily: "Spline Sans Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
```

## Layout & Spacing

Desktop layouts use a persistent collapsible left navigation rail (`260px` expanded, `72px` collapsed) in `#172638` (`brand-secondary`) paired with a sticky top header (`64px`) containing breadcrumbs, global search or region scope, theme toggle, and authenticated officer profile. Main content sits on a fluid 12-column grid with `24px` page padding (`16px` on mobile) and a `1440px` max content width.

On tablet and mobile (`< 1024px`), the sidebar collapses into a slide-over drawer triggered from the top bar, multi-column stat grids reflow from 4 columns to 2 columns (tablet) or 1–2 columns (mobile), and data tables adapt into scannable summary cards or horizontally scrollable responsive tables with sticky primary columns.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 32px
  page-margin: 24px
  page-margin-mobile: 16px
```

## Elevation & Depth

Hierarchy is established primarily through **tonal surface contrast** and **crisp 1px hairline borders** (`outline-variant`), rather than heavy drop shadows. Cards sit on `#FFFFFF` (`light-surface`) against `#F5F7FA` (`light-background`) with a `1px` border and subtle `0 1px 2px rgba(15, 23, 42, 0.04)` lift. Modals, dropdowns, and slide-over drawers use a slightly stronger diffused shadow to separate from the workspace. Glassmorphism and backdrop blurs are avoided to maintain crisp legibility for data-dense administrative tables.

## Shapes

Corners are structured and approachable: `8px` (`DEFAULT`) for buttons, inputs, and table rows; `12px` (`md`) for metric cards, form containers, and banners; `4px` (`sm`) for checkboxes and compact tags; and `full` (`9999px`) for status pills and user avatars. Nested elements step down one radius level (`12px` card containing `8px` buttons).

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  full: 9999px
```

## Motion & Micro-interaction

Interactions are crisp, predictable, and understated. Hover and focus transitions resolve in `120ms` using `ease-out`, while drawers, modals, and multi-step form transitions enter in `200ms` with a decelerating curve. Loading states use subtle static-to-muted skeleton placeholders rather than distracting continuous animations. All motion respects `prefers-reduced-motion`.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Institutional, neutral, clear, and respectful. Never political, promotional, or casual.
- **Capitalisation:** Sentence case for headings, labels, buttons, and table headers (e.g., "Citizen registration", "Verify record", "Export summary").
- **Terminology:** Use Timor-Leste's official administrative hierarchy consistently: **Município**, **Posto Administrativo**, **Suco**, **Aldeia**, **Household**, and **Citizen**.
- **Button and action labels:** Action-oriented verb + object (e.g., "Register citizen", "Review record", "Filter by Município").
- **Privacy & masking:** Sensitive identifiers (National ID / Bilhete de Identidade, Eleitor card number, phone number) are masked by default in list views (e.g., `TL-••••-4821`) with role-gated reveal controls.
- **Numbers & dates:** Use `tabular-nums` for all counts, percentages, and IDs; format dates as `DD MMM YYYY` (e.g., `28 Dec 2026`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
