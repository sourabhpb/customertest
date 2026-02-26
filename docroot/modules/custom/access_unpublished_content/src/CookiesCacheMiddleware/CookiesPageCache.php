<?php

namespace Drupal\access_unpublished_content\CookiesCacheMiddleware;

use Drupal\Core\CookiesCacheMiddleware\KernelPreHandle;
use Drupal\Core\Routing\RouteMatch;
use Drupal\node\NodeInterface;
use Drupal\page_cache\CookiesCacheMiddleware\PageCache;
use Symfony\Component\HttpFoundation\Request;

/**
 * Extends PageCache to include cookie value in the Cache ID.
 */
class CookiesPageCache extends PageCache {

  /**
   * Kernel PreHandle.
   *
   * @var \Drupal\Core\CookiesCacheMiddleware\KernelPreHandle
   */
  protected $kernelPreHandle;

  /**
   * {@inheritdoc}
   */
  public function __construct(HttpKernelInterface $http_kernel, CacheBackendInterface $cache, RequestPolicyInterface $request_policy, ResponsePolicyInterface $response_policy, KernelPreHandle $kernelPreHandle) {
    parent::__construct($http_kernel, $cache, $request_policy, $response_policy);

    $this->kernelPreHandle = $kernelPreHandle;
  }

  /**
   * {@inheritdoc}
   */
  protected function getCacheId(Request $request) {

    if (!isset($this->cid)) {
      $cid_parts = [
        $request->getSchemeAndHttpHost() . $request->getRequestUri(),
        $request->getRequestFormat(NULL),
      ];

      // Only cache by Cookies on Node routes.
      $node = $request->attributes->get('node');

      // Node can still be empty at this point. Try to load it manually with
      // the "current_route_match" service.
      if (empty($node)) {
        try {
          // Prepare everything so we can retrieve route parameter.
          $this->kernelPreHandle->handle($request);
          $routeMatch = RouteMatch::createFromRequest($request);
          $node = $routeMatch->getRawParameter('node') ?? NULL;
        }
        catch (\Exception $e) {
          // Catch exception, but don't do anything. Drupal will deal with that
          // later on.
          NULL;
        }
      }

      if ($node instanceof NodeInterface) {
        $aucService = \Drupal::Service('access_unpublished_content.sync');
        $configValues = $aucService->getSettings();
        $cookieName = $configValues['cookieName'];
        $cid_parts[] = $request->cookies->get($cookieName, 'access');
      }

      $this->cid = implode(':', $cid_parts);
    }

    return $this->cid;
  }

}
