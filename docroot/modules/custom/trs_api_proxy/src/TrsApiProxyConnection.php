<?php

namespace Drupal\trs_api_proxy;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\RequestOptions;

/**
 * Class TRS SSO Connection.
 *
 * @package Drupal\trs_api_proxy
 */
class TrsApiProxyConnection {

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
   * @var \Drupal\Core\Config\ConfigTRSApiProxysettings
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
   * TrsApiProxyConnection constructor.
   */
  public function __construct() {
    $this->config = \Drupal::config('trs_api_proxy.settings');
    $this->client = new Client($this->getHttpClientOptions());
  }

  /**
   * Make an API request.
   */
  public function makeRequest(string $method, string $uri, $headers, $body) {

    // Decode URL endpoint.
    $endpoint = $this->stripProxyPath(urldecode($uri));

    // Force lowercase headers.
    $headers = array_change_key_case($headers, CASE_LOWER);

    // Request headers.
    $request_headers = [];

    // List out headers we need to remove from the request.
    $remove_request_headers = [
      'host',
      'authorization',
    ];

    // Loop through headers and set appropriately.
    foreach ($headers as $name => $values) {
      if (!in_array(strtolower($name), array_map('strtolower', $remove_request_headers))) {
        $request_headers[$name] = implode(', ', $values);
      }
    }

    // Set authorization header from custom x-authorization header value.
    if (isset($headers['x-authorization'])) {
      $request_headers['authorization'] = $headers['x-authorization'];
    }

    // Create request.
    $request = new Request($method, $endpoint, $request_headers, $body);

    try {
      // Send request.
      $response = $this->client->send($request);
      return $response;
    }
    catch (RequestException $e) {
      // Handle general PHP exceptions.
      if (isset($e)) {
        $response = $e->getResponse();
        if ($response) {
          $message = $response->getBody();
          if ($this->showDebug()) {
            \Drupal::messenger()->addMessage('POST EXCEPTION: ' . $message, 'notice');
          }
          \Drupal::logger('trs_api_proxy')->error("MESSAGE (makeRequest): " . $message);
        }
        \Drupal::logger('trs_api_proxy')->error("ERROR (makeRequest): " . $e->getMessage());
        return $response;
      }
    }
  }

  /**
   * Replace proxy path so we are only left with request URI.
   */
  private function stripProxyPath(string $uri) {
    return str_replace('/api?uri=', '', $uri);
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
        'http' => 'http://http.proxy.fmr.com:8000',
        'https' => 'http://http.proxy.fmr.com:8000',
      ];
    }

    return $options;
  }

  /**
   * Build the URL and then call TRS API endpoint.
   *
   * @var string API query
   *
   * @return json
   *   API return in json format.
   */
  public function getToken($endpoint, $client_id, $client_secret) {

    // Set request headers.
    $request_headers = [
      'Content-Type' => 'application/x-www-form-urlencoded',
      'Accept' => 'application/json',
    ];

    // Post body.
    $body = [
      'client_id' => $client_id,
      'client_secret' => $client_secret,
      'grant_type' => 'client_credentials',
      'scope' => 'AppIdClaimsTrust&undefined=',
    ];

    try {
      $response = $this->client->request('POST', $endpoint, [
        'headers' => $request_headers,
        'form_params' => $body,
      ]);

      // Build message.
      if (!isset($response)) {
        $message = 'No response from server.';
      }
      else {
        $message = $response->getBody();
      }

      // Display debug message.
      if ($this->showDebug()) {
        \Drupal::messenger()->addMessage('POST RESPONSE: ' . $message, 'notice');
      }

      return $response->getBody();
    }
    catch (RequestException $e) {
      // Handle general PHP exceptions.
      if (isset($e)) {
        $response = $e->getResponse();
        if ($response) {
          $message = $response->getBody();
          if ($this->showDebug()) {
            \Drupal::messenger()->addMessage('POST EXCEPTION: ' . $message, 'notice');
          }
          \Drupal::logger('trs_api_proxy')->error("MESSAGE (getToken): " . $message);
        }
        \Drupal::logger('trs_api_proxy')->error("ERROR (getToken): " . $e->getMessage());
      }
    }
  }

  /**
   * Show debug boolean.
   */
  private function showDebug() {
    return $this->config->get('debug_checkbox') == 1;
  }

  /**
   * Whitelisting URL.
   */
  public function isUrlinWhitelist($endpoint): bool {
    $endpoint = $this->stripProxyPath(urldecode($endpoint));
    $whitelist_urls = [
      // Internal API urls.
      'totalrewards-api-int.fmr.com',
      'totalrewards-api-acp.fmr.com',
      'totalrewards-api-cqa.fmr.com',
      'totalrewards-api-prd.fmr.com',
      // External API urls (NB)
      'xqafacpcs.fidelity.com',
      'pcscqa.fidelity.com',
      // Apigee URLs.
      'api-stage.fidelity.com',
      'api-live.fidelity.com',
      // DMZ environment.
      'accept.fidelitymicrosite.com',
    ];
    $urlData = parse_url(ltrim(strval($endpoint)));
    $domain = $urlData['host'] ?? $endpoint;

    // Check request for site match.
    if (in_array($domain, $whitelist_urls, TRUE) && ($urlData['scheme'] === 'https') && (str_contains($urlData['path'], 'total-rewards'))) {
      return TRUE;
    }

    \Drupal::logger('trs_api_proxy')->error($endpoint . ' is not whitelisted. Serving 400 bad request. Check Participant API Endpoint.');
    return FALSE;
  }

}
