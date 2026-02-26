<?php

namespace Drupal\access_unpublished_content\Controller;

use Drupal\access_unpublished_content\AccessUnpublishedContentService;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\Controller\EntityViewController;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Session\AccountInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Defines a controller to render a single node.
 */
class NodeLatestRevisionViewController extends EntityViewController implements ContainerInjectionInterface {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * The entity repository service.
   *
   * @var \Drupal\Core\Entity\EntityRepositoryInterface
   */
  protected $entityRepository;

  /**
   * The AccessUnpublishedContentService as a service.
   *
   * @var \Drupal\access_unpublished_content\AccessUnpublishedContentService
   */
  protected $accessUnpublishedContentService;

  /**
   * The language manager service.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * The request stack service.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Creates a NodeViewController object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Render\RendererInterface $renderer
   *   The renderer service.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Entity\EntityRepositoryInterface $entity_repository
   *   The entity repository.
   * @param \Drupal\access_unpublished_content\AccessUnpublishedContentService $access_unpublished_content_sync
   *   AccessUnpublishedContentService service.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, RendererInterface $renderer, AccountInterface $current_user, EntityRepositoryInterface $entity_repository, AccessUnpublishedContentService $access_unpublished_content_sync, RequestStack $request_stack, LanguageManagerInterface $language_manager) {
    parent::__construct($entity_type_manager, $renderer);
    $this->currentUser = $current_user;
    $this->entityRepository = $entity_repository;
    $this->accessUnpublishedContentService = $access_unpublished_content_sync;
    $this->requestStack = $request_stack;
    $this->languageManager = $language_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('renderer'),
      $container->get('current_user'),
      $container->get('entity.repository'),
      $container->get('access_unpublished_content.sync'),
      $container->get('request_stack'),
      $container->get('language_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function view(EntityInterface $node, $view_mode = 'full', $langcode = NULL) {
    if (!empty($node)) {
      $aucService = $this->accessUnpublishedContentService;
      $configValues = $aucService->getSettings();
      $cookieName = $configValues['cookieName'];

      $request = $this->requestStack->getCurrentRequest();
      $entity = $node;
      $latestRevisionAccess = $request->get('latestrevision');
      $cookies = $request->cookies->get($cookieName);
      if (!empty($cookies) && !empty($latestRevisionAccess)) {
        $entityType = $entity->getEntityTypeId();
        $entityId = $entity->id();
        // Get latest revision ID.
        $latestRevisionVid = $this->entityTypeManager
          ->getStorage($entityType)
          ->getLatestRevisionId($entityId);

        // Current revision Id.
        $currentRevisionVid = $entity->getRevisionId();

        if ($latestRevisionVid != $currentRevisionVid) {
          // Load latest revision.
          $node = $this->entityTypeManager
            ->getStorage($entityType)
            ->loadRevision($latestRevisionVid);
          $langcode = $this->languageManager->getCurrentLanguage()->getId();
          // Check if the translation exists for the given language.
          if ($node->hasTranslation($langcode)) {
            // Return the translated revision.
            $storage = $this->entityTypeManager->getStorage($entityType);
            $revisionTranslationId = $storage->getLatestTranslationAffectedRevisionId($entityId, $langcode);
            $revisionTranslation = $storage->loadRevision($revisionTranslationId);
            $node = $revisionTranslation->getTranslation($langcode);
          }
        }
      }
      return parent::view($node, $view_mode);
    }
  }

  /**
   * The _title_callback for the page that renders a single node.
   *
   * @param \Drupal\Core\Entity\EntityInterface $node
   *   The current node.
   *
   * @return string
   *   The page title.
   */
  public function title(EntityInterface $node) {
    return $this->entityRepository->getTranslationFromContext($node)->label();
  }

}
