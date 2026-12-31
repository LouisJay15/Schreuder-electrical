<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function site_url(string $path = ''): string
{
    return rtrim(env('APP_URL', 'http://localhost'), '/') . $path;
}

/** File name plus its last change, so browsers can cache for a year and still get updates. */
function asset(string $path): string
{
    return $path . '?v=' . substr((string) @filemtime(dirname(__DIR__, 2) . $path), -7);
}

function guide_data(): array
{
    static $data = null;
    return $data ??= json_decode(file_get_contents(dirname(__DIR__, 2) . '/assets/data/guide.json'), true, 32, JSON_THROW_ON_ERROR);
}

/** The approved mark. $rings = false gives the plant alone, which stays clear at small sizes. */
function logo_mark(bool $rings = false, string $class = 'mark'): string
{
    static $d = null;
    $d ??= json_decode(file_get_contents(dirname(__DIR__, 2) . '/assets/data/logo.json'), true, 8, JSON_THROW_ON_ERROR);
    $ring = $rings ? '<circle class="m-ring" cx="563.1" cy="563.1" r="553.1"/><circle class="m-ring2" cx="563.1" cy="563.1" r="490.2"/>' : '';
    return '<svg class="' . $class . '" viewBox="' . ($rings ? '0 0 1126.2 1126.2' : '150 130 826 826') . '" aria-hidden="true" focusable="false">' . $ring
        . '<path class="m-outer" d="' . $d['ink'] . '"/><path class="m-left" d="' . $d['g1'] . '"/><path class="m-right" d="' . $d['g2'] . '"/>'
        . '<path class="m-gold" d="' . $d['gold'] . $d['arrow'] . '"/></svg>';
}

function logo_lockup(): string
{
    $d = json_decode(file_get_contents(dirname(__DIR__, 2) . '/assets/data/logo.json'), true);
    return logo_mark() . '<svg class="wordmark" viewBox="0 24 712 80" aria-hidden="true" focusable="false"><path class="w1" d="' . $d['w1'] . '"/><path class="w2" d="' . $d['w2'] . '"/></svg>';
}

function json_ld(array $data): string
{
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
}

/**
 * @param array{title:string,description?:string,path?:string,class?:string,index?:bool,scripts?:string[],schema?:array[],crumbs?:array} $o
 */
function page_start(array $o): void
{
    $index = $o['index'] ?? true;
    $path = $o['path'] ?? '/';
    $title = $o['title'] . ($path === '/' ? '' : ' | Aloe Credit');
    $schema = $o['schema'] ?? [];
    if ($path === '/') {
        $schema[] = ['@type' => 'Organization', '@id' => site_url('/#organization'), 'name' => 'Aloe Credit', 'url' => site_url('/'),
            'logo' => site_url('/assets/img/logo-512.png'), 'description' => 'White-label secured lending in South African rand against digital assets.',
            'areaServed' => 'ZA', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Cape Town', 'addressCountry' => 'ZA']];
        $schema[] = ['@type' => 'WebSite', 'name' => 'Aloe Credit', 'url' => site_url('/'), 'inLanguage' => 'en-ZA'];
    }
    if (!empty($o['crumbs'])) {
        $items = [];
        foreach (['Home' => '/'] + $o['crumbs'] as $name => $url) {
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $name, 'item' => site_url($url)];
        }
        $schema[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }
    $user = current_user();
    $here = static fn (string $p): string => $p === $path || ($p !== '/' && str_starts_with($path, $p . '/')) ? ' aria-current="page"' : '';
    ?>
<!DOCTYPE html>
<html lang="en-ZA">
<head>
<meta charset="utf-8">
<title><?= e($title) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!empty($o['description'])): ?>
<meta name="description" content="<?= e($o['description']) ?>">
<?php endif; ?>
<?php if ($index): ?>
<link rel="canonical" href="<?= e(site_url($path)) ?>">
<meta property="og:type" content="<?= str_starts_with($path, '/insights/') ? 'article' : 'website' ?>">
<meta property="og:site_name" content="Aloe Credit">
<meta property="og:locale" content="en_ZA">
<meta property="og:title" content="<?= e($o['title']) ?>">
<meta property="og:description" content="<?= e($o['description'] ?? '') ?>">
<meta property="og:url" content="<?= e(site_url($path)) ?>">
<meta property="og:image" content="<?= e(site_url('/assets/img/share.png')) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Aloe Credit: rand loans against crypto, under your brand">
<meta name="twitter:card" content="summary_large_image">
<?php else: ?>
<meta name="robots" content="noindex">
<?php endif; ?>
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/img/logo-180.png">
<link rel="preload" href="/assets/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('/assets/css/site.css') ?>">
<script src="<?= asset('/assets/js/site.js') ?>" defer></script>
<?php foreach ($o['scripts'] ?? [] as $script): ?>
<script src="<?= asset('/assets/js/' . $script) ?>" defer></script>
<?php endforeach; ?>
<?= implode('', array_map('json_ld', $schema)) ?>
</head>
<body class="<?= e($o['class'] ?? 'inner') ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="top">
  <a class="brand" href="/" aria-label="Aloe Credit, home"><?= logo_lockup() ?></a>
  <button class="menu-button" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
  <nav id="menu" class="menu" aria-label="Main">
    <a href="/partners"<?= $here('/partners') ?>>Partners</a>
    <a href="/borrowers"<?= $here('/borrowers') ?>>Borrowers</a>
    <a href="/loan-simulator"<?= $here('/loan-simulator') ?>>Simulator</a>
    <a href="/insights/"<?= $here('/insights') ?>>Insights</a>
    <?php if ($user): ?>
    <a href="<?= $user['role'] === 'admin' ? '/admin/' : '/dashboard' ?>"<?= $here('/dashboard') ?>>My account</a>
    <?php else: ?>
    <a href="/login"<?= $here('/login') ?>>Sign in</a>
    <?php endif; ?>
    <a class="button small" href="/contact"<?= $here('/contact') ?>>Talk to us</a>
  </nav>
</header>
<main id="main" tabindex="-1">
    <?php
    if ($message = take_flash()) {
        echo '<p class="notice" role="status">' . e($message) . '</p>';
    }
}

