<?php
// Plain set defaults: framework-free markup without Bootstrap utility classes.

$template_default['classes'] = array_replace($template_default['classes'] ?? [], array (
  'navlist-bs-link' => '',
  'navlist-bs-dropdown' => '',
  'navlist-bs-dropdown-toggle' => '',
  'cp-paginate-link' => '',
  'cp-paginate-link-active' => 'active',
  'cp-paginate-link-disabled' => 'disabled',
  'search-paginate-link' => '',
  'search-paginate-link-active' => 'active',
  'search-paginate-link-disabled' => 'disabled',
  'newsletter-table' => '',
  'newsletter-table-subscription' => '',
  'newsletter-input-email' => '',
  'newsletter-input-name' => '',
  'newsletter-checkbox-item' => '',
  'newsletter-submit-button' => '',
  'newsletter-align-left' => 'newsletter-align-left',
  'newsletter-align-center' => 'newsletter-align-center',
  'newsletter-align-right' => 'newsletter-align-right',
));
$template_default['attributes'] = array_replace($template_default['attributes'] ?? [], array (
  'navlist-bs-dropdown-data' => '',
  'navlist-bs-dropdown-caret' => '',
  'cpgroup_custom' => array (
    'bs-row-container' => array (
      'title' => 'Container',
      'prefix' => '<div class="container">',
      'suffix' => '</div>',
    ),
  ),
  'cp-paginate' => array (
    'wrap-prefix' => '<ul class="pagination">',
    'wrap-suffix' => '</ul>',
    'link-prefix' => '<li>',
    'link-suffix' => '</li>',
    'value-prefix' => '',
    'value-suffix' => '',
    'href-disabled' => '',
  ),
));
$template_default['settings']['form_field_markup'] = array_replace($template_default['settings']['form_field_markup'] ?? [], array (
  'input' => array('class' => ''),
  'textarea' => array('class' => ''),
  'select' => array('class' => ''),
  'list' => array('class' => ''),
  'upload' => array('class' => ''),
  'submit' => array('class' => ''),
  'reset' => array('class' => ''),
  'field_label' => array('class' => 'form-label'),
  'field_wrapper' => array('class' => 'form-field'),
  'field_error' => array('class' => 'form-error'),
  'field_success' => array('class' => 'form-success'),
  'field_group' => array('class' => ''),
  'checkbox' => array('wrapper' => 'form-checkbox', 'wrapper_inline' => '', 'input' => '', 'input_attributes' => '', 'label' => '', 'label_inline' => 'checkbox-inline', 'label_attributes' => ''),
  'radio' => array('wrapper' => 'form-radiobutton', 'wrapper_inline' => '', 'input' => '', 'input_attributes' => '', 'label' => '', 'label_inline' => 'radio-inline', 'label_attributes' => ''),
  'checkbox_bs' => array('wrapper' => 'form-checkbox', 'wrapper_inline' => '', 'input' => '', 'input_attributes' => '', 'label' => '', 'label_inline' => 'checkbox-inline', 'label_attributes' => ''),
  'radio_bs' => array('wrapper' => 'form-radiobutton', 'wrapper_inline' => '', 'input' => '', 'input_attributes' => '', 'label' => '', 'label_inline' => 'radio-inline', 'label_attributes' => ''),
));
