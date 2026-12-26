<?php
// UIkit 3 framework defaults for the shipped template set.

$template_default['classes'] = array_replace($template_default['classes'] ?? [], array (
  'navlist-link-class' => 'uk-link-reset',
  'navlist-bs-link' => 'uk-link-reset',
  'navlist-bs-dropdown' => '',
  'navlist-bs-dropdown-toggle' => '',
  'cp-paginate-link' => '',
  'cp-paginate-link-active' => 'uk-active',
  'cp-paginate-link-disabled' => 'uk-disabled',
  'search-paginate-link' => '',
  'search-paginate-link-active' => 'uk-active',
  'search-paginate-link-disabled' => 'uk-disabled',
  'newsletter-table' => 'uk-table uk-table-divider',
  'newsletter-table-subscription' => 'uk-list uk-list-divider',
  'newsletter-input-email' => 'uk-input',
  'newsletter-input-name' => 'uk-input',
  'newsletter-checkbox-item' => '',
  'newsletter-submit-button' => 'uk-button uk-button-primary',
  'newsletter-align-left' => 'uk-align-left',
  'newsletter-align-center' => 'uk-align-center',
  'newsletter-align-right' => 'uk-align-right',
));
$template_default['attributes'] = array_replace($template_default['attributes'] ?? [], array (
  'navlist-bs-dropdown-data' => '',
  'navlist-bs-dropdown-caret' => '',
  'cpgroup' => 'data',
  'cpgroup_custom' => array (
    'bs-row-container' => array (
      'title' => 'Container / Grid',
      'prefix' => '<div class="uk-container"><div class="uk-grid" uk-grid>',
      'suffix' => '</div></div>',
    ),
  ),
  'cp-paginate' => array (
    'wrap-prefix' => '<ul class="uk-pagination">',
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
  'prefix' => '<mark>',
  'suffix' => '</mark>',
));
$template_default['settings']['form_field_markup'] = array_replace($template_default['settings']['form_field_markup'] ?? [], array (
  'input' => array('class' => 'uk-input'),
  'textarea' => array('class' => 'uk-textarea'),
  'select' => array('class' => 'uk-select'),
  'list' => array('class' => 'uk-select'),
  'upload' => array('class' => ''),
  'submit' => array('class' => 'uk-button uk-button-primary'),
  'reset' => array('class' => 'uk-button uk-button-default'),
  'field_label' => array('class' => 'uk-form-label'),
  'field_wrapper' => array('class' => ''),
  'field_error' => array('class' => 'uk-text-danger uk-text-small'),
  'field_success' => array('class' => 'uk-alert uk-alert-success'),
  'field_group' => array('class' => 'uk-margin-bottom'),
  'checkbox' => array('wrapper' => 'uk-form-controls', 'wrapper_inline' => 'uk-form-controls uk-display-inline-block', 'wrapper_inline_replace' => true, 'input' => 'uk-checkbox', 'input_attributes' => '', 'label' => '', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'wrap'),
  'radio' => array('wrapper' => 'uk-form-controls', 'wrapper_inline' => 'uk-form-controls uk-display-inline-block', 'wrapper_inline_replace' => true, 'input' => 'uk-radio', 'input_attributes' => '', 'label' => '', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'wrap'),
  'checkbox_bs' => array('wrapper' => 'uk-form-controls', 'wrapper_inline' => 'uk-form-controls uk-display-inline-block', 'wrapper_inline_replace' => true, 'input' => 'uk-checkbox', 'input_attributes' => '', 'label' => '', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'wrap'),
  'radio_bs' => array('wrapper' => 'uk-form-controls', 'wrapper_inline' => 'uk-form-controls uk-display-inline-block', 'wrapper_inline_replace' => true, 'input' => 'uk-radio', 'input_attributes' => '', 'label' => '', 'label_inline' => '', 'label_attributes' => '', 'label_position' => 'wrap'),
));
