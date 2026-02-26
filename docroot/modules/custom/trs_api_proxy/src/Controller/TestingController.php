<?php

namespace Drupal\trs_api_proxy\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\trs_api_proxy\TrsApiProxyConnection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * TestingController class. This class provides TestingController.
 */
class TestingController extends ControllerBase {

  /**
   * Config settings.
   *
   * @var \Drupal\Core\Config\ConfigTRSApiProxysettings
   */
  protected $config = NULL;

  /**
   * Construct.
   *
   * TestingController constructor.
   */
  public function __construct() {
    $this->config = $this->config('trs_api_proxy.settings');
  }

  /**
   * URL Login function.
   */
  public function urlLogin($customerId, $siteId, $employeeId, Request $request) {

    $testing_enabled = $this->config->get('testing_checkbox');

    if ($testing_enabled == 1) {

      $endpoint = $this->config->get('test_participant_endpoint') . '/esg/token';
      $api_client_id = $this->config->get('client_id');
      $client_secret = $this->config->get('client_secret');
      $tier = $this->config->get('tier');

      $variables['customerId'] = $customerId;
      $variables['siteId'] = $siteId;
      $variables['employeeId'] = $employeeId;
      $variables['tier'] = $tier ? $tier : '1';

      $api_connection = new TrsApiProxyConnection();
      $results = $api_connection->getToken($endpoint, $api_client_id, $client_secret);
      $data = json_decode($results);

      // Make sure we have results.
      if (!$data) {
        return new Response("User not found! Please try a new user.", 500);
      }

      $variables['accessToken'] = $data->access_token;

      $parse = parse_url($request->getSchemeAndHttpHost() . $request->getRequestUri());
      $domain = $parse['host'];
      $secure = $parse['scheme'] == 'https' ? TRUE : FALSE;

      // Set the cookie information.
      $name = "trsTestData";
      $expire = time() + (60);
      $path = "/";
      $httponly = FALSE;

      // Create the cookie.
      setcookie($name, json_encode($variables), $expire, $path, $domain, $secure, $httponly);

    }

    // Redirect to clean url with no params.
    $url = $request->getSchemeAndHttpHost();
    $response = new TrustedRedirectResponse($url);
    return $response->send();

  }

}
