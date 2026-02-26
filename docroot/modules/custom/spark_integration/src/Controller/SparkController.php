<?php

namespace Drupal\spark_integration\Controller;

use Drupal\anonymous_token\Access\AnonymousCsrfTokenGenerator;
use Drupal\Component\Utility\Xss;
use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\Core\TempStore\TempStoreException;
use Drupal\Core\Utility\Token;
use Drupal\spark_integration\Service\CoherentSparkService;
use GuzzleHttp\ClientInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Returns responses for passcodes routes.
 */
class SparkController extends ControllerBase {

  /**
   * A request stack symfony instance.
   *
   * @var \Symfony\Component\HttpFoundation\Request
   */
  protected $request;

  /**
   * The Guzzle HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * A logger instance.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerChannel;

  /**
   * The Config Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Coherent Spark Service.
   *
   * @var \Drupal\spark_integration\Service\CoherentSparkService
   */
  protected $coherentSparkService;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The tempstore factory.
   *
   * @var \Drupal\Core\TempStore\PrivateTempStoreFactory
   */
  protected PrivateTempStoreFactory $tempStoreFactory;

  /**
   * Webform ID.
   *
   * @var string|array|mixed|null
   */
  protected string $webformId;

  /**
   * Webform Handler ID.
   *
   * @var string|array|mixed|null
   */
  protected string $webformHandlerId;

  /**
   * The anonymous token service.
   *
   * @var Drupal\anonymous_token\Access\AnonymousCsrfTokenGenerator
   */
  protected AnonymousCsrfTokenGenerator $anonymousTokenService;

