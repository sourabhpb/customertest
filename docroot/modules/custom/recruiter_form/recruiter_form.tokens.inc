<?php

/**
 * @file
 * Builds placeholder replacement tokens for webforms and submissions.
 */

use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Component\Uuid\Uuid;

/**
 * Implements hook_token_info().
 */
function recruiter_form_token_info()
: array {
  // Setup up a new type.
  // The type would be used infront of the token.
  // E.g custom-type:custom-token, just like site:name.
  $types['reward-calculation'] = [
    'name'        => t("Reward Calculation"),
    'description' => t("Reward Calculation tokens using webform"),
  ];

  // Setup a custom sitewide token.
  $custom['calculation-data'] = [
    'name'        => t("Calculation Data"),
    'description' => t("Calculation Data based on the details entered by the user in webform"),
  ];
  $custom['values'] = [
    'name'        => t("Calculation Data Values"),
    'description' => t("Calculation Data get single field Value. Replace ? with field value."),
    'dynamic' => TRUE,
  ];

  return [
    'types'  => $types,
    'tokens' => [
      'reward-calculation' => $custom,
    ],
  ];
}

/**
 * Implements hook_tokens().
 */
function recruiter_form_tokens($type, $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata)
: array {

  $replacements = [];
  $token_service = \Drupal::token();
  $bubbleable_metadata->addCacheContexts(['url.query_args:uid']);
  // If the type is the one that we want.
  if ($type == 'reward-calculation') {
    foreach ($tokens as $name => $original) {
      switch ($name) {
        case 'calculation-data':
          $storedValues = get_stored_values();
          $renderable = [
            '#theme'     => 'recruiter_form_reward_calculation',
            '#resultSet' => $storedValues['resultSet'],
          ];
          $rendered = \Drupal::service('renderer')->renderPlain($renderable);
          $replacements[$original] = $rendered;
          break;

        case 'values':
          $storedValues = get_stored_values();
          $replacements[$original] = $storedValues['resultSet'];
          break;
      }
    }
    if ($value_tokens = $token_service->findWithPrefix($tokens, 'values')) {
      $storedValues = get_stored_values();
      foreach ($value_tokens as $value_token => $original) {
        $value = $storedValues['resultSet'][$value_token] ?? NULL;
        if ($value !== NULL) {
          $replacements[$original] = $value;
        }
      }
    }
  }

  // Return the result so that we can now use the token.
  return $replacements;
}

/**
 * Get Private store data.
 */
function get_stored_values()
: array {
  $webform_uuid = \Drupal::request()->query->get('uid');
  if (!Uuid::isValid($webform_uuid)) {
    return [];
  }
  else {
    return [
      'resultSet' => \Drupal::service('tempstore.private')->get('reward_calculation_results')->get('resultSet-' . $webform_uuid) ?? [],
    ];
  }
}
