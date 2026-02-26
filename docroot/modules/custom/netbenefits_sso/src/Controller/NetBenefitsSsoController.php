<?php

namespace Drupal\netbenefits_sso\Controller;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\Core\Url;
use opentoken\Agent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

require_once dirname(dirname(__DIR__)) . '/lib/opentoken/agent.php5';

/**
 * Provides controller methods for the NetBenefits SSO integration.
 */
class NetBenefitsSsoController extends ControllerBase {

  /**
   * Config settings.
   *
   * @var ConfigNetBenefitsSsoSettings
   */
  protected $config = NULL;

  /**
   * Agent.
   *
   * @var \opentoken\Agent
   */
  protected $agent = NULL;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The logger.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $logger;

  /**
   * The Private Temp Store Factory.
   *
   * @var \Drupal\user\PrivateTempStoreFactory
   */
  protected $tempStoreFactory;

  /**
   * The Acquia Environment.
   *
   * @var string
   */
  protected $acquiaEnvironment;

  /**
   * The Current Time.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected $time;

  /**
   * Construct.
   *
   * NetBenefitsSsoController constructor.
   *
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\TempStore\PrivateTempStoreFactory $tempStoreFactory
   *   The tempstore factory.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The Current Time Object.
   */
  public function __construct(LoggerChannelFactoryInterface $loggerFactory, EntityTypeManagerInterface $entity_type_manager, PrivateTempStoreFactory $tempStoreFactory, TimeInterface $time) {
    $this->config = $this->config('netbenefits_sso.settings');
    $this->logger = $loggerFactory->get('netbenefits_sso');
    $this->entityTypeManager = $entity_type_manager;
    $this->tempStoreFactory = $tempStoreFactory->get('netbenefits_sso');

    $this->acquiaEnvironment = getenv('AH_SITE_ENVIRONMENT');
    $this->defineAgentConfigFile();
    $this->agent = new Agent();
    $this->time = $time;
  }

  /**
   * Create function.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The container.
   *
   * @return NetBenefitsSsoController|static
   *   Instance.
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('logger.factory'),
      $container->get('entity_type.manager'),
      $container->get('tempstore.private'),
      $container->get('datetime.time'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function handleNetBenefitsSso(Request $request) {

    // For local testing we can hard code token here.
    $token_data = $this->decodeToken();

    if ($token_data['opentokenValidToken']) {

      // Log token values.
      $this->logger->info('OpenToken Values: ' . json_encode($token_data['opentokenValues']));

      // Validate we have ClientID and PlanID from token.
      if (!array_key_exists('ClientID', $token_data['opentokenValues']) || !array_key_exists('PlanID', $token_data['opentokenValues'])) {
        $this->logger->error('SSO Error 101: ClientID or PlanID values missing from opentoken values.');
        return $this->sendHttpErrorResponse(101);
      }

      // Get client URL from client id and plan id token values.
      $client_id = $token_data['opentokenValues']['ClientID'];
      $plan_id = $token_data['opentokenValues']['PlanID'];
      $this->logSsoMids($token_data);
      $client_url = $this->lookupClientPlanUrl($client_id, $plan_id);

      // Validate client url from content type.
      if (!$client_url) {
        $this->logger->error('SSO Error 102: Client URL not found in ClientID/PlanID lookup.');
        return $this->sendHttpErrorResponse(102);
      }

      // Log client URL.
      $this->logger->info('Client URL: ' . $client_url);

      // Send token to client url.
      // Create url object and add params.
      $url_obj = Url::fromUri($client_url . '/ping/sso/client');
      $url_obj->setOption('query', [
        'token' => $token_data['opentokenToken'],
      ]);

      // Redirect user.
      // Client site will handle authorized vs unauthorized traffic in hook.
      return $this->sendHttpRedirectResponse($url_obj->toString());

    }

    // Log token data in error scenario.
    $this->logger->error('SSO Error 901: SSOD Error');
    $this->logger->error(json_encode($token_data));
    return $this->sendHttpErrorResponse(901);
  }

  /**
   * Handle NetBenefits SSO on the client site.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   Http request.
   *
   * @return \Drupal\Core\Routing\TrustedRedirectResponse|Response
   *   Http response
   */
  public function handleNetBenefitsSsoClient(Request $request) {
    $token = $request->query->get('token');
    if (!$token) {
      $this->logger->error('SSO Error 201: SSOD token not found in client request.');
      return $this->sendHttpErrorResponse(201);
    }

    // Log the token.
    $this->logger->info('Token: ' . $token);

    $token_data = $this->decodeToken($token);

    if ($token_data['opentokenValidToken']) {
      // Get MID from token values and validate.
      if (!array_key_exists('MID', $token_data['opentokenValues'])) {
        $this->logger->error('SSO Error 202: MID attribute not found in SSOD token.');
        return $this->sendHttpErrorResponse(202);
      }

      $mid = $token_data['opentokenValues']['MID'];
      $client_id_auth = $this->config->get('client_id_auth');
      if ($client_id_auth == 1) {
        $valid_user = TRUE;
      }
      else {
        $valid_user = $this->lookupUserMid($mid);
      }

      if (!$valid_user) {
        // This is actually an ok scenario, not an error.
        // Token was successfully decoded but the user is not in the database.
        // We would like to show user the site-specific 'No Access' page.
        $this->logger->info('Invalid user attempting to access site: ' . $mid);

        // Get no access page from config.
        $access_denied_page = $this->config->get('access_denied_page');

        // Catch if config is not set and send default message.
        if (!$access_denied_page) {
          $this->sendHttpErrorResponse();
        }

        // Make sure redirect page starts with slash.
        if ($access_denied_page[0] != '/') {
          $access_denied_page = '/' . $access_denied_page;
        }

        // Build full URL for redirect.
        $redirect_url = $request->getSchemeAndHttpHost() . $access_denied_page;
        return $this->sendHttpRedirectResponse($redirect_url);
      }

      // Log the user status.
      $this->logger->info('Valid User Authenticated: ' . $mid);

      // Rep ID.
      $rep_id = NULL;
      if (array_key_exists('RepLogonID', $token_data['opentokenValues'])) {
        $rep_id = $token_data['opentokenValues']['RepLogonID'];
        $this->logger->info('Rep ID: ' . $rep_id);
      }

      // Set authorized value in session.
      $_SESSION['netbenefits_sso']['user_access'] = 'authorized';
      $_SESSION['netbenefits_sso']['user_id'] = $mid;
      $_SESSION['netbenefits_sso']['rep_id'] = $rep_id;

      return $this->sendHttpRedirectResponse($request->getSchemeAndHttpHost());
    }

    // Log token data in error scenario.
    $this->logger->error('SSO Error 902: SSOD Error');
    $this->logger->error(json_encode($token_data));
    return $this->sendHttpErrorResponse(902);
  }

