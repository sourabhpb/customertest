<?php

namespace Drupal\trs_sso\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\Url;
use Drupal\trs_sso\TrsSSOConnection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Provides controller methods for the TRS SSO integration.
 */
class SsoController extends ControllerBase {

  /**
   * Config settings.
   *
   * @var \Drupal\Core\Config\ConfigTrsSsoSettings
   */
  protected $config = NULL;

  /**
   * Construct.
   *
   * SsoClientController constructor.
   */
  public function __construct() {
    $this->config = $this->config('trs_sso.settings');
  }

  /**
   * {@inheritdoc}
   */
  public function handleSso(Request $request) {
    // Leg 1: Get code from query param.
    $code = $request->query->get('code');

    // Make sure we have a code from Leg 1.
    if (!isset($code)) {
      return $this->sendFailureResponse("Leg 1 Error");
    }

    if ($this->showDebug()) {
      $this->messenger()->addMessage('CODE: ' . $code);
    }

    // Get API connection.
    $api_connection = new TrsSSOConnection();

    // Leg 2: Pass code for token data.
    $token_data = $this->getTokenData($api_connection, $code);

    // Make sure we have data from leg 2.
    if (!$token_data) {
      return $this->sendFailureResponse("Leg 2 Error");
    }

    // Get tid.
    $tid = $this->getTid($token_data);

    // Get access token.
    $access_token = $this->getAccessToken($token_data);

    // Leg 3: We have proper tokens and data, now get customer data.
    $customer_data = $this->getCustomerData($api_connection, $tid, $access_token);

    // Make sure we have data from leg 3.
    if (!$customer_data) {
      return $this->sendFailureResponse("Leg 3 Error");
    }

    // Success! Issue redirect response with data to client.
    return $this->sendRedirectResponse($customer_data, $tid, $access_token);
  }

  /**
   * Get Token data.
   */
  private function getTokenData($api_connection, $code) {

    // If we are not making request return null.
    if ($this->config->get('no_request_checkbox') == 1) {
      $this->messenger()->addMessage('Not making Token request due to config setting');
      return NULL;
    }

    // Get config values.
    $endpoint_1 = $this->config->get('token_endpoint');
    $client_id = $this->config->get('client_id');
    $client_secret = $this->config->get('client_secret');
    $redirect_uri = $this->config->get('redirect_uri');

    // Make request.
    $results = $api_connection->postEndpoint($endpoint_1, $client_id, $client_secret, $redirect_uri, $code);

    return json_decode($results);
  }

  /**
   * Get Customer data.
   */
  private function getCustomerData($api_connection, $tid, $access_token) {

    // Get config endpoint.
    $endpoint_2 = $this->config->get('customer_endpoint');

    // Set full URL for request.
    $query = $endpoint_2 . '/' . $tid;

    // Make request.
    $results = $api_connection->queryEndpoint($query, $access_token);

    return json_decode($results);
  }

  /**
   * Get tid value from token.
   */
  private function getTid($token_data) {
    $id_token = $token_data->id_token;

    // Explode id_token to an array.
    $token = explode('.', $id_token);

    // Decode the token.
    $decoded = base64_decode(str_replace(['-', '_'], ['+', '/'], $token[1]));
    $json_decoded = json_decode($decoded);
    $tid = $json_decoded->sub;

    // Debug messages to be displayed.
    if ($this->showDebug()) {
      $this->messenger()->addMessage('DECODED: ' . $decoded);
      $this->messenger()->addMessage('TID: ' . $tid);
    }

    return $tid;
  }

  /**
   * Get access token from leg 1 data.
   */
  private function getAccessToken($token_data) {
    $access_token = $token_data->access_token;
    if ($this->showDebug()) {
      $this->messenger()->addMessage('ACCESS TOKEN: ' . $access_token);
    }
    return $access_token;
  }

  /**
   * Show debug boolean.
   */
  private function showDebug() {
    return $this->config->get('debug_checkbox') == 1;
  }

  /**
   * Redirect to client URL.
   */
  private function sendRedirectResponse($customer_data, $tid, $access_token) {

    if ($this->showDebug()) {
      $this->messenger()->addMessage('Not redirecting due to config debug setting');
      return $this->sendDebugResponse();
    }

    $clientUrl = $customer_data->siteUrl . '/login/sso';

    // Create url object and add params.
    $urlObj = Url::fromUri($clientUrl);

    // Pass data in URL.
    $urlObj->setOption('query', [
      'sso' => 'y',
      'customerId' => $customer_data->customerId,
      'siteId' => $customer_data->siteId,
      'siteUrl' => $customer_data->siteUrl,
      'employeeId' => $customer_data->employeeId,
      'accessToken' => $access_token,
      'tid' => $tid,
      'tier' => $customer_data->tierLevel ?? '1',
    ]);

    // Redirect to Site URL, with parameters.
    $response = new TrustedRedirectResponse($urlObj->toString());
    return $response;
  }

  /**
   * Optionally display messages and send failure response.
   */
  private function sendFailureResponse($message) {

    if ($this->showDebug()) {
      return $this->sendDebugResponse();
    }

    $generic_msg = 'Sorry, you do not have access to this site.  If you believe this is an error, please contact HR.';
    $response = new Response($generic_msg, 400, ['content-type' => 'application/json']);
    return $response;
  }

  /**
   * Send debug output response to browser.
   */
  private function sendDebugResponse() {
    // Show all messages to browser if debug.
    $html = '<h1>Debug Output</h1>';
    if ($this->showDebug()) {
      $messages = $this->messenger()->all();
      foreach ($messages as $type => $sub) {
        $html .= '<h2>' . ucfirst($type) . ' Messages</h2>';
        foreach ($sub as $key => $val) {
          $html .= '<p>' . $key . ': ' . $val . '</p>';
        }
      }
    }
    $response = new Response($html, 200, ['content-type' => 'text/html']);
    return $response;
  }

}
