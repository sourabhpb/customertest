<?php

namespace Drupal\custom_csv_importer\Plugin\Importer;

use Drupal\custom_csv_importer\Plugin\ImporterBase;

/**
 * Class Taxonomy Importer.
 *
 * @Importer(
 *   id = "taxonomy_term_importer",
 *   entity_type = "taxonomy_term",
 *   label = @Translation("Taxonomy importer")
 * )
 */
class TaxonomyImporter extends ImporterBase {}
