<?php

namespace Drupal\access_unpublished_content\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Listens to the dynamic route events.
 */
class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  public function alterRoutes(RouteCollection $collection) {
    if ($route = $collection->get('entity.node.canonical')) {
      $route->setDefaults([
        '_controller' => '\Drupal\access_unpublished_content\Controller\NodeLatestRevisionViewController::view',
        '_title_callback' => '\Drupal\access_unpublished_content\Controller\NodeLatestRevisionViewController::title',
      ]);
    }
  }

}
