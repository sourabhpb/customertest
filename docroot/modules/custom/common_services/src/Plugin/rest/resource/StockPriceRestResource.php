<?php

namespace Drupal\common_services\Plugin\rest\resource;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a resource to get view modes by entity and bundle.
 *
 * @RestResource(
 *   id = "stock_price_post_request",
 *   label = @Translation("Stock Price Post Request"),
 *   uri_paths = {
 *     "create" = "/stockprice"
 *   }
 * )
 */
class StockPriceRestResource extends ResourceBase {
  /**
   * A current user instance.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * Constructs a Drupal\rest\Plugin\ResourceBase object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param array $serializer_formats
   *   The available serialization formats.
   * @param \Psr\Log\LoggerInterface $logger
   *   A logger instance.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   A current user instance.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    array $serializer_formats,
    LoggerInterface $logger,
    AccountProxyInterface $current_user,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $serializer_formats, $logger);

    $this->currentUser = $current_user;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->getParameter('serializer.formats'),
      $container->get('logger.factory')->get('rest'),
      $container->get('current_user'),
    );
  }

  /**
   * Responds to POST requests.
   *
   * Returns a list of bundles for specified entity.
   *
   * @param array $data
   *   The incoming data from the POST request.
   *
   * @throws \Symfony\Component\HttpKernel\Exception\HttpException
   *   Throws exception expected.
   */
  public function post(array $data) {
    $stocksJsonData = $data['stocks'];
    $config = \Drupal::config('common_services.settings');
    $apiMapping = $config->get('api_mapping');

    // Custom common service.
    $commonServicesService = \Drupal::service('common_services.common_services_service');

    foreach ($stocksJsonData as $stockJsonData) {
      $response = $commonServicesService->entityCreateUpdate($stockJsonData);
      if (!$response) {
        $message = $this->t("API mapping is not matching for field : @field", ['@field' => $apiMapping[0]['fields']]);
        return new ResourceResponse($message, 400);
      }
    }
    $message = $this->t("Succefully updated or created stocks details");
    return new ResourceResponse($message, 200);
  }

}
