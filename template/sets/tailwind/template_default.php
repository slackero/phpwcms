<?php
// Tailwind CSS 4 defaults for the shipped template set.

$template_default['classes'] = array_replace($template_default['classes'] ?? [], array (
  'navlist-link-class' => 'inline-block px-3 py-2 text-sm font-medium text-slate-700 hover:text-blue-600',
  'navlist-bs-link' => 'inline-block px-3 py-2 text-sm font-medium text-slate-700 hover:text-blue-600',
  'navlist-bs-dropdown' => 'relative',
  'navlist-bs-dropdown-toggle' => 'inline-flex items-center gap-1',
  'cp-paginate-link' => 'inline-block rounded border border-slate-300 px-3 py-1 text-sm text-blue-600 no-underline hover:bg-slate-100',
  'cp-paginate-link-active' => 'inline-block rounded border border-blue-600 bg-blue-600 px-3 py-1 text-sm text-white no-underline',
  'cp-paginate-link-disabled' => 'inline-block rounded border border-slate-200 px-3 py-1 text-sm text-slate-400 no-underline',
  'search-paginate-link' => 'inline-block rounded border border-slate-300 px-3 py-1 text-sm text-blue-600 no-underline hover:bg-slate-100',
  'search-paginate-link-active' => 'inline-block rounded border border-blue-600 bg-blue-600 px-3 py-1 text-sm text-white no-underline',
  'search-paginate-link-disabled' => 'inline-block rounded border border-slate-200 px-3 py-1 text-sm text-slate-400 no-underline',
  'newsletter-table' => 'w-full border-collapse',
  'newsletter-table-subscription' => 'space-y-2',
  'newsletter-input-email' => 'block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500',
  'newsletter-input-name' => 'block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500',
  'newsletter-checkbox-item' => '',
  'newsletter-submit-button' => 'inline-flex items-center rounded-md bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700',
  'newsletter-align-left' => 'float-left',
  'newsletter-align-center' => 'mx-auto block',
  'newsletter-align-right' => 'float-right',
));
$template_default['attributes'] = array_replace($template_default['attributes'] ?? [], array (
  'navlist-bs-dropdown-data' => '',
  'navlist-bs-dropdown-caret' => '',
  'cpgroup' => 'data',
  'cpgroup_custom' => array (
    'bs-row-container' => array (
      'title' => 'Container / Row',
      'prefix' => '<div class="mx-auto w-full max-w-6xl px-4"><div class="grid gap-4">',
      'suffix' => '</div></div>',
    ),
  ),
  'cp-paginate' => array (
    'wrap-prefix' => '<ul class="flex list-none flex-wrap gap-1 p-0">',
    'wrap-suffix' => '</ul>',
    'link-prefix' => '<li>',
    'link-suffix' => '</li>',
    'value-prefix' => '',
    'value-suffix' => '',
    'href-disabled' => '',
  ),
  'data-gallery' => 'gallery',
));
$template_default['search_highlight'] = array_replace($template_default['search_highlight'] ?? [], array (
  'prefix' => '<mark class="rounded bg-yellow-200 px-0.5">',
  'suffix' => '</mark>',
));
$template_default['settings']['form_field_markup'] = array_replace($template_default['settings']['form_field_markup'] ?? [], array (
  'input' => array('class' => 'block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500'),
  'textarea' => array('class' => 'block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500'),
  'select' => array('class' => 'block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500'),
  'list' => array('class' => 'block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500'),
  'upload' => array('class' => 'block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900'),
  'submit' => array('class' => 'inline-flex items-center rounded-md bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700'),
  'reset' => array('class' => 'inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100'),
  'field_label' => array('class' => 'mb-1 block text-sm font-medium text-slate-700'),
  'field_wrapper' => array('class' => ''),
  'field_error' => array('class' => 'mt-1 text-sm text-red-700'),
  'field_success' => array('class' => 'rounded-md border border-green-200 bg-green-50 px-4 py-3 text-green-900'),
  'field_group' => array('class' => 'mb-3'),
  'checkbox' => array('wrapper' => 'flex items-center gap-2', 'wrapper_inline' => 'inline-flex items-center gap-2 mr-4', 'wrapper_inline_replace' => true, 'input' => 'h-4 w-4 rounded border-slate-300 text-blue-600', 'input_attributes' => '', 'label' => 'text-sm text-slate-700', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'after'),
  'radio' => array('wrapper' => 'flex items-center gap-2', 'wrapper_inline' => 'inline-flex items-center gap-2 mr-4', 'wrapper_inline_replace' => true, 'input' => 'h-4 w-4 border-slate-300 text-blue-600', 'input_attributes' => '', 'label' => 'text-sm text-slate-700', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'after'),
  'checkbox_bs' => array('wrapper' => 'flex items-center gap-2', 'wrapper_inline' => 'inline-flex items-center gap-2 mr-4', 'wrapper_inline_replace' => true, 'input' => 'h-4 w-4 rounded border-slate-300 text-blue-600', 'input_attributes' => '', 'label' => 'text-sm text-slate-700', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'after'),
  'radio_bs' => array('wrapper' => 'flex items-center gap-2', 'wrapper_inline' => 'inline-flex items-center gap-2 mr-4', 'wrapper_inline_replace' => true, 'input' => 'h-4 w-4 border-slate-300 text-blue-600', 'input_attributes' => '', 'label' => 'text-sm text-slate-700', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'after'),
));
