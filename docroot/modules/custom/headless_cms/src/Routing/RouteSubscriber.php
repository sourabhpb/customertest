<?php

namespace Drupal\headless_cms\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Subscriber for headless_cms routes.
 */
class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection) {
    // Altering the contentimport permissions to access the form.
    if ($route = $collection->get('contentimport.admin_settings')) {
      $route->setRequirement('_permission', 'create event content');
      $collection->add('contentimport.admin_settings', $route);
    }
  }

}