  /**
   * The current user service.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * Token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $token;

  /**
   * SparkController Constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The factory for configuration objects.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The incoming request.
   * @param \GuzzleHttp\ClientInterface $http_client
   *   The Guzzle HTTP client.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerChannel
   *   The logger.
   * @param \Drupal\spark_integration\Service\CoherentSparkService $service
   *   The Coherent Spark Service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The Entity Type Manager.
   * @param \Drupal\Core\TempStore\PrivateTempStoreFactory $private_temp_store_factory
   *   The tempstore factory service.
   * @param \Drupal\anonymous_token\Access\AnonymousCsrfTokenGenerator $anonymous_token
   *   The anonymous token service.
   * @param \Drupal\Core\Session\AccountProxyInterface $current_user
   *   The current user service.
   * @param \Drupal\Core\Utility\Token $token
   *   The token replacement service.
   */
  public function __construct(
    ConfigFactoryInterface $configFactory,
    Request $request,
    ClientInterface $http_client,
    MessengerInterface $messenger,
    LoggerChannelFactoryInterface $loggerChannel,
    CoherentSparkService $service,
    EntityTypeManagerInterface $entityTypeManager,
    PrivateTempStoreFactory $private_temp_store_factory,
    AnonymousCsrfTokenGenerator $anonymous_token,
    AccountProxyInterface $current_user,
    Token $token,
  ) {
    $this->configFactory = $configFactory;
    $this->request = $request;
    $this->httpClient = $http_client;
    $this->messenger = $messenger;
    $this->loggerChannel = $loggerChannel->get('coherent_spark_controller');
    $this->coherentSparkService = $service;
    $this->entityTypeManager = $entityTypeManager;
    $config = $this->configFactory->get('spark_integration.settings');
    $this->tempStoreFactory = $private_temp_store_factory;
    $this->webformId = $config->get('webform_id');
    $this->webformHandlerId = $config->get('webform_handler_id');
    $this->anonymousTokenService = $anonymous_token;
    $this->currentUser = $current_user;
    $this->token = $token;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('request_stack')->getCurrentRequest(),
      $container->get('http_client'),
      $container->get('messenger'),
      $container->get('logger.factory'),
      $container->get('spark_integration.coherent_spark_service'),
      $container->get('entity_type.manager'),
      $container->get('tempstore.private'),
      $container->get('anonymous_token.csrf_token'),
      $container->get('current_user'),
      $container->get('token'),
    );
  }

  /**
   * Request for spark calculations.
   */
  public function request() {
    $isAuthorizedRequest = TRUE;
    $token = $this->anonymousTokenService->get('spark/request');
    $session = $this->request->getSession();
    $name = "validation";
    if (!$this->currentUser->isAuthenticated()) {
      if (!empty($this->request->cookies->get($name))) {
        if ($this->request->cookies->get($name) != $session->get($name)) {
          $isAuthorizedRequest = FALSE;
        }
      }
      else {
        $isAuthorizedRequest = FALSE;
      }
    }

    if ($isAuthorizedRequest) {
      $json = json_decode($this->request->getContent(), TRUE);

      $webform = $this->entityTypeManager->getStorage('webform')->load($this->webformId);
      $webformConfig = $webform->getHandler($this->webformHandlerId)->getConfiguration();
      $sparkPredefineKeyValArr = is_array($webformConfig) ? $webformConfig['settings']['spark_predefined_key_value'] : [];

      $sparkData = [];
      $referenceKeyValArr = [];

      foreach ($json as $key => $value) {
        if (!empty($value)) {
          $sparkData[$key] = Xss::filter(str_replace('$', '', str_replace(',', '', $value)));
        }
      }

      $tokenSettings = $this->configFactory->get('spark_integration.token_settings');
      $type = $tokenSettings->get('spark_token_type') ? $tokenSettings->get('spark_token_type') : "";
      if ($type == 'reference' && $webformConfig['settings']['attach_spark_reference_fields_to_webform']) {
        $referenceKeyValArr[$tokenSettings->get('reference_spark_input_key')] = $this->coherentSparkService->contructSparkReferenceData($this->currentUser->id());
        $sparkData = array_merge($sparkData, $referenceKeyValArr);
      }

      foreach ($sparkPredefineKeyValArr as $key => $val) {
        if ($val == "null") {
          $sparkPredefineKeyVal[$key] = NULL;
        }
        else {
          $parsedTokenValue = !empty($val) ? $this->token->replace($val) : "";
          if (!empty($parsedTokenValue) && !is_array($val)) {
            $sparkPredefineKeyVal[$key] = Xss::filter(str_replace('$', '', str_replace(',', '', $parsedTokenValue)));
          }
          else {
            $sparkPredefineKeyVal[$key] = $val;
          }
        }
      }

      // Get entries which are predefined and not already in the webform data.
      $predefArray = array_diff_key($sparkPredefineKeyVal, $sparkData);
      $sparkRequestData = array_merge($sparkData, $predefArray);

      // Use Coherent Spark Service to perform calculations.
      $response = $this->coherentSparkService->requestCalculations($this->coherentSparkService->constructRequestData($sparkRequestData));

      // Call function to check if there is column for suppression.
      $config = $this->configFactory->get('spark_integration.settings');
      if (!empty($config->get('spark_keys_with_suppression'))) {
        $sparkSuppressColumnsKey = explode(',', $config->get('spark_keys_with_suppression'));
        foreach ($response as $key => $item) {
          if (in_array($key, $sparkSuppressColumnsKey)) {
            // Call function to check if there is column for suppression.
            $response = $this->coherentSparkService->prepareSupressedResponse($response, $key);
          }
        }
      }

      $respArray = [];
      $url_string = http_build_query($sparkRequestData);
      $respArray['requestedDataSpark'] = $url_string;
      $respArray['sparkResponseData'] = http_build_query($response);

      if (is_array($response)) {
        foreach ($response as $key => $item) {
          $respArray[$key] = $item;
          $respArray[$key . '_Markup'] = $this->coherentSparkService->convertToHtmlMarkup($item);
        }
      }

      try {

        if (empty($response['error']) && count($respArray) > 0) {
          $this->tempStoreFactory->get('spark_results')?->set('resultSet', $respArray);
          $respArray['csrfToken'] = $token;
          $response = new CacheableJsonResponse($respArray, 200);
        }
        else {
          $error = [];
          $error['error'] = 'Unexpected error: please try again.';
          $error['csrfToken'] = $token;
          $response = new CacheableJsonResponse($error, 400);
        }
      }
      catch (TempStoreException $e) {
        $this->loggerChannel->error('Unexpected error: ' . $e->getMessage());
        $error = [];
        $error['error'] = 'Unexpected error: please try again.';
        $error['csrfToken'] = $token;
        $response = new CacheableJsonResponse($error, 500);
      }
    }
    else {
      $error = [];
      $error['error'] = 'Unauthorized access: You are not authorized to access. Please try again.';
      $error['csrfToken'] = $token;
      $response = new CacheableJsonResponse($error, 403);
    }
    // Add Cache settings for Max-age.
    $data['#cache'] = [
      'max-age' => -1,
    ];
    $cacheableMetadata = CacheableMetadata::createFromRenderArray($data);
    $cacheableMetadata->setCacheMaxAge(0);
    $response->addCacheableDependency($cacheableMetadata);
    return $response;
  }

}
