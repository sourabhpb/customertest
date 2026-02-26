<?php

namespace Drupal\akamai_cache_purge\Controller;

use Akamai\Open\EdgeGrid\Client;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Returns responses for passcodes routes.
 */
class AkamaiCachePurgeController extends ControllerBase {

  /**
   * A request stack symfony instance.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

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
   * AkamaiCachePurgeController Constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The factory for configuration objects.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   A request stack symfony instance.
   * @param \GuzzleHttp\ClientInterface $http_client
   *   The Guzzle HTTP client.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerChannel
   *   The logger.
   */
  public function __construct(ConfigFactoryInterface $configFactory, RequestStack $requestStack, ClientInterface $http_client, MessengerInterface $messenger, LoggerChannelFactoryInterface $loggerChannel) {
    $this->configFactory = $configFactory;
    $this->requestStack = $requestStack;
    $this->httpClient = $http_client;
    $this->messenger = $messenger;
    $this->loggerChannel = $loggerChannel->get('akamai_cache_purge');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
          $container->get('config.factory'),
          $container->get('request_stack'),
          $container->get('http_client'),
          $container->get('messenger'),
          $container->get('logger.factory')
      );
  }

  /**
   * Reload the previous page.
   */
  public function reloadPage() {
    $request = $this->requestStack->getCurrentRequest();
    if ($request->server->get('HTTP_REFERER')) {
      return $request->server->get('HTTP_REFERER');
    }
    else {
      return base_path();
    }
  }

  /**
   * Purge akamai cache.
   */
  public function purgeCacheByCpcode() {
    $config = $this->configFactory->get('akamai_cache_purge.settings');
    $host = $config->get('akamai_api_host');
    $access_token = $config->get('akamai_api_access_token');
    $client_token = $config->get('akamai_api_client_id');
    $client_secret = $config->get('akamai_api_client_secret');
    $cpcode = $config->get('akamai_cpcode');
    $options = [];
    // Check for local and apply proxy.
    if ($config->get('akamai_fmr_proxy') == 1) {
      $options['proxy'] = [
        'http' => 'http://http.proxy.fmr.com:8000',
        'https' => 'http://http.proxy.fmr.com:8000',
      ];
    }
    $client = new Client($options);
    $client->setAuth($client_token, $client_secret, $access_token);
    $body = [
      'objects' => [
        $cpcode,
      ],
    ];
    $json = '';
    try {
      $response = $client->post(
        "https://{$host}/ccu/v3/delete/cpcode/production",
        [
          'headers' => [
            'accept' => 'application/json',
            'content-type' => 'application/json',
          ],
          'body' => json_encode($body),
        ]
      );
      $json = $response ? json_decode($response->getBody()) : 'no response';
      if ($response->getStatusCode() == 201) {
        $this->messenger->addMessage($this->t('%detail. Estimated time to purge akamai cache is %secs seconds.',
          [
            '%detail' => $json->detail,
            '%secs' => $json->estimatedSeconds,
          ]
        ));
      }
      else {
        $this->messenger->addError($this->t('Akamai purge request failed.'));
      }
    }
    catch (RequestException $e) {
      if ($e->hasResponse()) {
        $response = $e->getResponse()->getBody()->getContents();
        $json = json_decode($response, TRUE);
        $this->messenger->addError($this->t('Akamai purge request failed. %title - %detail.',
          [
            '%title' => $e->getResponse()->getStatusCode() . ($json['title'] ? ' - ' . $json['title'] : ''),
            '%detail' => $json['detail'] ?? $e->getResponse()->getReasonPhrase(),
          ]
        ));
        $this->loggerChannel->error('Akamai Purge by cpcode request : ' . $e->getMessage());
      }
      else {
        $this->messenger->addError($this->t('Akamai purge request failed - %message', ['%message' => $e->getMessage()]));
        $this->loggerChannel->error('Akamai Purge by cpcode request : ' . $e->getMessage());
      }
    }

    return new RedirectResponse(base_path());
  }

}
