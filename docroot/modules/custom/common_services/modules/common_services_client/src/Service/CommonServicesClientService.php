<?php

namespace Drupal\common_services_client\Service;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Common Services Service.
 */
class CommonServicesClientService {
  /**
   * The Config Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * Api Endpoint variable keys.
   *
   * @var string|array|mixed|null
   */
  protected mixed $endpoint;

  /**
   * OAuth Client ID variable keys.
   *
   * @var string|array|mixed|null
   */
  protected mixed $oauthclientid;

  /**
   * OAuth Client Secret variable keys.
   *
   * @var bool|false
   */
  protected mixed $oauthclientsecret;

  /**
   * OAuth Endpoint variable keys.
   *
   * @var bool|false
   */
  protected mixed $oauthendpoint;

  /**
   * OAuth Scope variable keys.
   *
   * @var bool|false
   */
  protected mixed $oauthscope;

  /**
   * OAuth Grant type variable keys.
   *
   * @var bool|false
   */
  protected mixed $oauthgranttype;

  /**
   * A logger instance.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected LoggerChannelInterface $loggerChannel;

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected ClientInterface $httpClient;

  /**
   * Service Constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The factory for configuration objects.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerChannelFactory
   *   The logger factory.
   * @param \GuzzleHttp\ClientInterface $http_client
   *   The HTTP client.
   */
  public function __construct(ConfigFactoryInterface $configFactory, LoggerChannelFactoryInterface $loggerChannelFactory, ClientInterface $http_client) {
    $this->configFactory = $configFactory;
    $this->loggerChannel = $loggerChannelFactory->get('common_services_client_service');
    $this->httpClient = $http_client;

    $config = $this->configFactory->get('common_services_client.settings');
    $this->endpoint = $config->get('endpoint') ? $config->get('endpoint') : "";
    $this->oauthendpoint = $config->get('oauthendpoint') ? $config->get('oauthendpoint') : "";
    $this->oauthclientsecret = $config->get('oauthclientsecret') ? $config->get('oauthclientsecret') : "";
    $this->oauthclientid = !empty($config->get('oauthclientid')) ? $config->get('oauthclientid') : "";
    $this->oauthscope = !empty($config->get('oauthscope')) ? $config->get('oauthscope') : "";
    $this->oauthgranttype = !empty($config->get('oauthgranttype')) ? $config->get('oauthgranttype') : "";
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
  public function loggingCommonService(string $type, string $message, string $data): void {
    if ($this->commonServiceDebug) {
      $this->loggerChannel->{$type}("'%message' - Details:" . serialize($data), [
        '%message' => $message,
      ]);
    }
  }

  /**
   * Makes a POST request to the token endpoint.
   */
  public function requestToken() {
    $url = $this->oauthendpoint;

    $options = [
      'form_params' => [
        'grant_type' => $this->oauthgranttype,
        'client_id' => $this->oauthclientid,
        'client_secret' => $this->oauthclientsecret,
        'scope' => $this->oauthscope,
      ],
      'headers' => [
        'Content-Type' => 'application/x-www-form-urlencoded',
      ],
    ];

    try {
      $response = $this->httpClient->post($url, $options);
      return json_decode($response->getBody()->getContents(), TRUE);
    }
    catch (RequestException $e) {
      $this->loggingCommonService('debug', $e->getMessage(), '');
      return NULL;
    }
  }

  /**
   * Makes a GET request to fetch stock data.
   */
  public function fetchStockData() {
    $url = $this->endpoint;
    $params = [
      'headers' => [
        'Authorization' => 'Bearer ' . $this->requestToken()['access_token'],
        'Accept' => 'application/json',
      ],
    ];

    try {
      $response = $this->httpClient->request('GET', $url, $params);
      if ($response->getStatusCode() === 200) {
        return Json::decode($response->getBody()->getContents());
      }
      else {
        $message = 'Failed to fetch stock data';
        $type = 'debug';
        $this->loggingCommonService($type, $message, $response->getStatusCode());
      }
    }
    catch (\Exception $e) {
      $this->loggingCommonService('debug', $e->getMessage(), '');
    }
    catch (GuzzleException $e) {
    }
    return NULL;
  }

}
