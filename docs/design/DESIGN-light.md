---
name: Vigilancia Arquitectónica
colors:
  surface: '#faf8fe'
  surface-dim: '#dbd9df'
  surface-bright: '#faf8fe'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f4f3f8'
  surface-container: '#efedf3'
  surface-container-high: '#e9e7ed'
  surface-container-highest: '#e3e2e7'
  on-surface: '#1a1b1f'
  on-surface-variant: '#5c403f'
  inverse-surface: '#2f3034'
  inverse-on-surface: '#f1f0f6'
  outline: '#906f6e'
  outline-variant: '#e5bdbb'
  surface-tint: '#bf0229'
  primary: '#9e001f'
  on-primary: '#ffffff'
  primary-container: '#c8102e'
  on-primary-container: '#ffdad8'
  inverse-primary: '#ffb3b1'
  secondary: '#5f5e60'
  on-secondary: '#ffffff'
  secondary-container: '#e2dfe1'
  on-secondary-container: '#636264'
  tertiary: '#005468'
  on-tertiary: '#ffffff'
  tertiary-container: '#006e87'
  on-tertiary-container: '#b6ebff'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#ffdad8'
  primary-fixed-dim: '#ffb3b1'
  on-primary-fixed: '#410007'
  on-primary-fixed-variant: '#92001c'
  secondary-fixed: '#e4e2e4'
  secondary-fixed-dim: '#c8c6c8'
  on-secondary-fixed: '#1b1b1d'
  on-secondary-fixed-variant: '#474649'
  tertiary-fixed: '#b6ebff'
  tertiary-fixed-dim: '#82d1ed'
  on-tertiary-fixed: '#001f28'
  on-tertiary-fixed-variant: '#004e60'
  background: '#faf8fe'
  on-background: '#1a1b1f'
  surface-variant: '#e3e2e7'
typography:
  display-hero:
    fontFamily: Inter
    fontSize: 56px
    fontWeight: '600'
    lineHeight: 62px
    letterSpacing: -0.03em
  display-hero-mobile:
    fontFamily: Inter
    fontSize: 36px
    fontWeight: '600'
    lineHeight: 42px
    letterSpacing: -0.025em
  headline-lg:
    fontFamily: Inter
    fontSize: 40px
    fontWeight: '600'
    lineHeight: 48px
    letterSpacing: -0.025em
  headline-lg-mobile:
    fontFamily: Inter
    fontSize: 28px
    fontWeight: '600'
    lineHeight: 34px
    letterSpacing: -0.02em
  headline-md:
    fontFamily: Inter
    fontSize: 28px
    fontWeight: '600'
    lineHeight: 36px
    letterSpacing: -0.02em
  headline-sm:
    fontFamily: Inter
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.015em
  body-lg:
    fontFamily: Inter
    fontSize: 19px
    fontWeight: '400'
    lineHeight: 28px
    letterSpacing: -0.01em
  body-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
    letterSpacing: -0.005em
  body-sm:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
    letterSpacing: 0em
  label-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '500'
    lineHeight: 18px
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.04em
  caption:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 16px
    letterSpacing: 0.01em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-desktop: 2rem
  margin: 1.25rem
  margin-desktop: 3rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2.5rem
---

## Brand & Style

The brand identity conveys precision, discretion, and quiet technological authority in residential and commercial electronic security across Antioquia. It targets high-end property developers, residential co-ownerships (propiedades horizontales), and business estates requiring mission-critical surveillance, perimeter analytics, access control, and network architecture. 

The aesthetic is grounded in restrained technical minimalism. It avoids fear-driven security tropes (flashing badges, siren motifs, heavy tactical styling) in favor of serene, architectural clarity reminiscent of luxury hardware showcases. Interfaces express calmness, reliability, and precision through expansive whitespace, structured layout, razor-sharp typography, and surgical use of brand contrast.

## Colors

The palette operates under rigorous discipline, mirroring precision hardware specifications:

- **Canvas Base:** Pure white (`#FFFFFF`) forms the primary foundation. Alternate full-width bands and technical panels transition to light structural gray (`#F5F5F7`) to define modular pacing without physical breaks.
- **Typography & Structure:** Primary copy, high-impact numbers, and headlines use solid obsidian (`#1D1D1F`). Secondary descriptive metadata, captions, and specs use muted slate (`#6E6E73`).
- **Dividers & Strokes:** Low-contrast hairline borders (`#E5E5EA`) define bounding boxes, data tables, and structural divisions.
- **Brand Accent:** `#C8102E` is strictly limited. It functions exclusively as an operational trigger: primary conversion CTAs, active telemetry indicators, and critical alarm status pings. It must never be used for large background fills, decorative badges, or gradients.
- **Interactive Tones:** Secondary actions and navigation pills rely on `#1D1D1F` (solid) or transparent treatments with `#E5E5EA` borders, preserving `#C8102E` solely for focal intent.

## Typography

Inter is applied universally across all UI tiers. The typographic hierarchy relies on optical density rather than ornamental variation:

- Headlines enforce a solid `600` weight paired with tightened negative letter spacing (`-0.015em` to `-0.03em`), creating the dense, engineered presence characteristic of premium product editorial.
- Lead paragraphs and feature subheads use `body-lg` (19px) to produce relaxed, editorial readability.
- Technical specs, telemetry units, and metadata apply `label-sm` with slight positive tracking (`+0.04em`) in uppercase or semi-bold capitalization to emulate hardware faceplate engraving.
- Number readouts (e.g., uptime percentages, ping rates, camera counts) inherit headline weights and tight tracking for an analytical feel.

