# LBA Linear UI Design System

## Direction

Linear-inspired enterprise UI: quiet surfaces, restrained blue accent, compact but readable tables, consistent spacing, subtle borders, and no decorative gradients.

## Tokens

| Token | Light | Dark |
|---|---|---|
| Background | `#F8FAFC` | `#09090B` |
| Surface | `#FFFFFF` | `#18181B` |
| Muted surface | `#F1F5F9` | `#27272A` |
| Text | `#0F172A` | `#FAFAFA` |
| Muted text | `#64748B` | `#A1A1AA` |
| Border | `#E2E8F0` | `#27272A` |
| Primary | `#2563EB` | `#3B82F6` |

Font: Instrument Sans. Arabic fallback: Noto Sans Arabic. Use 24px page titles, 18px section titles, 14px body, 13px table text, and 12px helper text.

Spacing scale: 4, 8, 12, 16, 20, 24px. Radius: 6px small, 8px controls, 12px cards. Prefer 36–40px controls and 48–52px table rows.

## Theme behavior

The existing TailAdmin shell already supports `light`, `dark`, and `system` modes through `tailadmin-mode`. Keep that implementation as the single source for Blade mode selection. Filament theme selection must be configured separately and synchronized through the signed-in user's persisted preference if cross-panel persistence is required.

## Components

Use existing `.ta-*` components for current screens. New module screens may use `.lba-*` tokens and should reuse shared Blade components rather than creating module-specific button/input styles.

## Accessibility

Maintain visible keyboard focus, semantic labels, sufficient contrast, reduced-motion support, and accessible names for icon-only buttons. Do not communicate status using color alone.
