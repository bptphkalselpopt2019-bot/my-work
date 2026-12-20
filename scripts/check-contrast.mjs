// WCAG 2.1 contrast check for the design-system token pairs in app.css.
// This is a deterministic token-level check; it does not replace axe/Lighthouse.
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const cssPath = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', 'resources/css/app.css');
const css = readFileSync(cssPath, 'utf8');

const PAIRS = [
  ['foreground', 'background'],
  ['card-foreground', 'card'],
  ['popover-foreground', 'popover'],
  ['primary-foreground', 'primary'],
  ['secondary-foreground', 'secondary'],
  ['muted-foreground', 'muted'],
  ['accent-foreground', 'accent'],
  ['destructive-foreground', 'destructive'],
  ['success-foreground', 'success'],
  ['warning-foreground', 'warning'],
  ['info-foreground', 'info'],
  ['danger-foreground', 'danger'],
  ['sidebar-foreground', 'sidebar'],
  ['sidebar-primary-foreground', 'sidebar-primary'],
  ['sidebar-accent-foreground', 'sidebar-accent'],
];

const MINIMUM = 4.5;

function parseOklch(value = '') {
  const match = value.match(/oklch\(\s*([\d.]+)\s+([\d.]+)\s+([\d.]+)\s*\)/);
  return match ? [Number(match[1]), Number(match[2]), Number(match[3])] : null;
}

function relativeLuminance([lightness, chroma, hue]) {
  const radians = (hue * Math.PI) / 180;
  const a = chroma * Math.cos(radians);
  const b = chroma * Math.sin(radians);

  const l = (lightness + 0.3963377774 * a + 0.2158037573 * b) ** 3;
  const m = (lightness - 0.1055613458 * a - 0.0638541728 * b) ** 3;
  const s = (lightness - 0.0894841775 * a - 1.2914855480 * b) ** 3;

  const red = 4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s;
  const green = -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s;
  const blue = -0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s;

  return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

function contrastRatio(foreground, background) {
  const [lighter, darker] = [relativeLuminance(foreground), relativeLuminance(background)]
    .sort((a, b) => b - a);

  return (lighter + 0.05) / (darker + 0.05);
}

function tokensFor(selector) {
  const start = css.indexOf(`${selector} {`);
  if (start < 0) {
    throw new Error(`Selector ${selector} not found in ${cssPath}`);
  }

  const body = css.slice(start, css.indexOf('}', start));
  const tokens = new Map();

  for (const line of body.split('\n')) {
    const match = line.match(/--([\w-]+):\s*([^;]+);/);
    if (match) tokens.set(match[1].trim(), match[2].trim());
  }

  return tokens;
}

let failures = 0;

for (const selector of [':root', '.dark']) {
  const tokens = tokensFor(selector);
  console.log(`--- ${selector} ---`);

  for (const [foreground, background] of PAIRS) {
    const fg = parseOklch(tokens.get(foreground));
    const bg = parseOklch(tokens.get(background));

    if (!fg || !bg) {
      console.log(`SKIP ${foreground}/${background} (missing or unsupported token)`);
      continue;
    }

    const ratio = contrastRatio(fg, bg);
    const pass = ratio >= MINIMUM;

    if (!pass) failures++;
    console.log(`${pass ? 'PASS' : 'FAIL'} ${foreground}/${background} ${ratio.toFixed(2)}:1`);
  }
}

if (failures > 0) {
  console.error(`${failures} token pair(s) below ${MINIMUM}:1`);
  process.exit(1);
}

console.log(`All token pairs >= ${MINIMUM}:1`);
