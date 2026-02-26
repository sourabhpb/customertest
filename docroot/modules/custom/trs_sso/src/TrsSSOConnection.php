<?php

namespace Drupal\trs_sso;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;

/**
 * Class TRS SSO Connection.
 *
 * @package Drupal\trs_sso
 */
class TrsSSOConnection {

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
   * @var stringTRSSSOAPIversiontouse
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
   * @var \Drupal\Core\Config\ConfigTRSSSOsettings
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
   * TrsSSOConnection constructor.
   */
  public function __construct() {
    $this->config = \Drupal::config('trs_sso.settings');
    $this->client = new Client($this->getHttpClientOptions());
  }

  /**
   * Build the URL and then call TRS SSO API endpoint.
   *
   * @var string API query
   *
   * @return json
   *   API return in json format.
   */
  public function queryEndpoint($query, $access_token) {

    // Set endpoint for this api call.
    $url = $query;

    // Make the call.
    try {
      $response = $this->client->request('GET', $url, [
        'headers' => [
          'Authorization' => 'Bearer ' . $access_token,
          'Accept' => 'application/json',
        ],
      ]);

      $message = $response->getBody();

      // Display the message.
      if ($this->showDebug()) {
        \Drupal::messenger()->addMessage('GET RESPONSE: ' . $message);
      }

      return $message;
    }
    catch (RequestException $e) {
      // Handle general PHP exceptions.
      if (isset($e)) {
        $response = $e->getResponse();
        if ($response) {
          $message = $response->getBody();
          if ($this->showDebug()) {
            \Drupal::messenger()->addMessage('GET EXCEPTION URL: ' . $url);
            \Drupal::messenger()->addMessage('GET EXCEPTION: ' . $message);
          }
          \Drupal::logger('trs_sso')->error($message);
        }
        \Drupal::logger('trs_sso')->error($e->getMessage());
      }
    }
  }

  /**
   * Build the URL and then call TRS SSO API endpoint.
   *
   * @var string API query
   *
   * @return json
   *   API return in json format.
   */
  public function postEndpoint($endpoint, $client_id, $client_secret, $redirect_uri, $code = '') {

    // Set endpoint for this api call.
    $url = $endpoint;

    // Set post body.
    $body = [
      'client_id' => $client_id,
      'client_secret' => $client_secret,
      'code' => $code,
      'redirect_uri' => $redirect_uri,
      'grant_type' => 'authorization_code',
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
          \Drupal::logger('trs_sso')->error($message);
        }
        \Drupal::logger('trs_sso')->error($e->getMessage());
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