  /**
   * Define agent config file.
   */
  private function defineAgentConfigFile() {

    // Set path to agent config based on site factory or local.
    if ($this->acquiaEnvironment) {
      $this->logger->info('In Acquia Environment: ' . $this->acquiaEnvironment);
      $group = getenv('AH_SITE_GROUP');
      $agent_config_file = '/mnt/gfs/' . $group . '.' . $this->acquiaEnvironment .
        '/nobackup/agent-config/agent-config-acquia.txt';
    }
    else {
      $this->logger->info('Not In Acquia Environment');
      $agent_config_file = dirname(dirname(__DIR__)) . '/lib/agent-config/agent-config-local.txt';
    }

    // Define file if it exists. Error if not.
    if (is_file($agent_config_file) && file_exists($agent_config_file)) {
      $this->logger->info('Agent-Config file Found: ' . $agent_config_file);
      define("AGENT_CONFIG_FILE", $agent_config_file);
    }
    else {
      $this->logger->error('Agent-Config file NOT found: ' . $agent_config_file);
      echo 'Error: Agent Config file not found';
      exit;
    }
  }

  /**
   * Decode the SSO token.
   */
  private function decodeToken($token = '') {
    // Initialize variables from opentoken.
    $opentoken_haveValidToken = FALSE;
    $opentoken_lastError = NULL;
    $opentoken_values = NULL;

    // Begin opentoken integration.
    if (!$token) {
      $opentoken_values = $this->agent->readTokenFromHTTPRequest();
      $opentoken_token = $this->agent->getTokenFromHTTPRequest();
    }
    else {
      $opentoken_values = $this->agent->readToken($token);
      $opentoken_token = $token;
    }

    if ($opentoken_values != NULL) {
      $opentoken_haveValidToken = TRUE;
    }

    $opentoken_lastError = $this->agent->lastError;

    $retval = [
      'opentokenValidToken' => $opentoken_haveValidToken,
      'opentokenValues' => $opentoken_values,
      'opentokenError' => $opentoken_lastError,
      'opentokenToken' => $opentoken_token,
    ];

    return $retval;
  }

