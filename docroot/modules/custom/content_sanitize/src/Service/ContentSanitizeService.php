<?php

namespace Drupal\content_sanitize\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Service for sanitizing (removing) content entities.
 */
class ContentSanitizeService {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The configuration factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The logger.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected LoggerInterface $logger;

  /**
   * Constructs a new ContentSanitizeService object.
   */
  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    ConfigFactoryInterface $configFactory,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->entityTypeManager = $entityTypeManager;
    $this->configFactory = $configFactory;
    // Get a logger channel for 'content_sanitize'.
    $this->logger = $loggerFactory->get('content_sanitize');
  }

  /**
   * Deletes entities for the configured entity types and bundles.
   */
  public function sanitize(): void {
    $config = $this->configFactory->get('content_sanitize.settings');
    $sanitizeEntityTypes = $config->get('sanitize_entities') ?? [];

    foreach ($sanitizeEntityTypes as $entity_type => $bundles) {
      if (empty($bundles)) {
        continue;
      }

      // Determine the bundle field (use 'roles' for user,
      // otherwise the entity definition's bundle key).
      $type_definition = $this->entityTypeManager->getDefinition($entity_type);
      $bundle_field = ($entity_type === 'user') ? 'roles' : $type_definition->getKey('bundle');

      // Build the query.
      $query = $this->entityTypeManager->getStorage($entity_type)->getQuery()->accessCheck(FALSE);
      $query->condition($bundle_field, $bundles, 'IN');
      $entity_ids = $query->execute();

      if (!empty($entity_ids)) {
        $entities = $this->entityTypeManager->getStorage($entity_type)->loadMultiple($entity_ids);
        if (!empty($entities)) {
          // Delete all found entities.
          $this->entityTypeManager->getStorage($entity_type)->delete($entities);
          $this->logger->info("Sanitized {$entity_type} entities.");
        }
      }
    }

  }

}