function page_end(): void
{
    ?>
</main>
<footer class="foot">
  <div class="foot-in">
    <a class="brand" href="/" aria-label="Aloe Credit, home"><?= logo_lockup() ?></a>
    <nav aria-label="Footer">
      <a href="/partners">Partners</a><a href="/borrowers">Borrowers</a><a href="/loan-simulator">Loan simulator</a>
      <a href="/insights/">Insights</a><a href="/questions">Questions</a><a href="/about">About</a><a href="/security">Security</a><a href="/contact">Contact</a>
    </nav>
    <nav aria-label="Legal">
      <a href="/risk-disclosure">Risk disclosure</a><a href="/privacy">Privacy</a><a href="/terms">Website terms</a>
    </nav>
    <p>Borrowing against crypto carries risk. If the price falls you may have to add security or repay early, and pledged assets can be sold. Figures on this site are worked examples, not an offer of credit. All facilities are subject to identity checks, credit approval and a signed agreement.</p>
    <p>Aloe Credit (Pty) Ltd<?= env('COMPANY_REG_NUMBER') ? ', registration ' . e(env('COMPANY_REG_NUMBER')) : '' ?>, Cape Town, South Africa.<?= env('LICENCE_STATEMENT') ? ' ' . e(env('LICENCE_STATEMENT')) : '' ?></p>
  </div>
</footer>
</body>
</html>
    <?php
}

/** A short page that ends the request. Used for errors, so it must not depend on the database. */
function stop_with(int $status, string $title, string $text): never
{
    http_response_code($status);
    header('Cache-Control: no-store');
    ?>
<!DOCTYPE html>
<html lang="en-ZA"><head><meta charset="utf-8"><title><?= e($title) ?> | Aloe Credit</title><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="<?= asset('/assets/css/site.css') ?>"></head>
<body class="stop"><main><a class="brand" href="/" aria-label="Aloe Credit, home"><?= logo_lockup() ?></a><h1><?= e($title) ?></h1><p><?= e($text) ?></p><p><a class="button" href="/">Go to the home page</a></p></main></body></html>
    <?php
    exit;
}

function form_error(string $message): string
{
    return $message === '' ? '' : '<p class="form-error" role="alert">' . e($message) . '</p>';
}

/** Label, input and hint, wired together for screen readers. */
function field(string $name, string $label, array $a = [], string $hint = ''): string
{
    $a += ['type' => 'text', 'required' => true];
    $attrs = '';
    foreach ($a as $key => $value) {
        $attrs .= $value === true ? " $key" : ($value === false || $value === null ? '' : " $key=\"" . e((string) $value) . '"');
    }
    $hintId = $hint ? " aria-describedby=\"$name-hint\"" : '';
    return "<div class=\"field\"><label for=\"$name\">" . e($label) . "</label><input id=\"$name\" name=\"$name\"$attrs$hintId>"
        . ($hint ? "<p class=\"hint\" id=\"$name-hint\">" . e($hint) . '</p>' : '') . '</div>';
}
