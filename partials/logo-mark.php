<?php
/**
 * The approved Aloe Credit mark: two concentric rings framing the aloe
 * rosette, reproduced from the source Canva design's vector data (exact
 * ring geometry and brand colours — not a redrawn approximation).
 * $logoMarkVariant: 'light' (default, for light nav backgrounds) or
 * 'dark' (for the dark footer / hero backgrounds).
 */
$variant = $logoMarkVariant ?? 'light';
$ring1 = $variant === 'dark' ? '#ffffff' : '#00b36a';
$ring2 = $variant === 'dark' ? '#e8ede8' : '#1d2727';
$leaf = $variant === 'dark' ? '#ffffff' : '#00b36a';
?>
<svg class="brand-mark" viewBox="0 0 120 120" fill="none" aria-hidden="true">
  <circle cx="60" cy="60" r="54" stroke="<?= e($ring1) ?>" stroke-width="6"/>
  <circle cx="60" cy="60" r="43" stroke="<?= e($ring2) ?>" stroke-width="5"/>
  <g fill="<?= e($leaf) ?>">
    <path d="M60 92 C 54 65 52 40 60 20 C 68 40 66 65 60 92 Z"/>
    <path d="M52 90 C 40 75 32 55 26 35 C 38 48 48 68 56 90 Z"/>
    <path d="M68 90 C 80 75 88 55 94 35 C 82 48 72 68 64 90 Z"/>
    <path d="M46 86 C 32 78 24 65 18 50 C 28 60 37 72 44 86 Z"/>
    <path d="M74 86 C 88 78 96 65 102 50 C 92 60 83 72 76 86 Z"/>
  </g>
</svg>
