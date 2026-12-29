#!/usr/bin/env node
// Builds pollora.css, the stylesheet of the Pollora admin colour scheme.
//
//   node build.mjs --wordpress=/path/to/wordpress   compile; needs `npm i sass` next to this file or on the path
//   node build.mjs --audit                          print the contrast of every pair of the palette
//
// The stylesheet is WordPress's own scheme stylesheet (wp-admin/css/colors/_admin.scss, GPL-2.0-or-later) with the
// palette of pollora.scss, so it follows the markup of the administration as the core schemes do. It is rebuilt
// against the current WordPress when the core schemes change.
import { execFileSync } from 'node:child_process';
import { cpSync, mkdirSync, mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const arg = (name) => process.argv.find((a) => a.startsWith(`--${name}=`))?.split('=')[1];

// The six custom properties that the editor and core read; core defines them for its own schemes in admin-schemes.css.
const ACTION = [0xcb, 0x00, 0x60];

const channel = (c) => { c /= 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; };
const luminance = (rgb) => 0.2126 * channel(rgb[0]) + 0.7152 * channel(rgb[1]) + 0.0722 * channel(rgb[2]);
const rgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
const ratio = (a, b) => { const [x, y] = [luminance(rgb(a)), luminance(rgb(b))]; return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };

// HSL lightness, to darken as core does: darker-10 is 5 points of lightness, darker-20 is 10.
function darken([r, g, b], points) {
  r /= 255; g /= 255; b /= 255;
  const max = Math.max(r, g, b), min = Math.min(r, g, b), l = (max + min) / 2, d = max - min;
  const s = d === 0 ? 0 : d / (1 - Math.abs(2 * l - 1));
  let h = 0;
  if (d !== 0) h = max === r ? ((g - b) / d) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
  h *= 60; if (h < 0) h += 360;
  const nl = Math.max(0, l - points / 100), c = (1 - Math.abs(2 * nl - 1)) * s, x = c * (1 - Math.abs(((h / 60) % 2) - 1)), m = nl - c / 2;
  const [r1, g1, b1] = h < 60 ? [c, x, 0] : h < 120 ? [x, c, 0] : h < 180 ? [0, c, x] : h < 240 ? [0, x, c] : h < 300 ? [x, 0, c] : [c, 0, x];
  return [r1 + m, g1 + m, b1 + m].map((v) => Math.round(v * 255));
}

// The brand of the design system. The block editor components set these on their own root, in a style attribute and
// from an accent they hold themselves, so every element that carries them in its style attribute is overridden with `!important`; the body carries them for the rest.
const BRAND = {
  '--wpds-color-background-interactive-brand-strong': '#cb0060',
  '--wpds-color-background-interactive-brand-strong-active': '#a30050',
  '--wpds-color-background-interactive-brand-weak-active': '#f8e3ed',
  '--wpds-color-background-surface-brand': '#fbeaf2',
  '--wpds-color-background-thumb-brand': '#cb0060',
  '--wpds-color-background-thumb-brand-active': '#a30050',
  '--wpds-color-foreground-interactive-brand': '#cb0060',
  '--wpds-color-foreground-interactive-brand-active': '#8f0046',
  '--wpds-color-foreground-interactive-brand-strong': '#ffffff',
  '--wpds-color-foreground-interactive-brand-strong-active': '#ffffff',
  '--wpds-color-stroke-interactive-brand': '#cb0060',
  '--wpds-color-stroke-interactive-brand-active': '#a30050',
  '--wpds-color-stroke-surface-brand': '#e6b3cb',
  '--wpds-color-stroke-surface-brand-strong': '#cb0060',
  '--wpds-color-stroke-focus': '#cb0060',
  '--wpds-color-stroke-surface-neutral': '#e0d8de',
  '--wpds-color-background-surface-neutral-weak': '#f5f1f0',
  '--wp-components-color-accent': '#cb0060',
  '--wp-components-color-accent-darker-10': '#a30050',
  '--wp-components-color-accent-darker-20': '#8f0046',
};
// Tokens that only fit a light surface: the site editor sets its own dark theme on its root with a matching text colour,
// so forcing one of these there (light page, light text) leaves unreadable text. They stay on the body only.
const LIGHT_ONLY = new Set(['--wpds-color-background-surface-neutral-weak']);
const declare = (important) => Object.entries(BRAND).filter(([k]) => !important || !LIGHT_ONLY.has(k)).map(([k, v]) => `${k}:${v}${important ? '!important' : ''}`).join(';');

function properties() {
  const base = ACTION, d10 = darken(base, 5), d20 = darken(base, 10);
  const list = (v) => v.join(', ');
  const block = `--comb-action-gradient:linear-gradient(135deg, #fb196d, #ff314c, #ff5334 50%, #ff8c12);--comb-action-gradient-hover:linear-gradient(135deg, #cb0060, #d01a34 35%, #cf3d0b 70%, #c15800);--comb-action-border:transparent;--comb-page:#f5f1f0;--comb-tint:#f5f1f0;--comb-surface:#ece7ea;--comb-line:#e0d8de;--comb-stripe:#faf6f5;--comb-action-text-shadow:0 1px 2px rgba(60, 10, 20, 0.45);--wp-admin-theme-color:rgb(${list(base)});--wp-admin-theme-color--rgb:${list(base)};--wp-admin-theme-color-darker-10:rgb(${list(d10)});--wp-admin-theme-color-darker-10--rgb:${list(d10)};--wp-admin-theme-color-darker-20:rgb(${list(d20)});--wp-admin-theme-color-darker-20--rgb:${list(d20)};--wp-admin-border-width-focus:2px;${declare(false)}`;
  return `body.admin-color-pollora{${block}}html:has(body.admin-color-pollora)[style*="--wpds-"],body.admin-color-pollora [style*="--wpds-"]{${declare(true)}}@media (min-resolution:192dpi){body.admin-color-pollora{--wp-admin-border-width-focus:1.5px}}`;
}

if (process.argv.includes('--audit')) {
  const pairs = [
    ['menu text on the ink', '#f4eefa', '#1d142a', 4.5],
    ['menu icon on the ink', '#cfc6dc', '#1d142a', 4.5],
    ['submenu text on the deep ink', '#cfc6dc', '#150e20', 4.5],
    ['submenu hover (coral) on the deep ink', '#ff9479', '#150e20', 4.5],
    ['current entry: white on the pink', '#ffffff', '#cb0060', 4.5],
    ['bubble: ink on amber', '#1d142a', '#feb017', 4.5],
    ['button on hover, stop 1: white on deep pink', '#ffffff', '#cb0060', 4.5],
    ['button on hover, stop 2: white on deep red', '#ffffff', '#d01a34', 4.5],
    ['button on hover, stop 3: white on deep coral', '#ffffff', '#cf3d0b', 4.5],
    ['button on hover, stop 4: white on deep orange', '#ffffff', '#c15800', 4.5],
    ['button at rest, stop 1: white on pink (shadowed)', '#ffffff', '#fb196d', null],
    ['button at rest, stop 2: white on red (shadowed)', '#ffffff', '#ff314c', null],
    ['button at rest, stop 3: white on coral (shadowed)', '#ffffff', '#ff5334', null],
    ['button at rest, stop 4: white on orange (shadowed)', '#ffffff', '#ff8c12', null],
    ['outlined button, link button: pink on the page', '#cb0060', '#f5f1f0', 4.5],
    ['link: coral on the page', '#c43008', '#f5f1f0', 4.5],
    ['link: coral on a card', '#c43008', '#ffffff', 4.5],
    ['text of core on the page', '#1e1e1e', '#f5f1f0', 4.5],
    ['focus ring: pink on the page', '#cb0060', '#f5f1f0', 3],
    ['focus ring: coral on the ink', '#ff9479', '#1d142a', 3],
  ];
  let failed = 0;
  for (const [name, fg, bg, min] of pairs) {
    const r = ratio(fg, bg);
    if (min !== null && r < min) failed++;
    console.log(`${min === null ? 'info' : r >= min ? 'ok  ' : 'FAIL'} ${r.toFixed(2).padStart(6)}:1 (${min === null ? 'below 4.5, a shadow carries the text' : `min ${min}`})  ${name}`);
  }
  process.exit(failed ? 1 : 0);
}

const wordpress = arg('wordpress');
if (!wordpress) { console.error('usage: node build.mjs --wordpress=/path/to/wordpress | --audit'); process.exit(2); }

const work = mkdtempSync(join(tmpdir(), 'comb-scheme-'));
cpSync(join(wordpress, 'wp-admin/css/colors'), join(work, 'colors'), { recursive: true });
mkdirSync(join(work, 'colors/pollora'));
cpSync(join(here, 'pollora.scss'), join(work, 'colors/pollora/colors.scss'));
const out = join(work, 'pollora.css');
execFileSync('npx', ['--no-install', 'sass', '--no-source-map', '--style=compressed', `--load-path=${work}`, join(work, 'colors/pollora/colors.scss'), out], { stdio: 'inherit' });

const header = '/*! Pollora admin colour scheme. Built from the scheme stylesheet of WordPress (GPL-2.0-or-later) with the palette of pollora.scss. */\n';
writeFileSync(join(here, 'pollora.css'), header + readFileSync(out, 'utf8').trimEnd() + properties() + '\n');
console.log('pollora.css written');
