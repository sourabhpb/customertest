<?php

/**
 * @file
 * Provides custom tokens.
 */

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Datetime\Entity\DateFormat;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\node\Entity\Node;

/**
 * Implements hook_token_info().
 */
function common_services_client_token_info(): array {
  $info = [];

  // Define a new group of tokens.
  $info['types']['commonservices'] = [
    'name' => t('Common Services Tokens'),
    'description' => t('Tokens for the Common Services module.'),
  ];

  // Dynamically define tokens for all fields of the content type.
  $entity_field_manager = \Drupal::service('entity_field.manager');
  $config = \Drupal::config('common_services.settings');
  $content_type = $config->get('content_type');
  $fields = $entity_field_manager->getFieldDefinitions('node', $content_type);

  foreach ($fields as $field_name => $field_definition) {
    $info['tokens']['commonservices']["stockprice:symbol:$field_name"] = [
      'name' => t('@field_name', ['@field_name' => $field_definition->getLabel()]),
      'description' => t('The @field_label of the stock. Use format [commonservices:stockprice:symbol:[value]:@field_name], where [value] is the node title.',
        ['@field_label' => $field_definition->getLabel(), '@field_name' => $field_name]),
    ];
  }

  return $info;
}

/**
 * Adding data to tokens.
 *
 * @return array
 *   An array of replacements for the tokens.
 */
function common_services_client_tokens($type, $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata): array {
  $replacements = [];

  // Get the stock token service.
  $stock_token_service = \Drupal::service('common_services_client.stock_token_service');

  // Check if the token type is 'commonservices'.
  if ($type == 'commonservices') {
    foreach ($tokens as $name => $original) {
      // Extract stock symbol, field, and optional format from the token name.
      if (preg_match('/stockprice:symbol:([^:]+):([^:]+)(?::(.+))?/', $name, $matches)) {
        $symbol = $matches[1];
        $field = $matches[2];
        $format_machine_name = $matches[3];

        // Fetch the stock node by title.
        $node = $stock_token_service->getStockNodeByTitle($symbol);

        if ($node instanceof Node && $node->hasField($field)) {
          $field_value = $node->get($field)->value;

          // Check if the field is a date field and needs formatting.
          if ($node->get($field)->getFieldDefinition()->getType() == 'datetime') {
            // Load all date formats.
            $date_formats = DateFormat::loadMultiple();

            // Check if the format machine name exists in the available formats.
            if (isset($date_formats[$format_machine_name])) {
              // Get the date format pattern.
              $date_format_pattern = $date_formats[$format_machine_name]->getPattern();

              // Format the date using DrupalDateTime.
              $date = new DrupalDateTime($field_value);
              $formatted_date = $date->format($date_format_pattern);

              $replacements[$original] = $formatted_date;
            }
            else {
              $replacements[$original] = $field_value;
            }
          }
          else {
            $replacements[$original] = $field_value;
          }

          // Add cache tags for the node.
          $bubbleable_metadata->addCacheTags($node->getCacheTags());
        }
      }
    }
  }

  return $replacements;
}
