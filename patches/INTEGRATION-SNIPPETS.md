# Integration snippets

## `resources/css/app.css`

Add immediately after the existing Tailwind import:

```css
@import 'tailwindcss';
@import './lba-linear.css';
```

In the existing `@theme` block, use `Instrument Sans` as the first font family.

## `resources/views/layouts/tailadmin.blade.php`

Use this font link (keep the existing `@vite` directive):

```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
```

Change the fallback app label to `LBA Admin`. Preserve the existing theme bootstrap and local-storage keys; the current shell already supports light, dark, and system modes.
