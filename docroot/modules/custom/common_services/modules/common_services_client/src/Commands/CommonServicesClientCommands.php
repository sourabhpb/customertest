<?php

namespace Drupal\common_services_client\Commands;

use Drupal\common_services\Service\CommonServicesService;
use Drupal\common_services_client\Service\CommonServicesClientService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drush\Commands\DrushCommands;

/**
 * Defines Drush commands for the Common Services Client module.
 */
class CommonServicesClientCommands extends DrushCommands {
  use StringTranslationTrait;

  /**
   * The common services client service.
   *
   * @var \Drupal\common_services_client\Service\CommonServicesClientService
   */
  protected CommonServicesClientService $commonServicesClientService;

  /**
   * The common services service.
   *
   * @var \Drupal\common_services\Service\CommonServicesService
   */
  protected CommonServicesService $commonServicesService;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected LoggerChannelFactoryInterface $loggerFactory;

  /**
   * Constructs a CommonServicesClientCommands object.
   *
   * @param \Drupal\common_services_client\Service\CommonServicesClientService $commonServicesClientService
   *   The common services client service.
   * @param \Drupal\common_services\Service\CommonServicesService $commonServicesService
   *   The common services service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger factory.
   * @param \Drupal\Core\StringTranslation\TranslationInterface $stringTranslation
   *   The string translation service.
   */
  public function __construct(CommonServicesClientService $commonServicesClientService, CommonServicesService $commonServicesService, ConfigFactoryInterface $configFactory, LoggerChannelFactoryInterface $loggerFactory, TranslationInterface $stringTranslation) {
    $this->commonServicesClientService = $commonServicesClientService;
    $this->commonServicesService = $commonServicesService;
    $this->configFactory = $configFactory;
    $this->loggerFactory = $loggerFactory;
    $this->setStringTranslation($stringTranslation);
  }

  /**
   * Triggers the custom cron job.
   *
   * @command common-services-client:trigger-cron
   * @aliases csc:cron
   */
  public function triggerCron(): void {
    $stocksJsonData = $this->commonServicesClientService->fetchStockData();
    $config = $this->configFactory->get('common_services.settings');
    $apiMapping = $config->get('api_mapping');
    foreach ($stocksJsonData as $stockJsonData) {
      $response = $this->commonServicesService->entityCreateUpdate($stockJsonData);
    }
    if (!$response) {
      $message = $this->t("API mapping is not matching for field : @field", ['@field' => $apiMapping[0]['fields']]);
      $this->loggerFactory->get('common_services_client')->notice($message);
    }
    else {
      $message = $this->t("Successfully updated or created stocks details");
      $this->loggerFactory->get('common_services_client')->notice($message);
    }
  }

}
