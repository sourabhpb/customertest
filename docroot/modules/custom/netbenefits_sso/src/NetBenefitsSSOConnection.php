<?php

namespace Drupal\netbenefits_sso;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;

/**
 * Class NetBenefits SSO Connection.
 *
 * @package Drupal\netbenefits_sso
 */
class NetBenefitsSSOConnection {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      static::SETTINGS,
    ];
  }

  /**
   * Version number.
   *
   * @var stringNetBenefitsSSOAPIversiontouse
   */
  protected $version = 'v1';

  /**
   * Request method.
   *
   * @var stringAPIqueryingmethod
   */
  protected $method = 'GET';

  /**
   * Config settings.
   *
   * @var \Drupal\Core\Config\ConfigNetBenefitsSSOsettings
   */
  protected $config = NULL;

  /**
   * Sensitive config.
   *
   * @var arrayStoresensitiveAPIinfosuchastheprivate_keypassword
   */
  protected $sensitiveConfig = [];

  /**
   * Http Client.
   *
   * @var GuzzleHttp\Client
   */
  protected $client;

  /**
   * Construct.
   *
   * NetBenefitsSSOConnection constructor.
   */
  public function __construct() {
    $this->config = \Drupal::config('netbenefits_sso.settings');
    $this->client = new Client($this->getHttpClientOptions());
  }

  /**
   * POST to endpoint.
   *
   * @var string API query
   *
   * @return json
   *   API return in json format.
   */
  public function postEndpoint($endpoint, $token) {

    // Set endpoint for this api call.
    $url = $endpoint;

    // Set post body.
    $body = [
      'token' => $token,
    ];

    // Set headers.
    $request_headers = [
      'Content-Type' => 'application/x-www-form-urlencoded',
      'Accept' => 'application/json',
    ];

    try {
      $response = $this->client->request('POST', $url, [
        'headers' => $request_headers,
        'form_params' => $body,
      ]);

      $message = $response->getBody();

      // Display debug message.
      if ($this->showDebug()) {
        \Drupal::messenger()->addMessage('POST RESPONSE: ' . $message);
      }

      // Log.
      \Drupal::logger('netbenefits_sso')->info($message);

      // Return results from api call.
      return $message;

    }
    catch (RequestException $e) {
      // Handle general PHP exceptions.
      if (isset($e)) {
        $response = $e->getResponse();
        if ($response) {
          $message = $response->getBody();
          if ($this->showDebug()) {
            \Drupal::messenger()->addMessage('POST PARAMS: ' . json_encode($body));
            \Drupal::messenger()->addMessage('POST EXCEPTION: ' . $message);
          }
          \Drupal::logger('netbenefits_sso')->error($message);
        }
        \Drupal::logger('netbenefits_sso')->error($e->getMessage());
      }
    }
  }

  /**
   * Get HTTP client options.
   */
  private function getHttpClientOptions() {
    $options = [];

    // Add SSL Verify option and timeout for all.
    $options[RequestOptions::VERIFY] = FALSE;
    $options['timeout'] = 30;

    // Check for local and apply proxy.
    if ($this->config->get('local_checkbox') == 1) {
      $options['proxy'] = [
        'http' => 'tcp://http.proxy.fmr.com:8000',
        'https' => 'tcp://http.proxy.fmr.com:8000',
      ];
    }

    return $options;
  }

  /**
   * Show debug boolean.
   */
  private function showDebug() {
    return $this->config->get('debug_checkbox') == 1;
  }

}
