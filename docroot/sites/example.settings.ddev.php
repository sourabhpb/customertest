<?php

/**
 * @file
 * DDEV subsite settings override configuration feature.
 *
 * To activate this feature, copy and rename it such that its path plus
 * filename is 'sites/<subsite>/settings.ddev.php'.
 *
 * This includes the default ddev generated settings configuration. Point
 * this to a database for the subsite.
 */

if (getenv('IS_DDEV_PROJECT') == 'true') {
  if (file_exists($app_root . '/sites/default/settings.ddev.php')) {
    include $app_root . '/sites/default/settings.ddev.php';
  }
}

$config['system.logging']['error_level'] = 'none';
