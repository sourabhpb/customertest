<?php

namespace Drupal\trs_admin;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\RequestOptions;

/**
 * Class TRS Admin Connection.
 *
 * @package Drupal\trs_admin
 */
class TrsAdminConnection {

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
   * @var stringTRSAdminAPIversiontouse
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
   * @var \Drupal\Core\Config\ConfigTRSAdminsettings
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
   * TrsAdminConnection constructor.
   */
  public function __construct() {
    $this->config = \Drupal::config('trs_admin.settings');
    $this->client = new Client($this->getHttpClientOptions());
  }

  /**
   * Build the URL and then call TRS Admin API endpoint.
   *
   * @var string API query
   *
   * @return json
   *   API return in json format.
   */
  public function queryEndpoint($query) {
    // Sample endpoint: https://totalrewards-api-int.fmr.com/total-rewards/v1/
    // sample query:    admin/employers?employerName=<some text>.
    $headers = [];
    $url     = $this->requestUrl() . $query;

    // Make the call.
    $json = NULL;
    $request = new GuzzleRequest($this->method, $url, $headers);
    try {
      $response = $this->client->send($request);
      $json = json_decode($response->getBody());
      // Display error message from service.
      if (isset($json->error)) {
        // Need to fix issue with error always being displayed.
      }
    }
    catch (\Exception $e) {
      // Handle general PHP exemptions.
      $message = 'ENDPOINT: ' . $url . ' Error: ' . $e->getResponse()->getBody()->getContents();
      \Drupal::messenger()->addMessage('GET ERROR: ' . $message, 'error');
    }

    return $json;

  }

  /**
   * Build the URL and then call TRS Admin API endpoint.
   *
   * @var string API query
   *
   * @return json
   *   API return in json format.
   */
  public function postEndpoint($query, $data) {
    $url = $this->requestUrl() . $query;

    try {
      $response = $this->client->request('POST', $url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body' => $data,
      ]);
      $json = json_decode($response->getBody());
      \Drupal::messenger()->addMessage('No Validation Errors were found. Click on Submit to continue.', 'notice');

      // Display error message from service.
      if (isset($response->error)) {
        \Drupal::messenger()->addMessage('Service error: ' . $response->getBody(), 'status');
      }
    }
    catch (\Exception $e) {
      // Handle general PHP exemptions.
      $message = $e->getResponse()->getBody()->getContents();
      \Drupal::messenger()->addMessage('POST ERROR: ' . $message, 'error');
    }
    return $json;

  }

  /**
   * Build a Url object of the URL data to query the TRS Admin API.
   *
   * @return \Drupal\Core\Url
   *   URL return.
   */
  protected function requestUrl() {
    // Get API data from config settings.
    $url = \Drupal::config('trs_admin.settings')->get('api_endpoint');
    return $url;

  }

  /**
   * Build the URI part of the URL based on the endpoint and configuration.
   *
   * @param string $endpoint
   *   to the API data.
   *
   * @return string
   *   Returns string.
   */
  protected function requestUri($endpoint) {
    // Add additional functionality if needed.
    return $endpoint;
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

}
