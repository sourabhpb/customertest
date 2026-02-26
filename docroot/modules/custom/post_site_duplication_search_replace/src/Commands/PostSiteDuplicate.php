<?php

namespace Drupal\post_site_duplication_search_replace\Commands;

use Drupal\cohesion_elements\Entity\ComponentContent;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A Drush command file.
 *
 * In addition to this file, you need a drush.services.yml
 * in root of your module, and a composer.json file that provides the name
 * of the services file to use.
 */
class PostSiteDuplicate extends DrushCommands {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $connection;

  /**
   * The entity field manager.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * Post Site Duplicate constructor.
   *
   * @param \Drupal\Core\Database\Connection $connection
   *   The Database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entityTypeManager.
   */
  public function __construct(Connection $connection, EntityTypeManagerInterface $entityTypeManager) {
    parent::__construct($connection);
    $this->connection = $connection;
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * Create function.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The container.
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('database'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * Drush Command for Seach and replace of Database ID.
   *
   * @param string $sourceDB
   *   Source Database Identifier.
   * @param string $destDB
   *   Destination Database Identifier.
   *
   * @command update-database-id
   * @aliases updatedbid
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function updateSiteDb(string $sourceDB, string $destDB) {

    $this->output()->writeln("Please wait while destination database update from " . $sourceDB . " to " . $destDB);

    // Database Table to update.
    $table = 'cohesion_layout_field_data';
    $table_revision = 'cohesion_layout_field_revision';

    $query = $this->connection->select($table, 'jt');
    $query->fields('jt', [
      'id',
      'json_values',
      'revision',
      'parent_id',
      'parent_type',
      'template',
    ]);
    $result = $query->execute();

    foreach ($result as $record) {
      if (str_contains($record->json_values, $sourceDB) && (str_contains($record->template, $sourceDB))) {
        $this->output()->writeln('There is a match found for ' . $sourceDB . " in Node " . $record->parent_id);
        $json = str_replace($sourceDB, $destDB, $record->json_values);
        $templateJson = str_replace($sourceDB, $destDB, $record->template);

        $dbQuery = $this->connection->update($table)
          ->fields(['json_values' => $json, 'template' => $templateJson])
          ->condition('id', $record->id);
        $dbQuery->execute();

        $dbQueryRevision = $this->connection->update($table_revision)
          ->fields(['json_values' => $json, 'template' => $templateJson])
          ->condition('id', $record->id);
        $dbQueryRevision->execute();

        $parent_node_id = $record->parent_id;

        if ($parent_node_id) {
          try {
            switch ($record->parent_type) {
              case "node":
                $node = $this->entityTypeManager->getStorage('node')->load($parent_node_id);
                Cache::invalidateTags($node->getCacheTags());
                $node->setRevisionCreationTime(REQUEST_TIME);
                $node->setNewRevision(TRUE);
                $node->save();
                break;

              case "component_content":
                $node = ComponentContent::load($parent_node_id);
                Cache::invalidateTags($node->getCacheTags());
                $node->setRevisionCreationTime(REQUEST_TIME);
                $node->setNewRevision(TRUE);
                $node->save();
                break;
            }
          }
          catch (\Exception $e) {
            $this->output()->writeln($e->getMessage());
          }
        }
        $this->output()->writeln("Search and Replace Completed from" . $sourceDB . " to " . $destDB);
      }
      else {
        $this->output()->writeln("There is no match found for " . $sourceDB . " in Node " . $record->parent_id);
      }
    }
  }

}
