<?php

/**
 * Plain framework-free page layout presets for fresh installations.
 *
 * Each layout defines a layout template maintext skeleton. Names and markup
 * are stored in the database rows created by the setup wizard.
 */

$header = <<<'HTML'
<header class="site-header">
  <div class="container site-header-inner">
    <a class="site-brand" href="{SITE}">phpwcms</a>
    <nav class="site-nav" aria-label="@@Main navigation@@">
      {NAV_LIST_UL:PB,0,0,|site-nav-list,active}
    </nav>
  </div>
</header>
HTML;

$footer = <<<'HTML'
<footer class="site-footer">
  <div class="container">
    <p>&copy; <a href="https://www.phpwcms.org" target="_blank" rel="noopener noreferrer">phpwcms</a></p>
  </div>
</footer>
HTML;

return [
    'errortext' => <<<'HTML'
[404]
<div class="container site-error">
  <h1>404</h1>
  <h2>@@Page Not Found@@</h2>
  <p>@@The requested page was not found.@@</p>
  <p><a href="{SITE}">@@Back to Home@@</a></p>
</div>
[/404]
[404_ELSE]
<div class="container site-notice">
  <p>@@No articles available in this category yet.@@</p>
</div>
[/404_ELSE]
HTML,
    'layouts' => [
        'full' => [
            'name' => 'Full width',
            'maintext' => $header . "\n\n" . <<<'HTML'
<main class="site-main">
  <div class="container">
    <nav aria-label="breadcrumb" class="site-breadcrumb">
      <span>@@You are here@@:</span> {BREADCRUMB}
    </nav>
    <div class="site-layout">
      <div class="site-content">
        {CONTENT}
      </div>
    </div>
  </div>
</main>
HTML . "\n\n" . $footer,
        ],
        'left' => [
            'name' => 'Left sidebar',
            'maintext' => $header . "\n\n" . <<<'HTML'
<main class="site-main">
  <div class="container">
    <nav aria-label="breadcrumb" class="site-breadcrumb">
      <span>@@You are here@@:</span> {BREADCRUMB}
    </nav>
    <div class="site-layout site-layout-left">
      <aside class="site-sidebar">
        {LEFT}
      </aside>
      <div class="site-content">
        {CONTENT}
      </div>
    </div>
  </div>
</main>
HTML . "\n\n" . $footer,
        ],
        'right' => [
            'name' => 'Right sidebar',
            'maintext' => $header . "\n\n" . <<<'HTML'
<main class="site-main">
  <div class="container">
    <nav aria-label="breadcrumb" class="site-breadcrumb">
      <span>@@You are here@@:</span> {BREADCRUMB}
    </nav>
    <div class="site-layout site-layout-right">
      <div class="site-content">
        {CONTENT}
      </div>
      <aside class="site-sidebar">
        {RIGHT}
      </aside>
    </div>
  </div>
</main>
HTML . "\n\n" . $footer,
        ],
    ],
];
