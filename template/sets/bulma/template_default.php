<?php
// Bulma 1.0 framework defaults for the shipped template set.

$template_default['classes'] = array_replace($template_default['classes'] ?? [], array (
  'navlist-link-class' => 'navbar-item',
  'navlist-bs-link' => 'navbar-item',
  'navlist-bs-dropdown' => 'navbar-item has-dropdown is-hoverable',
  'navlist-bs-dropdown-toggle' => 'navbar-link',
  'cp-paginate-link' => 'pagination-link',
  'cp-paginate-link-active' => 'pagination-link is-current',
  'cp-paginate-link-disabled' => 'pagination-link is-disabled',
  'search-paginate-link' => 'pagination-link',
  'search-paginate-link-active' => 'pagination-link is-current',
  'search-paginate-link-disabled' => 'pagination-link is-disabled',
  'newsletter-table' => '',
  'newsletter-table-subscription' => 'ui-list-unstyled',
  'newsletter-input-email' => 'input',
  'newsletter-input-name' => 'input',
  'newsletter-checkbox-item' => '',
  'newsletter-submit-button' => 'button is-primary',
  'newsletter-align-left' => 'is-pulled-left',
  'newsletter-align-center' => 'mx-auto is-block',
  'newsletter-align-right' => 'is-pulled-right',
));
$template_default['attributes'] = array_replace($template_default['attributes'] ?? [], array (
  'navlist-bs-dropdown-data' => '',
  'navlist-bs-dropdown-caret' => '',
  'cpgroup' => 'data',
  'cpgroup_custom' => array (
    'bs-row-container' => array (
      'title' => 'Container / Columns',
      'prefix' => '<div class="container"><div class="columns is-multiline">',
      'suffix' => '</div></div>',
    ),
  ),
  'cp-paginate' => array (
    'wrap-prefix' => '<nav class="pagination" aria-label="Pagination"><ul class="pagination-list">',
    'wrap-suffix' => '</ul></nav>',
    'link-prefix' => '<li>',
    'link-suffix' => '</li>',
    'value-prefix' => '',
    'value-suffix' => '',
    'href-disabled' => '',
  ),
  'data-gallery' => 'gallery',
));
$template_default['search_highlight'] = array_replace($template_default['search_highlight'] ?? [], array (
  'prefix' => '<mark class="has-background-warning">',
  'suffix' => '</mark>',
));
$template_default['settings']['form_field_markup'] = array_replace($template_default['settings']['form_field_markup'] ?? [], array (
  'input' => array('class' => 'input'),
  'textarea' => array('class' => 'textarea'),
  'select' => array('class' => ''),
  'list' => array('class' => ''),
  'upload' => array('class' => 'input'),
  'submit' => array('class' => 'button is-primary'),
  'reset' => array('class' => 'button'),
  'field_label' => array('class' => 'label'),
  'field_wrapper' => array('class' => 'field'),
  'field_error' => array('class' => 'help is-danger'),
  'field_success' => array('class' => 'notification is-success is-light'),
  'field_group' => array('class' => 'mb-3'),
  'checkbox' => array('wrapper' => 'field', 'wrapper_inline' => 'field is-inline-block', 'wrapper_inline_replace' => true, 'input' => '', 'input_attributes' => '', 'label' => 'checkbox', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'wrap'),
  'radio' => array('wrapper' => 'field', 'wrapper_inline' => 'field is-inline-block', 'wrapper_inline_replace' => true, 'input' => '', 'input_attributes' => '', 'label' => 'radio', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'wrap'),
  'checkbox_bs' => array('wrapper' => 'field', 'wrapper_inline' => 'field is-inline-block', 'wrapper_inline_replace' => true, 'input' => '', 'input_attributes' => '', 'label' => 'checkbox', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'wrap'),
  'radio_bs' => array('wrapper' => 'field', 'wrapper_inline' => 'field is-inline-block', 'wrapper_inline_replace' => true, 'input' => '', 'input_attributes' => '', 'label' => 'radio', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'wrap'),
));
