<?php

namespace Drupal\common_services_client\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\Entity\Node;

/**
 * @file
 * Contains the StockTokenService class.
 */

/**
 * Service class for handling stock tokens.
 */
class StockTokenService {

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The config factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a new StockTokenService object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory service.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ConfigFactoryInterface $config_factory) {
    $this->entityTypeManager = $entity_type_manager;
    $this->configFactory = $config_factory;
  }

  /**
   * Fetches a stock node by its title.
   *
   * @param string $title
   *   The title of the stock node.
   *
   * @return \Drupal\node\Entity\Node|null
   *   The stock node or NULL if not found.
   */
  public function getStockNodeByTitle(string $title): ?Node {
    // Get the configured content type from settings.
    $config = $this->configFactory->get('common_services.settings');
    $content_type = $config->get('content_type');

    // Load nodes of the defined content type with the given title.
    $nodes = $this->entityTypeManager->getStorage('node')->loadByProperties([
      'title' => $title,
      'type' => $content_type,
    ]);

    // Return the first node if found, otherwise NULL.
    return $nodes ? reset($nodes) : NULL;
  }

}
