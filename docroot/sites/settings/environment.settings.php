<?php

/**
 * Environment settings.
 *
 * Change the environment indicator colors dynamically.
 */
if (isset($_ENV['AH_SITE_ENVIRONMENT'])) {
  switch ($_ENV['AH_SITE_ENVIRONMENT']) {
    case '01dev':
      $config['environment_indicator.indicator']['name'] = 'Dev';
      $config['environment_indicator.indicator']['bg_color'] = '#4C742C';
      $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
      break;
    case '01test':
      $config['environment_indicator.indicator']['name'] = 'Test';
      $config['environment_indicator.indicator']['bg_color'] = '#b38600';
      $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
      break;
    case '01live':
      $config['environment_indicator.indicator']['name'] = 'Prod';
      $config['environment_indicator.indicator']['bg_color'] = '#c50707';
      $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
      break;
  }
} else {
  $config['environment_indicator.indicator']['name'] = 'Local';
  $config['environment_indicator.indicator']['bg_color'] = '#000000';
  $config['environment_indicator.indicator']['fg_color'] = '#ffffff';
}
