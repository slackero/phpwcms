<?php

/**
 * Tailwind CSS page layout presets for fresh installations.
 *
 * Each layout defines a layout template maintext skeleton. Names and markup
 * are stored in the database rows created by the setup wizard. Layout rules
 * live in css/set.css so the compiled vendor stylesheet stays unchanged.
 */

$header = <<<'HTML'
<header class="site-header">
  <div class="mx-auto w-full max-w-6xl px-4 p-4 flex items-center justify-between gap-4">
    <a class="font-bold text-slate-900" href="{SITE}">phpwcms</a>
    <nav aria-label="@@Main navigation@@">
      {NAV_LIST_UL:PB,0,0,|flex items-center gap-4,font-semibold}
    </nav>
  </div>
</header>
HTML;

$footer = <<<'HTML'
<footer class="site-footer border-t p-4 text-center text-sm text-slate-500">
  <div class="mx-auto w-full max-w-6xl px-4">
    <p class="mb-0">&copy; <a href="https://www.phpwcms.org" target="_blank" rel="noopener noreferrer">phpwcms</a></p>
  </div>
</footer>
HTML;

return [
    'errortext' => <<<'HTML'
[404]
<div class="mx-auto w-full max-w-6xl px-4 p-4 text-center">
  <h1 class="font-bold text-slate-900">404</h1>
  <h2 class="font-semibold text-slate-700">@@Page Not Found@@</h2>
  <p class="text-slate-500">@@The requested page was not found.@@</p>
  <a href="{SITE}">@@Back to Home@@</a>
</div>
[/404]
[404_ELSE]
<div class="mx-auto w-full max-w-6xl px-4 p-4 text-center">
  <p class="text-slate-500">@@No articles available in this category yet.@@</p>
</div>
[/404_ELSE]
HTML,
    'layouts' => [
        'full' => [
            'name' => 'Full width',
            'maintext' => $header . "\n\n" . <<<'HTML'
<main class="site-main mx-auto w-full max-w-6xl px-4 p-4">
  <nav aria-label="breadcrumb" class="mb-4 text-sm text-slate-500">
    @@You are here@@: {BREADCRUMB}
  </nav>
  <div class="site-layout">
    <div class="site-content">
      {CONTENT}
    </div>
  </div>
</main>
HTML . "\n\n" . $footer,
        ],
        'left' => [
            'name' => 'Left sidebar',
            'maintext' => $header . "\n\n" . <<<'HTML'
<main class="site-main mx-auto w-full max-w-6xl px-4 p-4">
  <nav aria-label="breadcrumb" class="mb-4 text-sm text-slate-500">
    @@You are here@@: {BREADCRUMB}
  </nav>
  <div class="site-layout site-layout-left">
    <aside class="site-sidebar">
      {LEFT}
    </aside>
    <div class="site-content">
      {CONTENT}
    </div>
  </div>
</main>
HTML . "\n\n" . $footer,
        ],
        'right' => [
            'name' => 'Right sidebar',
            'maintext' => $header . "\n\n" . <<<'HTML'
<main class="site-main mx-auto w-full max-w-6xl px-4 p-4">
  <nav aria-label="breadcrumb" class="mb-4 text-sm text-slate-500">
    @@You are here@@: {BREADCRUMB}
  </nav>
  <div class="site-layout site-layout-right">
    <div class="site-content">
      {CONTENT}
    </div>
    <aside class="site-sidebar">
      {RIGHT}
    </aside>
  </div>
</main>
HTML . "\n\n" . $footer,
        ],
    ],
];
