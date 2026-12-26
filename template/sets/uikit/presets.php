<?php

/**
 * UIkit page layout presets for fresh installations.
 *
 * Each layout defines a layout template maintext skeleton. Names and markup
 * are stored in the database rows created by the setup wizard.
 */

$header = <<<'HTML'
<header class="uk-section uk-section-small uk-section-muted uk-padding-remove-vertical">
  <div class="uk-container">
    <div class="uk-navbar-container uk-navbar-transparent" uk-navbar role="navigation" aria-label="@@Main navigation@@">
      <div class="uk-navbar-left">
        <a class="uk-navbar-item uk-logo" href="{SITE}">phpwcms</a>
      </div>
      <div class="uk-navbar-right">
        {NAV_LIST_UL:PB,0,0,|uk-navbar-nav,uk-active}
      </div>
    </div>
  </div>
</header>
HTML;

$footer = <<<'HTML'
<footer class="uk-section uk-section-small uk-section-muted uk-text-center">
  <div class="uk-container">
    <p class="uk-margin-remove">&copy; <a href="https://www.phpwcms.org" target="_blank" rel="noopener noreferrer">phpwcms</a></p>
  </div>
</footer>
HTML;

return [
    'errortext' => <<<'HTML'
[404]
<div class="uk-section uk-text-center">
  <h1 class="uk-heading-large">404</h1>
  <h2 class="uk-h3">@@Page Not Found@@</h2>
  <p class="uk-text-lead">@@The requested page was not found.@@</p>
  <a href="{SITE}" class="uk-button uk-button-primary">@@Back to Home@@</a>
</div>
[/404]
[404_ELSE]
<div class="uk-alert uk-alert-primary uk-margin-medium-top uk-text-center">
  <p>@@No articles available in this category yet.@@</p>
</div>
[/404_ELSE]
HTML,
    'layouts' => [
        'full' => [
            'name' => 'Full width',
            'maintext' => $header . "\n\n" . <<<'HTML'
<main class="site-main uk-section">
  <div class="uk-container">
    <nav aria-label="breadcrumb" class="uk-margin-bottom">
      <p class="uk-text-meta">@@You are here@@: {BREADCRUMB}</p>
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
<main class="site-main uk-section">
  <div class="uk-container">
    <nav aria-label="breadcrumb" class="uk-margin-bottom">
      <p class="uk-text-meta">@@You are here@@: {BREADCRUMB}</p>
    </nav>
    <div class="uk-grid uk-grid-medium" uk-grid>
      <aside class="uk-width-1-4@m site-sidebar">
        {LEFT}
      </aside>
      <div class="uk-width-expand@m site-content">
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
<main class="site-main uk-section">
  <div class="uk-container">
    <nav aria-label="breadcrumb" class="uk-margin-bottom">
      <p class="uk-text-meta">@@You are here@@: {BREADCRUMB}</p>
    </nav>
    <div class="uk-grid uk-grid-medium" uk-grid>
      <div class="uk-width-expand@m site-content">
        {CONTENT}
      </div>
      <aside class="uk-width-1-4@m site-sidebar">
        {RIGHT}
      </aside>
    </div>
  </div>
</main>
HTML . "\n\n" . $footer,
        ],
    ],
];
