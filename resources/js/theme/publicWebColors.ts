/**
 * Public web palette — single source of truth is `ise-owo-mobile/src/theme/colors.ts`.
 * Brand color is forest green (#1A6B4A); `resources/css/app.css` `@theme` uses the same hex for `--color-brand*`.
 * This module re-exports that object so TS (e.g. Inertia progress bar) stays in sync with CSS `@theme`.
 *
 * -----------------------------------------------------------------------------
 * LEGACY public web palette (before mobile alignment) — kept for reference only:
 *
 * Accent / CTAs (Tailwind `teal` scale, approximate hex):
 *   teal-500  #14b8a6   teal-600  #0d9488   teal-700  #0f766e
 *   teal-800  #115e59   teal-900  #134e4a   teal-950  #042f2e
 *   teal-50   #f0fdfa   teal-100  #ccfbf1   teal-200  #99f6e4
 *   teal-300  #5eead4   teal-400  #2dd4bf
 *
 * Neutrals (Tailwind `stone` scale — superseded by mobile `neutral` in `@theme`):
 *   stone-50 … stone-900 (page chrome, borders, text); see former class names in page source comments.
 *
 * Inline hero gradients used raw RGB teal orbs, e.g. rgb(45 212 191), rgb(13 148 136).
 * Inertia progress bar now uses forest green `colors.brand.DEFAULT` (see app.tsx).
 * -----------------------------------------------------------------------------
 */

import { colors } from '@mobile-theme/colors';

export { colors };

/** Forest green brand — matches `@theme` --color-brand and Inertia progress */
export const brandHex = colors.brand.DEFAULT;
