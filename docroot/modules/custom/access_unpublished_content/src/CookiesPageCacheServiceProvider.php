<?php

namespace Drupal\access_unpublished_content;

use Drupal\access_unpublished_content\CookiesCacheMiddleware\CookiesPageCache;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceModifierInterface;

/**
 * Overrides the Core PageCache service.
 */
class CookiesPageCacheServiceProvider implements ServiceModifierInterface {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container) {
    $container->getDefinition('http_middleware.page_cache')->setClass(CookiesPageCache::class)->addArgument(new Reference('http_middleware.kernel_pre_handle'));
  }

}
