<?php

namespace Drupal\custom_csv_importer\Plugin\Importer;

use Drupal\custom_csv_importer\Plugin\ImporterBase;

/**
 * Class Menu Link Importer.
 *
 * @Importer(
 *   id = "menu_link_content_importer",
 *   entity_type = "menu_link_content",
 *   label = @Translation("Menu link importer")
 * )
 */
class MenuLinkImporter extends ImporterBase {}
