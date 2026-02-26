<?php

/**
 * @file
 * Views hook implementations for the Fidelity SearchStax module.
 */

/**
 * Implements hook_views_data().
 */
function fwccms_searchstax_views_data() {
  // @todo Only enable for search api views.
  $data['views']['fwccms_searchstax_spellcheck'] = [
    'title' => t('Fidelity SearchStax Spellcheck summary'),
    'help' => t('Spellcheck results from SearchStax'),
    'area' => [
      'id' => 'fwccms_searchstax_spellcheck',
    ],
  ];

  return $data;
}
