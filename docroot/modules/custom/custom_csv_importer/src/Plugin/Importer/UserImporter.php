<?php

namespace Drupal\custom_csv_importer\Plugin\Importer;

use Drupal\custom_csv_importer\Plugin\ImporterBase;

/**
 * Class User Importer.
 *
 * @Importer(
 *   id = "user_importer",
 *   entity_type = "user",
 *   label = @Translation("User importer")
 * )
 */
class UserImporter extends ImporterBase {}
