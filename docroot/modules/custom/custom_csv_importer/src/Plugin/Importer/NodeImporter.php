<?php

namespace Drupal\custom_csv_importer\Plugin\Importer;

use Drupal\custom_csv_importer\Plugin\ImporterBase;

/**
 * Class Node Importer.
 *
 * @Importer(
 *   id = "node_importer",
 *   entity_type = "node",
 *   label = @Translation("Node importer")
 * )
 */
class NodeImporter extends ImporterBase {}