  /**
   * Lookup a vanity url from incoming client id and plan id from SSO token.
   */
  private function lookupClientPlanUrl($client_id, $plan_id) {
    // @todo Create content type with client_id, plan_id, and url fields.
    // Content Type Name : Client Details(client_details)
    // Lookup client_id and plan_id in content type and return the URL field.
    // $query = \Drupal::entityQuery('node')
    $query = $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'client_details')
      ->condition('field_client_id', $client_id)
      ->condition('field_plan_id', $plan_id);
    $nids = $query->execute();
    // $nodes = Node::loadMultiple($nids);
    $nodes = $this->entityTypeManager->getStorage('node')->loadMultiple($nids);
    $url = NULL;
    foreach ($nodes as $value) {
      $url = $value->field_client_url->value;
    }
    return $url;
  }

  /**
   * Lookup a user mid from SSO token.
   */
  private function lookupUserMid($mid) {
    // @todo Lookup MID value against authentication content type.
    // If user is found return true.
    // $query = \Drupal::entityQuery('node')
    $query = $this->entityTypeManager->getStorage('node')->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'authentication')
      ->condition('field_mid', $mid);
    $nids = $query->execute();
    if (count($nids) >= 1) {
      $valid_user = TRUE;
    }
    else {
      $valid_user = FALSE;
    }
    return $valid_user;
  }

  /**
   * {@inheritdoc}
   */
  public function handleNetBenefitsSsoTest() {

    $token = $this->config->get('test_token');
    $token_data = $this->decodeToken($token);

    if ($token_data['opentokenValidToken']) {
      // For testing purpose we can assign this Callback method to a Variable.
      $this->logSsoMids($token_data);
      echo '<h2>Values</h2>';
      foreach ($token_data['opentokenValues'] as $key => $value) {
        echo '<p><strong>' . htmlspecialchars($key) . ':</strong>' . htmlspecialchars($value) . '</p>';
      }
    }
    else {
      echo '<h2>Error</h2>';
      echo '<p>' . htmlspecialchars($token_data['opentokenError']) . '</p>';
    }
    exit;
  }

  /**
   * Force a session with 9208 mid value for testing.
   */
  public function forceSessionTest() {
    if ($this->config->get('allow_session_test')) {
      $_SESSION['netbenefits_sso']['user_access'] = 'authorized';
      $_SESSION['netbenefits_sso']['user_id'] = 'eed2c01ad0ea1611d99b41ac196951aa77';
      $_SESSION['netbenefits_sso']['rep_id'] = 'a623408';
      return $this->sendHttpRedirectResponse('/');
    }
    return $this->sendHttpResponse('Access Denied');
  }

  /**
   * End session.
   */
  public function endSession() {
    unset($_SESSION['netbenefits_sso']);
    $nb_logout_url = $this->getNetBenefitsLogoutUrl();
    if ($nb_logout_url) {
      return $this->sendHttpRedirectResponse($nb_logout_url);
    }
    return $this->sendHttpResponse('session ended');
  }

  /**
   * Get NetBenefits logout URL based on environment.
   *
   * @return string|null
   *   The URL for NB logout.
   */
  private function getNetBenefitsLogoutUrl() {
    switch ($this->acquiaEnvironment) {
      case '01dev':
      case '01test':
        return 'https://loginqa1.fmr.com/ftgw/Fas/Fidelity/NBPart/Logout/Init';

      case '01live':
        return 'https://login.fidelity.com/ftgw/Fas/Fidelity/NBPart/Logout/Init';
    }
    return NULL;
  }

  /**
   * Send HTTP response.
   */
  private function sendHttpResponse($message, $code = 200) {
    return new Response($message, $code, ['content-type' => 'application/json']);
  }

  /**
   * Send HTTP Redirect response.
   */
  private function sendHttpRedirectResponse($url) {
    // Redirect to Site URL, with parameters.
    return new TrustedRedirectResponse($url);
  }

  /**
   * Send HTTP Error response.
   */
  private function sendHttpErrorResponse($error_cd = 0, $http_cd = 400) {
    $message = '<p>Sorry, you do not have access to this site. If you believe this is an error, please contact HR.</p>';
    if ($error_cd > 0) {
      $message .= '<p>Code: ' . $error_cd . '</p>';
    }
    return new Response($message, $http_cd, ['content-type' => 'text/html']);
  }

  /**
   * Log SSO MIDS in Drupal when User Attempt to SSO Login.
   */
  private function logSsoMids($token_data) {
    if ($token_data['opentokenValidToken']) {
      $client_id = $token_data['opentokenValues']['ClientID'];
      $plan_id = $token_data['opentokenValues']['PlanID'];
      $mid_id = $token_data['opentokenValues']['MID'];
      $rep_id = $token_data['opentokenValues']['RepLogonID'];
      $client_url = $this->lookupClientPlanUrl($client_id, $plan_id);
      $current_time = $this->time->getCurrentTime();
      $date_time_output = date('Y-m-d\TH:i:s', $current_time);
      $date_output = date('Y-m-d', $current_time);
      $node = $this->entityTypeManager->getStorage('node')->create([
        'type' => 'nb_sso_analytics_tracking',
        'title' => $client_id . ' ' . $date_output,
        'field_clientid' => $client_id,
        'field_mid' => $mid_id,
        'field_logindate' => $date_time_output,
        'field_planid' => $plan_id,
        'field_replogonid' => $rep_id,
        'field_clienturl' => $client_url,
        'field_date' => $date_output,
      ]);
      $node->set('moderation_state', "published");
      $node->save();

    }
  }

}
