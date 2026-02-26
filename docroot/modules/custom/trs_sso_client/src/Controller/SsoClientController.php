<?php

namespace Drupal\trs_sso_client\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * THis class provides methods for SsoClientController.
 */
class SsoClientController extends ControllerBase {

  /**
   * Config settings.
   *
   * @var \Drupal\Core\Config\ConfigTRSApiProxysettings
   */
  protected $config = NULL;

  /**
   * Construct.
   *
   * SsoClientController constructor.
   */
  public function __construct() {
    $this->config = $this->config('trs_sso_client.settings');
  }

  /**
   * SSO Login function.
   */
  public function ssoLogin(Request $request) {

    // Retrieve an array which contains the path pieces.
    $variables['customerId'] = $request->query->get('customerId');
    $variables['siteId'] = $request->query->get('siteId');
    $variables['siteUrl'] = $request->query->get('siteUrl');
    $variables['employeeId'] = $request->query->get('employeeId');
    $variables['accessToken'] = $request->query->get('accessToken');
    $variables['tid'] = $request->query->get('tid');
    $variables['tier'] = $request->query->get('tier');

    // Make sure we have a url.
    if (!$variables['siteUrl']) {
      $variables['siteUrl'] = $request->getSchemeAndHttpHost();
    }

    if ($this->showDebug()) {
      $this->messenger()->addMessage('DATA: ' . $variables, 'notice');
    }

    // Create the cookie.
    $parse = parse_url($variables['siteUrl']);
    $domain = $parse['host'];
    $secure = $parse['scheme'] == 'https' ? TRUE : FALSE;

    // Set the cookie information.
    $name = "trsData";
    $expire = time() + (60);
    $path = "/";
    $httponly = FALSE;

    // Create the cookie.
    setcookie($name, json_encode($variables), $expire, $path, $domain, $secure, $httponly);

    // Redirect to clean url with no params.
    $url = $variables['siteUrl'];
    $response = new TrustedRedirectResponse($url);
    $response->send();
  }

  /**
   * Show debug boolean.
   */
  private function showDebug() {
    return $this->config->get('debug_checkbox') == 1;
  }

}
