<?php

namespace Drupal\spark_integration\EventSubscriber;

use Drupal\Core\Config\ConfigFactory;
use Drupal\Core\Session\AccountInterface;
use Drupal\spark_integration\Service\CoherentSparkService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Defines sparktoken Subscriber.
 */
class SparkTokenSubscriber implements EventSubscriberInterface {

  /**
   * The user account service.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected AccountInterface $currentUser;

  /**
   * The Config service.
   *
   * @var \Drupal\Core\Config\ConfigFactory
   */
  protected ConfigFactory $config;

  /**
   * The user account service.
   *
   * @var Drupal\spark_integration\Service\CoherentSparkService
   */
  protected CoherentSparkService $sparkServices;

  /**
   * Constructs an AutologoutSubscriber object.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The user account service.
   * @param \Drupal\Core\Config\ConfigFactory $config
   *   The Config service.
   * @param \Drupal\spark_integration\Service\CoherentSparkService $spark_services
   *   The config factory service.
   */
  public function __construct(AccountInterface $account, ConfigFactory $config, CoherentSparkService $spark_services) {
    $this->currentUser = $account;
    $this->config = $config;
    $this->sparkServices = $spark_services;
  }

  /**
   * Check for autologout JS.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The request event.
   */
  public function onRequest(RequestEvent $event) {
    $uid = $this->currentUser->id();

    $sparkTokenEnable = $this->config->get('spark_integration.token_settings')->get('spark_token_enable');
    if ($sparkTokenEnable) {
      $inputKeysValues = $this->config->get('spark_integration.token_settings')->get('custom_spark_api_mapping') ? $this->config->get('spark_integration.token_settings')->get('custom_spark_api_mapping') : [];
      $type = $this->config->get('spark_integration.token_settings')->get('spark_token_type') ? $this->config->get('spark_integration.token_settings')->get('spark_token_type') : "";
      if (!empty($inputKeysValues) && !empty($type)) {
        $this->sparkServices->fetchSparkValuesGlobalUse($uid, $inputKeysValues, $type);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    $events[KernelEvents::REQUEST][] = ['onRequest'];
    return $events;
  }

}
