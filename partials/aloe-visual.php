<?php
/**
 * Self-contained animated brand visual — no external image request, so it
 * can never show up broken. Draws in on scroll, then breathes gently.
 * Leaf silhouette and colours match the approved logo (extracted from the
 * source Canva design): brand green #00b36a, ink #1d2727.
 * Optional $aloeVisualClass extra class, $aloeVisualLabel for alt/aria text.
 */
$label = $aloeVisualLabel ?? 'Abstract illustration of an aloe plant, representing steady growth';
$extraClass = $aloeVisualClass ?? '';
?>
<svg class="aloe-visual <?= e($extraClass) ?>" viewBox="0 0 600 600" role="img" aria-label="<?= e($label) ?>" data-reveal>
  <title><?= e($label) ?></title>
  <defs>
    <radialGradient id="aloeGlow" cx="50%" cy="62%" r="55%">
      <stop offset="0%" stop-color="#00b36a" stop-opacity="0.32"/>
      <stop offset="100%" stop-color="#00b36a" stop-opacity="0"/>
    </radialGradient>
  </defs>

  <ellipse cx="300" cy="380" rx="220" ry="220" fill="url(#aloeGlow)"/>

  <g class="aloe-rings">
    <circle class="aloe-ring" cx="130" cy="180" r="5" fill="#5fe0a8"/>
    <circle class="aloe-ring" cx="470" cy="150" r="4" fill="#e8ede8"/>
    <circle class="aloe-ring" cx="500" cy="330" r="6" fill="#5fe0a8"/>
    <circle class="aloe-ring" cx="95" cy="330" r="4" fill="#e8ede8"/>
  </g>

  <g class="aloe-leaves" fill="#00b36a" stroke-linecap="round" stroke-linejoin="round">
    <path class="aloe-leaf" style="--d:0" d="M300 470 C 280 420 268 360 266 300 C 264 240 274 180 296 122 L303 122 C 320 180 326 240 320 300 C 316 360 310 420 300 470 Z"/>
    <path class="aloe-leaf" style="--d:1" d="M300 470 C 260 430 220 380 184 320 C 152 266 128 220 108 182 L114 176 C 156 210 196 250 232 296 C 264 338 284 380 300 470 Z"/>
    <path class="aloe-leaf" style="--d:2" d="M300 470 C 340 430 380 380 416 320 C 448 266 472 220 492 182 L486 176 C 444 210 404 250 368 296 C 336 338 316 380 300 470 Z"/>
    <path class="aloe-leaf" style="--d:3" d="M300 480 C 250 460 196 434 148 394 C 108 360 82 328 66 302 L71 294 C 118 322 164 350 208 380 C 248 408 278 440 300 480 Z"/>
    <path class="aloe-leaf" style="--d:4" d="M300 480 C 350 460 404 434 452 394 C 492 360 518 328 534 302 L529 294 C 482 322 436 350 392 380 C 352 408 322 440 300 480 Z"/>
  </g>

  <ellipse cx="300" cy="486" rx="70" ry="14" fill="#1d2727" opacity="0.15"/>
</svg>
