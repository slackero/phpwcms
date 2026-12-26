<?php

/**
 * Bootstrap 5 page layout presets for fresh installations.
 *
 * Each layout defines a layout template maintext skeleton. Names and markup
 * are stored in the database rows created by the setup wizard.
 */

return [
    'errortext' => <<<'HTML'
[404]
<div class="container py-5 text-center">
  <h1 class="display-1 text-muted">404</h1>
  <h2 class="h4 mb-3">@@Page Not Found@@</h2>
  <p class="lead text-muted mb-4">@@The requested page was not found.@@</p>
  <a href="{SITE}" class="btn btn-primary"><i class="bi bi-house-door me-1"></i> @@Back to Home@@</a>
</div>
[/404]
[404_ELSE]
<div class="alert alert-info my-4 text-center">
  <i class="bi bi-info-circle me-2"></i> @@No articles available in this category yet.@@
</div>
[/404_ELSE]
HTML,
    'layouts' => [
        'full' => [
            'name' => 'Full width',
            'maintext' => <<<'HTML'
<header class="navbar navbar-expand-lg navbar-light bg-light border-bottom sticky-top mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="{SITE}">phpwcms</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="@@Toggle navigation@@">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarMain">
      <nav class="me-auto" aria-label="@@Main navigation@@">
        {NAV_LIST_UL:PB,0,0,|navbar-nav me-auto mb-2 mb-lg-0,active}
      </nav>
    </div>
  </div>
</header>

<main class="site-main py-4">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><span class="text-muted">@@You are here@@:</span></li>
        <li class="breadcrumb-item active" aria-current="page">{BREADCRUMB}</li>
      </ol>
    </nav>
    <div class="site-content">
      {CONTENT}
    </div>
  </div>
</main>

<footer class="site-footer bg-light border-top mt-auto py-4 text-center text-muted small">
  <div class="container">
    <p class="mb-0">&copy; <a href="https://www.phpwcms.org" target="_blank" rel="noopener noreferrer" class="text-muted text-decoration-none">phpwcms</a></p>
  </div>
</footer>
HTML,
        ],
        'left' => [
            'name' => 'Left sidebar',
            'maintext' => <<<'HTML'
<header class="navbar navbar-expand-lg navbar-light bg-light border-bottom sticky-top mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="{SITE}">phpwcms</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="@@Toggle navigation@@">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarMain">
      <nav class="me-auto" aria-label="@@Main navigation@@">
        {NAV_LIST_UL:PB,0,0,|navbar-nav me-auto mb-2 mb-lg-0,active}
      </nav>
    </div>
  </div>
</header>

<main class="site-main py-4">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><span class="text-muted">@@You are here@@:</span></li>
        <li class="breadcrumb-item active" aria-current="page">{BREADCRUMB}</li>
      </ol>
    </nav>
    <div class="row g-4">
      <aside class="col-12 col-lg-3 site-sidebar">
        {LEFT}
      </aside>
      <div class="col-12 col-lg-9 site-content">
        {CONTENT}
      </div>
    </div>
  </div>
</main>

<footer class="site-footer bg-light border-top mt-auto py-4 text-center text-muted small">
  <div class="container">
    <p class="mb-0">&copy; <a href="https://www.phpwcms.org" target="_blank" rel="noopener noreferrer" class="text-muted text-decoration-none">phpwcms</a></p>
  </div>
</footer>
HTML,
        ],
        'right' => [
            'name' => 'Right sidebar',
            'maintext' => <<<'HTML'
<header class="navbar navbar-expand-lg navbar-light bg-light border-bottom sticky-top mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="{SITE}">phpwcms</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="@@Toggle navigation@@">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarMain">
      <nav class="me-auto" aria-label="@@Main navigation@@">
        {NAV_LIST_UL:PB,0,0,|navbar-nav me-auto mb-2 mb-lg-0,active}
      </nav>
    </div>
  </div>
</header>

<main class="site-main py-4">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><span class="text-muted">@@You are here@@:</span></li>
        <li class="breadcrumb-item active" aria-current="page">{BREADCRUMB}</li>
      </ol>
    </nav>
    <div class="row g-4">
      <div class="col-12 col-lg-9 site-content">
        {CONTENT}
      </div>
      <aside class="col-12 col-lg-3 site-sidebar">
        {RIGHT}
      </aside>
    </div>
  </div>
</main>

<footer class="site-footer bg-light border-top mt-auto py-4 text-center text-muted small">
  <div class="container">
    <p class="mb-0">&copy; <a href="https://www.phpwcms.org" target="_blank" rel="noopener noreferrer" class="text-muted text-decoration-none">phpwcms</a></p>
  </div>
</footer>
HTML,
        ],
    ],
];
