<?php

/**
 * @file
 * ACSF pre-sites-php hook.
 *
 * @see https://docs.acquia.com/site-factory/tiers/paas/workflow/hooks
 */

if (getenv('IS_DDEV_PROJECT') == 'true') {
  if (file_exists($app_root . '/sites/sites.ddev.php')) {
   include $app_root . '/sites/sites.ddev.php';
  }
}