## Layout & Spacing

The structural layout utilizes a 12-column responsive fluid grid with maximum content bounds constrained to `1200px` for dense data/specs and `1400px` for hero showcase modules:

- **Desktop (>= 1024px):** 12 columns, 32px gutters, and dynamic section margins (64px to 120px vertically) to allow substantial negative space between architectural system overviews.
- **Tablet (768px - 1023px):** 8 columns, 24px gutters, 32px horizontal canvas margin. Multi-column metric dashboards reflow into balanced 2-column matrices.
- **Mobile (< 768px):** 4 columns, 16px gutters, 20px margins. Stacked order prioritizes hardware diagram visuals immediately above technical specifications.
- **Rhythm:** Vertical spacing alternates strictly between standard rhythm tokens. Feature narratives employ `space-xl` (40px) internally and large padding (80px to 120px) between alternating white and `#F5F5F7` section bands.

## Elevation & Depth

Depth is articulated through planar tonal shifts and hairline boundaries rather than dramatic shadows:

- **Primary Canvas:** Level 0 base is `#FFFFFF`. Embedded containers, cards, and spec blocks occupy Level 1 (`#F5F5F7` fill) with hairline border framing (`#E5E5EA`, 1px solid).
- **Shadow Profiles:** Heavy shadows are strictly prohibited. Floating components (such as sticky navigation bars, operational modal overlays, and elevated device cards) use a single ultra-fine, diffused ambient drop: `0px 4px 20px rgba(0, 0, 0, 0.04)`.
- **Glass & Frost:** The global header employs a translucent frosted treatment (`background: rgba(255, 255, 255, 0.82); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border-bottom: 1px solid #E5E5EA`) ensuring subtle integration during continuous scroll over technical diagrams and media.

## Shapes

Corner radii balance technical rigidity with modern consumer elegance:

- Standard cards, dashboard modules, and technical callouts use `rounded-lg` (16px) to emulate the exterior chassis corners of modern access controllers and network appliances.
- Interactive controls, inputs, and operational chips use standard `rounded` (8px).
- CTAs, badge indicators, and telemetry status pills leverage full pill-rounding (`9999px`) to maintain sharp contrast against rectangular device grids.
- Internal hardware schematics and camera viewports retain crisp, sharp corners or minimal 4px radii to signify sensor-level framing.

## Components

### Buttons
- **Primary Action:** Solid `#C8102E` fill with `#FFFFFF` text. Pill-shaped (`rounded-full`), `h-11` (44px), px-6, `label-md` font. Hover state applies an unshifted tonal reduction (`#B00D27`) without glow or scale jitter.
- **Secondary Action:** Semi-translucent or solid neutral: `#1D1D1F` fill with `#FFFFFF` text, or transparent fill with 1px `#E5E5EA` border and `#1D1D1F` text. On hover: border transitions to `#1D1D1F`.
- **Ghost / Link:** `#1D1D1F` text with a trailing chevron (`→`), under-emphasized until hover. Never colored red unless marking a destructive security override.

### Cards & Hardware Displays
- **Specification Containers:** Solid `#FFFFFF` or `#F5F5F7` background, enclosed with a precise 1px `#E5E5EA` border, `rounded-2xl` (16px) perimeter, and internal padding of `space-xl` (24px to 32px).
- **Device Teasers:** Minimalist layout featuring isolated hardware photography centered on `#F5F5F7`, followed by high-contrast `headline-sm` title, single-sentence summary in `#6E6E73`, and discrete tech metadata pills.

### Status Indicators & Chips
- **Operational Badges:** Compact pill chips (`px-3`, `py-1`, `label-sm`).
- **Online / Active Ping:** A subtle 6px solid green (`#34C759`) or brand red (`#C8102E` reserved for critical alerts/tamper) circle accompanied by neutral text `#1D1D1F`.
- **Filter Chips:** 1px `#E5E5EA` border, `#FFFFFF` background, text `#6E6E73`. Selected state: `#1D1D1F` fill with `#FFFFFF` text.

### Form Inputs & Telemetry Fields
- **Text Inputs:** Height 48px, background `#FFFFFF`, border 1px solid `#E5E5EA`, `rounded-md` (8px), text `#1D1D1F`, placeholder `#86868B`. Focus state transitions border to `#1D1D1F` with zero outer ring halo.
- **Checkboxes & Radios:** 18px square (or circle), 1.5px border `#E5E5EA`. Checked state fills `#1D1D1F` with clean `#FFFFFF` icon.

### Technical Spec Tables
- Clean horizontal divider pattern: 1px `#E5E5EA` separating rows. 
- Left column (spec label): `#6E6E73` in `body-sm`. 
- Right column (metric/value): `#1D1D1F` in `body-sm` (weight 500). Zero vertical zebra striping.

### Live Architecture Status Bar
- Fixed or modular bar displaying real-time stream status, optical bandwidth, and cloud sync state. Background `#F5F5F7` with 1px border `#E5E5EA`, combining monospace numbers with standard Inter labels for clear engineering credibility.