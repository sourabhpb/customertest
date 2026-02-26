<?php

namespace Drupal\custom_csv_importer\Plugin\Importer;

use Drupal\custom_csv_importer\Plugin\ImporterBase;

/**
 * Class Comment Importer.
 *
 * @Importer(
 *   id = "comment_importer",
 *   entity_type = "comment",
 *   label = @Translation("Comment importer")
 * )
 */
class CommentImporter extends ImporterBase {}
