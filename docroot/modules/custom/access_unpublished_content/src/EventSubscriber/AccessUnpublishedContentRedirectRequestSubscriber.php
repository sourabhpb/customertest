<?php

namespace Drupal\access_unpublished_content\EventSubscriber;

use Drupal\access_unpublished_content\AccessUnpublishedContentService;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Path\CurrentPathStack;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\Url;
use Drupal\path_alias\AliasManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

/**
 * Redirect subscriber for controller requests.
 */
class AccessUnpublishedContentRedirectRequestSubscriber implements EventSubscriberInterface {

  /**
   * The AccessUnpublishedContentService as a service.
   *
   * @var \Drupal\access_unpublished_content\AccessUnpublishedContentService
   */
  protected $accessUnpublishedContentService;

  /**
   * The route match service.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected $routeMatch;

  /**
   * The request stack service.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * The path stack.
   *
   * @var \Drupal\Core\Path\CurrentPathStack
   */
  protected $pathStack;

  /**
   * The alias manager.
   *
   * @var \Drupal\path_alias\AliasManagerInterface
   */
  protected $aliasManager;

  /**
   * The router service.
   *
   * @var \Symfony\Component\Routing\RouterInterface
   */
  protected $router;

  /**
   * Class constructor event subscriber.
   *
   * @param \Drupal\access_unpublished_content\AccessUnpublishedContentService $access_unpublished_content_sync
   *   AccessUnpublishedContentService service.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The route match.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   * @param \Drupal\path_alias\AliasManagerInterface $alias_manager
   *   The path alias manager.
   * @param \Drupal\Core\Path\CurrentPathStack $path_stack
   *   The path stack.
   * @param \Symfony\Component\Routing\RouterInterface $router
   *   The router.
   */
  public function __construct(
    AccessUnpublishedContentService $access_unpublished_content_sync,
    RouteMatchInterface $route_match,
    RequestStack $request_stack,
    AliasManagerInterface $alias_manager,
    CurrentPathStack $path_stack,
    RouterInterface $router,
  ) {
    $this->accessUnpublishedContentService = $access_unpublished_content_sync;
    $this->routeMatch = $route_match;
    $this->requestStack = $request_stack;
    $this->aliasManager = $alias_manager;
    $this->pathStack = $path_stack;
    $this->router = $router;
  }

  /**
   * Handles the redirect if any found.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The event to process.
   *
   * @throws \Random\RandomException
   */
  public function onRequest(RequestEvent $event): void {

    if ($this->routeMatch->getRouteName() !== 'entity.node.canonical' && $this->routeMatch->getRouteName() !== 'entity.group.canonical' && $this->routeMatch->getRouteName() !== 'entity.group_relationship.canonical') {
      return;
    }
    $group_entity = $this->routeMatch->getParameter('group');
    $entity = $this->routeMatch->getParameter('node');

    $id = $entity ? $entity->id() : ($group_entity ? $group_entity->id() : '');

    if (!is_numeric($id)) {
      return;
    }

    $workflowState = $event->getRequest()->get('workflowstate');
    $latestRevisionAccess = $event->getRequest()->get('latestrevision');
    $workflowstaterevoke = $event->getRequest()->get('workflowstaterevoke');

    if (!empty($workflowstaterevoke) || empty($latestRevisionAccess) || !empty($workflowState)) {
      $aucService = $this->accessUnpublishedContentService;
      $configValues = $aucService->getSettings();
      $cookieName = $configValues['cookieName'];
      $isResponseSet = FALSE;

      $hashKey = $aucService->getOtherModuleSettings('hash_key');
      $hashKeyValue = $event->getRequest()->get($hashKey);
      $hashKeyValueParam = "";
      if (!empty($hashKeyValue)) {
        $hashKeyValueParam = '&' . $hashKey . '=' . $hashKeyValue;
      }

      $cookies = $this->requestStack->getCurrentRequest()->cookies->get($cookieName);

      // Get the current path alias, stripping any query parameters.
      $pathAlias = $this->requestStack->getCurrentRequest()->getRequestUri();
      $pathAlias = strpos($pathAlias, "?") !== FALSE ? substr($pathAlias, 0, strpos($pathAlias, "?")) : $pathAlias;

      if (!empty($workflowstaterevoke)) {
        $nonce = bin2hex(random_bytes(16));
        $alias = '/access-unpublished-content/workflowstate-revoke?returnUrl=' . rawurlencode($pathAlias) . '&r=' . $nonce;
        $isResponseSet = TRUE;
      }
      elseif (!empty($workflowState)) {
        $nonce = bin2hex(random_bytes(16));
        $alias = '/access-unpublished-content/confirmation-form?returnUrl=' . rawurlencode($pathAlias) . '&r=' . $nonce;
        $isResponseSet = TRUE;
      }
      elseif (!empty($cookies)) {
        $nonce = bin2hex(random_bytes(16));
        $alias = $pathAlias . '?latestrevision=true&r=' . $nonce . $hashKeyValueParam;
        $isResponseSet = TRUE;
      }

      if ($isResponseSet) {
        $frontUrl = Url::fromRoute('<front>')->setAbsolute()->toString();
        $baseUrl = substr($frontUrl, 0, strrpos($frontUrl, "/"));
        $redirectUrl = $baseUrl . $alias;

        $response_headers = [
          'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ];
        $response = new TrustedRedirectResponse($redirectUrl, 302, $response_headers);
        $build = [
          '#cache' => [
            'max-age' => 0,
          ],
        ];

        $cache_metadata = CacheableMetadata::createFromRenderArray($build);
        $response->addCacheableDependency($cache_metadata);
        $event->setResponse($response);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // This needs to run before RouterListener::onKernelRequest(), which has
    // a priority of 32. Otherwise, that aborts the request if no matching
    // route is found.
    $events[KernelEvents::REQUEST][] = ['onRequest'];
    return $events;
  }

}
