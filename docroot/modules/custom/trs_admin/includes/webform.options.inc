<?php

/**
 * @file
 * Options alter hook.
 */

use Drupal\trs_admin\TrsAdminConnection;

/**
 * Implements hook_webform_options_alter().
 */
function trs_admin_webform_options_alter(array &$options, array &$element, $options_id = NULL) {
  // Get client settings from cache.
  $settings = _get_client_settings();
  $client_id = $settings['client_id'] ?? '';

  /* select appropriate id */
  switch ($options_id) {
    case 'site_names':
      // Load cached options.
      if ($cache = \Drupal::cache()->get('site_names')) {
        $options = $cache->data;
        return;
      }

      $query = 'admin/sites';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results as $response) {
          if (is_iterable($response)) {
            foreach ($response as $items) {
              $key = $items->siteId;
              $value = $items->siteDesc . ' (' . $items->customerId . ')';
              $options[$key] = $value;
            }
          }
        }
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('site_names', $options);
      break;

    case 'selected_plans':
      // Load cached options.
      $cache = \Drupal::cache()->get('selected_plans');
      if ($cache && !empty($cache->data)) {
        $options = $cache->data;
        return;
      }

      // Do nothing if there's no client_id.
      if ($client_id == '') {
        break;
      }

      // API call to get list of customer plans, pre-load all plans.
      $query = 'admin/customers/' . $client_id . '/plans';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results->response as $items) {
          if (isset($items->planNumber)) {
            $key = $items->planNumber;
            $options[$key] = $items->productCode . ' - ' . $items->planName . ' (' . $items->planNumber . ')';
          }
        }
      }
      else {
        $options['0'] = 'No plans found for this client!';
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('selected_plans', $options);
      break;

    case 'sources':
      // Load cached options.
      $cache = \Drupal::cache()->get('sources');
      if ($cache) {
        if (!empty($cache->data)) {
          $options = $cache->data;
          return;
        }
      }

      // Do nothing if there's no client_id.
      if ($client_id == '') {
        break;
      }

      $query = 'admin/customers/' . $client_id . '/sources';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results as $response) {
          if (is_iterable($response)) {
            foreach ($response as $items) {
              if (isset($items->productCode)) {
                // Sources.
                $key = $items->productCode . "-" . $items->sourceCode . "-" . $items->sourceType . "-" . $items->planNumber . ' - ' . $items->sourceName;
                $options[$key] = $items->productCode . "-" . $items->sourceCode . "-" . $items->sourceType . "-" . $items->planNumber . ' - ' . $items->sourceName;
              }
            }
          }
        }
      }
      else {
        $options['0'] = 'No sources found for this client!';
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('sources', $options);
      break;

    case 'id_type':
      // Load cached options.
      if ($cache = \Drupal::cache()->get('id_type')) {
        $options = $cache->data;
        return;
      }

      $query = 'admin/decodes/?sectionCode=Admin&subSectionCode=site&typeCode=id_type';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results as $response) {
          if (isset($response->subSectionCodes->site->typeCodes->id_type) && is_iterable($response->subSectionCodes->site->typeCodes->id_type)) {
            foreach ($response->subSectionCodes->site->typeCodes->id_type as $items) {
              // Id types.
              $key = $items->code;
              $options[$key] = $items->desc;
            }
          }
        }
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('id_type', $options);
      break;

    case 'refresh_cycles':
      // Load cached options.
      if ($cache = \Drupal::cache()->get('refresh_cycles')) {
        $options = $cache->data;
        return;
      }

      $query = 'admin/decodes/?sectionCode=Admin&subSectionCode=site&typeCode=refresh_cycle';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results as $response) {
          if (isset($response->subSectionCodes->site->typeCodes->refresh_cycle) && is_iterable($response->subSectionCodes->site->typeCodes->refresh_cycle)) {
            foreach ($response->subSectionCodes->site->typeCodes->refresh_cycle as $items) {
              // Id types.
              $key = $items->code;
              $options[$key] = $items->desc;
            }
          }
        }
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('refresh_cycles', $options);
      break;

    case 'refresh_status':
      // Load cached options.
      if ($cache = \Drupal::cache()->get('refresh_status')) {
        $options = $cache->data;
        return;
      }

      $query = 'admin/decodes/?sectionCode=Admin&subSectionCode=site&typeCode=refresh_stat';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results as $response) {
          if (isset($response->subSectionCodes->site->typeCodes->refresh_stat) && is_iterable($response->subSectionCodes->site->typeCodes->refresh_stat)) {
            foreach ($response->subSectionCodes->site->typeCodes->refresh_stat as $items) {
              // Id types.
              $key = $items->code;
              $options[$key] = $items->desc;
            }
          }
        }
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('refresh_status', $options);
      break;

    case 'site_environment':
      // Load cached options.
      if ($cache = \Drupal::cache()->get('site_environment')) {
        $options = $cache->data;
        return;
      }

      $query = 'admin/decodes/?sectionCode=Admin&subSectionCode=site&typeCode=site_env';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results as $response) {
          if (isset($response->subSectionCodes->site->typeCodes->site_env) && is_iterable($response->subSectionCodes->site->typeCodes->site_env)) {
            foreach ($response->subSectionCodes->site->typeCodes->site_env as $items) {
              // Id types.
              $key = $items->code;
              $options[$key] = $items->desc;
            }
          }
        }
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('site_environment', $options);
      break;

    case 'site_status':
      // Load cached options.
      if ($cache = \Drupal::cache()->get('site_status')) {
        $options = $cache->data;
        return;
      }

      $query = 'admin/decodes/?sectionCode=Admin&subSectionCode=site&typeCode=stat_c';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results as $response) {
          if (is_iterable($response)) {
            foreach ($response->subSectionCodes->site->typeCodes->stat_c as $items) {
              // Id types.
              $key = $items->code;
              $options[$key] = $items->desc;
            }
          }
        }
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('site_status', $options);
      break;

    case 'tier_level':
      // Load cached options.
      if ($cache = \Drupal::cache()->get('tier_level')) {
        $options = $cache->data;
        return;
      }

      $query = 'admin/decodes/?sectionCode=Admin&subSectionCode=site&typeCode=tier_lvl';
      $results = _api_get_results($query);

      // Iterate over $results and populate $options.
      $options = [];
      if (!empty($results)) {
        foreach ($results as $response) {
          if (is_iterable($response)) {
            foreach ($response->subSectionCodes->site->typeCodes->tier_lvl as $items) {
              // Id types.
              $key = $items->code;
              $options[$key] = $items->desc;
            }
          }
        }
      }

      // Cache options so that we don't have to make continual requests
      // to the external webservice.
      \Drupal::cache()->set('tier_level', $options);
      break;
  }
}

/**
 * API Get results.
 */
function _api_get_results($query) {
  $api_connection = new TrsAdminConnection();
  $results = $api_connection->queryEndpoint($query);
  return $results;
}
