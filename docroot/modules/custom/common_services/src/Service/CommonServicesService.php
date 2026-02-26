<?php

namespace Drupal\common_services\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\node\Entity\Node;

/**
 * Common Services Service.
 */
class CommonServicesService {
  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The Config Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Content Type variable keys.
   *
   * @var string|array|mixed|null
   */
  protected String $contentType;

  /**
   * Api Mapping variable keys.
   *
   * @var string|array|mixed|null
   */
  protected $apiMapping;

  /**
   * Length variable keys.
   *
   * @var string|array|mixed|null
   */
  protected $length;

  /**
   * Common Service debug for log data.
   *
   * @var bool|false
   */
  protected $commonServiceDebug;

  /**
   * A logger instance.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerChannel;

  /**
   * Coherent Spark Service Constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   Entity type manager service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The factory for configuration objects.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerChannel
   *   The logger.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ConfigFactoryInterface $configFactory, LoggerChannelFactoryInterface $loggerChannel) {
    $this->entityTypeManager = $entity_type_manager;
    $this->configFactory = $configFactory;
    $this->loggerChannel = $loggerChannel->get('common_services_service');
    $config = $this->configFactory->get('common_services.settings');
    $this->contentType = $config->get('content_type') ? $config->get('content_type') : "";
    $this->apiMapping = $config->get('api_mapping') ? $config->get('api_mapping') : "";
    $this->length = $config->get('length') ? $config->get('length') : "";
    $this->commonServiceDebug = !empty($config->get('debug')) ? $config->get('debug') : FALSE;
  }

  /**
   * Store into the node.
   *
   * @param string $jsonData
   *   Data to be used to store into drupal.
   *
   * @return bool
   *   Returns TRUE/FALSE.
   */
  public function entityCreateUpdate($jsonData) {
    $symbolapiname = $this->apiMapping[0]['api'];
    // Check if mapping is correct.
    if ($jsonData[$symbolapiname]) {
      $stockSymbol = $jsonData[$symbolapiname];
    }
    else {
      $message = "API mapping is not matching for field. Details -";
      $type = 'debug';
      $this->loggingCommonService($type, $message, $this->apiMapping[0]['fields']);
      return FALSE;
    }

    // Entity Query.
    $entityQuery = $this->entityTypeManager->getStorage('node')->getQuery()->accessCheck(FALSE);
    $entityQuery->condition('title', $stockSymbol);
    $entityQuery->sort('nid', 'DESC');

    $nodeids = $entityQuery->execute();
    if (count($nodeids) > 0) {
      foreach ($nodeids as $nodeid) {
        $entity = $this->entityTypeManager->getStorage('node')->load($nodeid);
        break;
      }
    }
    else {
      $entity = Node::create(['type' => $this->contentType]);
    }
    foreach ($this->apiMapping as $api_maping) {
      if (array_key_exists("fields", $api_maping)) {
        if ($jsonData[$api_maping['api']]) {
          $entity->set($api_maping['fields'], $jsonData[$api_maping['api']]);
        }
        else {
          $message = "API mapping is not matching for field. Details -";
          $type = 'debug';
          $this->loggingCommonService($type, $message, $api_maping['fields']);
          return FALSE;
        }
      }
    }
    // Node create/update.
    $entity->save();

    if ($this->commonServiceDebug['1'] == '1') {
      $message = 'Node updated with ID: ' . $entity->id() . ' and Title: ' . $stockSymbol;
      $type = 'notice';
      $this->loggingCommonService($type, $message, $jsonData);
    }

    return TRUE;
  }

  /**
   * Logging into the drupal system.
   *
   * @param string $type
   *   Logger type example notice/error/debug.
   * @param string $message
   *   Message to log into the system.
   * @param string $data
   *   Log the data into the system.
   */
  public function loggingCommonService($type, $message, $data) {
    if ($this->commonServiceDebug) {
      $this->loggerChannel->{$type}("'%message' - Details:" . serialize($data), [
        '%message' => $message,
      ]);
    }
  }

}
