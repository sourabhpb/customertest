<?php

/**
 * @file
 * Provides election modeling config data into custom tokens.
 */

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Render\BubbleableMetadata;

/**
 * Implements hook_token_info().
 */
function election_modeler_token_info(): array {
  $info = [];

  $info['types']['election_modeler'] = [
    'name' => t('Election Modeler'),
    'description' => t('Tokens related to the Election Modeler module.'),
  ];

  $info['tokens']['election_modeler'] = [
    'window_open_date' => [
      'name' => t('Window Open Date'),
      'description' => t('The date when the election window opens (in system timezone).'),
    ],
    'window_close_date' => [
      'name' => t('Window Close Date'),
      'description' => t('The date when the election window closes (in system timezone).'),
    ],
    'open_message' => [
      'name' => t('Open Message'),
      'description' => t('The message displayed when the window opens.'),
    ],
    'close_message' => [
      'name' => t('Close Message'),
      'description' => t('The message displayed when the window closes.'),
    ],
    'client_name' => [
      'name' => t('Client Name'),
      'description' => t('The name of the client.'),
    ],
    'window_status' => [
      'name' => t('Window Status'),
      'description' => t('The current status of the election window (open or closed).'),
    ],
    'formatted_close_date' => [
      'name' => t('Formatted Close Date'),
      'description' => t('The formatted date when the election window closes (e.g., JUNE 16) in system timezone.'),
    ],
    'formatted_close_time' => [
      'name' => t('Formatted Close Time'),
      'description' => t('The formatted time when the election window closes (e.g., 11:59 PM) in system timezone.'),
    ],
    'window_open_status' => [
      'name' => t('Window Open Status'),
      'description' => t('Returns "show" if the election window is open, empty string otherwise.'),
    ],
    'window_close_status' => [
      'name' => t('Window Close Status'),
      'description' => t('Returns "show" if the election window is closed, empty string otherwise.'),
    ],
  ];

  return $info;
}

/**
 * Implements hook_tokens().
 */
function election_modeler_tokens($type, $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata): array {
  $replacements = [];

  if ($type == 'election_modeler') {
    $config = \Drupal::config('election_modeler.settings');
    $system_timezone = \Drupal::config('system.date')->get('timezone.default');

    foreach ($tokens as $name => $original) {
      switch ($name) {
        case 'window_open_date':
        case 'window_close_date':
          $date = DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $config->get($name), new \DateTimeZone($system_timezone));
          $replacements[$original] = $date->format('Y-m-d H:i:s');
          break;

        case 'open_message':
        case 'close_message':
        case 'client_name':
          $replacements[$original] = $config->get($name);
          break;

        case 'window_status':
          $replacements[$original] = _election_modeler_get_window_status($config);
          break;

        case 'formatted_close_date':
          $close_date = DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $config->get('window_close_date'), new \DateTimeZone($system_timezone));
          $replacements[$original] = strtoupper($close_date->format('F j'));
          break;

        case 'formatted_close_time':
          $close_date = DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $config->get('window_close_date'), new \DateTimeZone($system_timezone));
          $replacements[$original] = $close_date->format('g:i A T Y');
          break;

        case 'window_open_status':
        case 'window_close_status':
          $status = _election_modeler_get_window_status($config);
          $replacements[$original] = ($name === 'window_open_status' && $status === 'window-open') ||
          ($name === 'window_close_status' && $status === 'window-close')
            ? 'show' : '';
          break;
      }
    }
  }

  return $replacements;
}

/**
 * Helper function to determine the current status of the election window.
 */
function _election_modeler_get_window_status($config): ?string {
  $system_timezone = \Drupal::config('system.date')->get('timezone.default');
  $now = new DrupalDateTime('now', new \DateTimeZone($system_timezone));
  $open_date = DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $config->get('window_open_date'), new \DateTimeZone($system_timezone));
  $close_date = DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $config->get('window_close_date'), new \DateTimeZone($system_timezone));

  if (!$open_date || !$close_date) {
    return NULL;
  }

  if ($now >= $open_date && $now <= $close_date) {
    return 'window-open';
  }
  else {
    return 'window-close';
  }
}
