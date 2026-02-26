<?php

namespace Drupal\client_utilities\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Client Utilities Service.
 */
class ClientUtilitiesService {
  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The Config Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected RequestStack $requestStack;

  /**
   * Content Type variable keys.
   *
   * @var string
   */
  protected string $contentType;

  /**
   * Client URL variable keys.
   *
   * @var string
   */
  protected string $clientUrl;

  /**
   * E-review Number variable keys.
   *
   * @var string
   */
  protected string $eReviewNumber;

  /**
   * Client Utilities Service Constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   Entity type manager service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack service.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ConfigFactoryInterface $config_factory, RequestStack $request_stack) {
    $this->entityTypeManager = $entity_type_manager;
    $this->configFactory = $config_factory;
    $this->requestStack = $request_stack;

    $config = $this->configFactory->get('client_utilities.settings');
    $this->contentType = $config->get('content_type') ?? '';
    $this->clientUrl = $config->get('field_client_url') ?? '';
    $this->eReviewNumber = $config->get('field_ereview_number') ?? '';
  }

  /**
   * Retrieve e-review number based on client URL.
   *
   * @return string|false
   *   Returns e-review number or FALSE if not found.
   */
  public function geteReviewNumber() {
    $request = $this->requestStack->getCurrentRequest();
    if (!$request) {
      return FALSE;
    }

    $base_url = $request->getHost();
    if ($this->clientUrl && $this->eReviewNumber && $this->contentType) {
      $query = $this->entityTypeManager->getStorage('node')->getQuery()
        ->condition('type', $this->contentType)
        ->condition($this->clientUrl, $base_url)
        ->accessCheck(FALSE)
        ->sort('changed', 'DESC')
        ->range(0, 1);
      $nids = $query->execute();

      if (!empty($nids)) {
        $node = $this->entityTypeManager->getStorage('node')->load(reset($nids));
        if ($node && $node->hasField($this->eReviewNumber)) {
          return $node->get($this->eReviewNumber)->value;
        }
      }
    }
    return FALSE;
  }

}
