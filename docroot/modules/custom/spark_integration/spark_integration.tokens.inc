<?php

/**
 * @file
 * Builds placeholder replacement tokens for webforms and submissions.
 */

use Drupal\Core\Render\BubbleableMetadata;

/**
 * Implements hook_token_info().
 */
function spark_integration_token_info()
: array {
  // Setup up a new type.
  // The type would be used infront of the token.
  // E.g custom-type:custom-token, just like site:name.
  $types['spark'] = [
    'name'        => t("spark"),
    'description' => t("spark tokens using webform"),
  ];

  // Setup a custom sitewide token.
  $custom['values'] = [
    'name'        => t("Calculation Data Values and markups"),
    'description' => t("Calculation Data get single field Value. Replace ? with field value."),
    'dynamic' => TRUE,
  ];
  $tokens['spark'] = $custom;

  // GLobal value from spark.
  $types['spark-global'] = [
    'name'        => t("Spark global"),
    'description' => t("Global spark values"),
  ];

  $spark_global = [];
  $spark_global['values'] = [
    'name'        => t("Spark global values"),
    'description' => t("Global spark values. Replace ? with spark response key."),
    'dynamic' => TRUE,
  ];
  $spark_global['values-formatted'] = [
    'name'        => t("Spark global formatted values"),
    'description' => t("Global spark values. Replace ? with spark response key."),
    'dynamic' => TRUE,
  ];
  // Setup a custom sitewide token.
  $config = \Drupal::service('config.factory')->getEditable('spark_integration.token_settings');
  $sparkTokenEnable = (bool) $config->get('spark_token_enable');
  if ($sparkTokenEnable) {
    $sparkTokenExposeKeys = $config->get('spark_response_keys_token_expose') ? explode(",", $config->get('spark_response_keys_token_expose')) : [];
    if (!empty($sparkTokenExposeKeys)) {
      foreach ($sparkTokenExposeKeys as $sparkTokenExposeKey) {
        $spark_global[$sparkTokenExposeKey] = [
          'name'        => t('%sparkTokenExposeKey', ['%sparkTokenExposeKey' => $sparkTokenExposeKey]),
          'description' => t("Global values of spark response key:  %sparkTokenExposeKey", ['%sparkTokenExposeKey' => $sparkTokenExposeKey]),
        ];
      }
    }
  }

  $tokens['spark-global'] = $spark_global;
  return [
    'types'  => $types,
    'tokens' => $tokens,
  ];
}

/**
 * Implements hook_tokens().
 */
function spark_integration_tokens($type, $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata)
: array {

  $replacements = [];
  $token_service = \Drupal::token();
  // If the type is the one that we want.
  if ($type == 'spark') {
    foreach ($tokens as $name => $original) {
      switch ($name) {
        case 'values':
          $storedValues = get_stored_spark_values();
          $replacements[$original] = $storedValues['resultSet'];
          break;
      }
    }
    if ($value_tokens = $token_service->findWithPrefix($tokens, 'values')) {
      $storedValues = get_stored_spark_values();
      foreach ($value_tokens as $value_token => $original) {
        $value = $storedValues['resultSet'][$value_token] ?? NULL;
        if ($value !== NULL) {
          $replacements[$original] = $value;
        }
      }
    }
  }

  if ($type == 'spark-global') {
    $config = \Drupal::service('config.factory')->getEditable('spark_integration.token_settings');
    // For dynamic selected the response keys.
    $sparkTokenExposeKeys = $config->get('spark_response_keys_token_expose') ? explode(",", $config->get('spark_response_keys_token_expose')) : [];
    if (!empty($sparkTokenExposeKeys)) {
      $storedValues = get_spark_values();
      foreach ($sparkTokenExposeKeys as $sparkTokenExposeKey) {
        foreach ($tokens as $name => $original) {
          $value = $storedValues['results'][$sparkTokenExposeKey] ?? NULL;
          if ($value !== NULL) {
            $replacements[$original] = $value;
          }
          if ($name == $sparkTokenExposeKey) {
            break;
          }
        }
      }
    }
    // For dynamic all the response keys.
    if ($value_tokens = $token_service->findWithPrefix($tokens, 'values')) {
      $storedValues = get_spark_values();
      foreach ($value_tokens as $value_token => $original) {
        $value = $storedValues['results'][$value_token] ?? NULL;
        if ($value !== NULL) {
          $replacements[$original] = $value;
        }
      }
    }
    // For dynamic all the response keys with formatted.
    if ($value_tokens = $token_service->findWithPrefix($tokens, 'values-formatted')) {
      $storedValues = get_spark_values(TRUE);
      foreach ($value_tokens as $value_token => $original) {
        $value = $storedValues['results'][$value_token] ?? NULL;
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
function get_stored_spark_values()
: array {
  return [
    'resultSet' => \Drupal::service('tempstore.private')->get('spark_results')->get('resultSet'),
  ];
}

/**
 * Get spark data.
 */
function get_spark_values($formatted = FALSE)
: array {
  $current_user_id = \Drupal::currentUser()->id();
  $output = \Drupal::service('spark_integration.coherent_spark_service')->getCacheData('spark:cached:user:' . $current_user_id);
  if ($formatted) {
    $results = $output;
    unset($output);
    if (!empty($results)) {
      foreach ($results as $key => $result) {
        if (is_numeric($result) || is_float($result)) {
          if (is_float($result)) {
            $output[$key] = number_format($result, 2, '.', ',');
          }
          else {
            $output[$key] = number_format($result, 0, '.', ',');
          }
        }
        else {
          $output[$key] = $result;
        }
      }
    }
  }
  return [
    'results' => $output,
  ];
}
