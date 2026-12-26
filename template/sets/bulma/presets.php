<?php

/**
 * Bulma page layout presets for fresh installations.
 *
 * Each layout defines a layout template maintext skeleton. Names and markup
 * are stored in the database rows created by the setup wizard.
 */

$header = <<<'HTML'
<header class="section p-4">
  <div class="container">
    <nav class="navbar" aria-label="@@Main navigation@@">
      <div class="navbar-brand">
        <a class="navbar-item has-text-weight-bold" href="{SITE}">phpwcms</a>
      </div>
      <div class="navbar-menu is-active">
        {NAV_LIST_UL:PB,0,0,|navbar-start,is-active}
      </div>
    </nav>
  </div>
</header>
HTML;

$footer = <<<'HTML'
<footer class="footer">
  <div class="container">
    <p class="has-text-centered is-size-7">&copy; <a href="https://www.phpwcms.org" target="_blank" rel="noopener noreferrer">phpwcms</a></p>
  </div>
</footer>
HTML;

return [
    'errortext' => <<<'HTML'
[404]
<div class="container p-4 has-text-centered">
  <h1 class="title is-1">404</h1>
  <h2 class="subtitle">@@Page Not Found@@</h2>
  <p>@@The requested page was not found.@@</p>
  <a href="{SITE}" class="button is-primary">@@Back to Home@@</a>
</div>
[/404]
[404_ELSE]
<div class="notification is-info mt-4 has-text-centered">
  @@No articles available in this category yet.@@
</div>
[/404_ELSE]
HTML,
    'layouts' => [
        'full' => [
            'name' => 'Full width',
            'maintext' => $header . "\n\n" . <<<'HTML'
<main class="section">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
      <p class="is-size-7">@@You are here@@: {BREADCRUMB}</p>
    </nav>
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
<main class="section">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
      <p class="is-size-7">@@You are here@@: {BREADCRUMB}</p>
    </nav>
    <div class="columns">
      <aside class="column is-3 site-sidebar">
        {LEFT}
      </aside>
      <div class="column is-9 site-content">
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
<main class="section">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
      <p class="is-size-7">@@You are here@@: {BREADCRUMB}</p>
    </nav>
    <div class="columns">
      <div class="column is-9 site-content">
        {CONTENT}
      </div>
      <aside class="column is-3 site-sidebar">
        {RIGHT}
      </aside>
    </div>
  </div>
</main>
HTML . "\n\n" . $footer,
        ],
    ],
];
