<?php

namespace Drupal\netbenefits_sso_data_integration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\netbenefits_sso_data_integration\Service\NetbenefitsSystemService;
use opentoken\Agent;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

// Include the Agent file from the netbenefits_sso module.
require_once dirname(__DIR__, 3) . '/netbenefits_sso/lib/opentoken/agent.php5';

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
   * The Acquia Environment.
   *
   * @var string
   */
  protected $acquiaEnvironment;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * The heper service class object.
   *
   * @var \Drupal\netbenefits_sso_data_integration\Service\NetbenefitsSystemService
   */
  protected $ssoLoginService;

  /**
   * Construct.
   *
   * NetBenefitsSsoController constructor.
   *
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\netbenefits_sso_data_integration\Service\NetbenefitsSystemService $ssoLoginServiceObject
   *   An instance of NetbenefitsSystemService.
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   */
  public function __construct(LoggerChannelFactoryInterface $loggerFactory, EntityTypeManagerInterface $entity_type_manager, NetbenefitsSystemService $ssoLoginServiceObject, AccountInterface $current_user) {
    $this->config = $this->config('netbenefits_sso_data_integration.settings');
    $this->logger = $loggerFactory->get('netbenefits_sso_data_integration');
    $this->entityTypeManager = $entity_type_manager;
    $this->acquiaEnvironment = getenv('AH_SITE_ENVIRONMENT');
    $this->defineAgentConfigFile();
    $this->agent = new Agent();
    $this->ssoLoginService = $ssoLoginServiceObject;
    $this->currentUser = $current_user;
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
      $container->get('netbenefits_sso_data_integration.sso_helper_service'),
      $container->get('current_user')
    );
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
      return $this->ssoLoginService->sendHttpErrorResponse(201);
    }
    // Log the token.
    $this->logger->info('Token: ' . $token);
    $token_data = $this->decodeToken($token);

    if ($token_data['opentokenValidToken']) {
      // Get MID from token values and validate.
      if (!array_key_exists('MID', $token_data['opentokenValues'])) {
        $this->logger->error('SSO Error 202: MID attribute not found in SSOD token.');
        return $this->ssoLoginService->sendHttpErrorResponse(202);
      }

      $mid = $token_data['opentokenValues']['MID'];

      // Get the login unique field value and find the user ID.
      $user_config_field = $this->config->get('user_field_machine_name');
      $user_id = $this->ssoLoginService->getUserBySsoField($user_config_field, $mid);

      if (empty($user_id)) {
        // This is actually an ok scenario, not an error.
        // Token was successfully decoded but the user is not in the database.
        // We would like to show user the site-specific 'No Access' page.
        $this->logger->info('Invalid user attempting to access site: ' . $mid);

        // Get no access page from config.
        $access_denied_page = $this->config->get('access_denied_page');

        // Catch if config is not set and send default message.
        if (!$access_denied_page) {
          $this->ssoLoginService->sendHttpErrorResponse();
        }

        // Make sure redirect page starts with slash.
        if ($access_denied_page[0] != '/') {
          $access_denied_page = '/' . $access_denied_page;
        }

        // Build full URL for redirect.
        $redirect_url = $request->getSchemeAndHttpHost() . $access_denied_page;
        return $this->ssoLoginService->sendHttpRedirectResponse($redirect_url);
      }

      // Log the user status.
      $this->logger->info('Valid User Authenticated: ' . $mid);

      // Check if development mode is enabled or not in the configuration.
      if (!$this->config->get('dev_checkbox') && !empty($mid) && $this->currentUser->isAnonymous()) {
        // Force login for the user as Drupal user and start a session.
        $user_id = array_values($user_id)[0];
        $user = $this->entityTypeManager->getStorage('user')->load($user_id);
        $this->ssoLoginService->userSsoFieldLogin($user);
        // Authenticate the session with the current user account.
        $this->currentUser->setAccount($user);
        // Log the info when user is logged into CMS via unique login ID.
        $this->logger->info('The user @user_name (UID: @uid) is Logged into CMS with Netbenefits Session', [
          '@user_name' => $this->currentUser->getAccountname(),
          '@uid' => $this->currentUser->id(),
        ]);
      }

      return $this->ssoLoginService->sendHttpRedirectResponse($request->getSchemeAndHttpHost());
    }

    // Log token data in error scenario.
    $this->logger->error('SSO Error 902: SSOD Error');
    $this->logger->error(json_encode($token_data));
    return $this->ssoLoginService->sendHttpErrorResponse(902);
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
   * End session.
   */
  public function endSession() {

    // If the local developsent mode is Enabled.Redirect to HomePage.
    // Disable the access to the Logout Button to the LoggedOut Users.
    $this->logger->info('The user @user_name (UID: @uid) is Logged out of the system and Netbenefits Session', [
      '@user_name' => $this->currentUser->getAccountname(),
      '@uid' => $this->currentUser->id(),
    ]);

    // Unset the NetBenefits SSO and CMS Session.
    // Call the logout helper function the logout and end session.
    $this->ssoLoginService->userLogout();

    // Get the url as per the acquia environment.
    $nb_data_logout_url = $this->getNetBenefitsLogoutUrl();

    if ($this->config->get('local_checkbox') || empty($nb_data_logout_url)) {
      return $this->ssoLoginService->sendHttpResponse('session ended for the User.');
    }
    elseif (!empty($nb_data_logout_url)) {
      return $this->ssoLoginService->sendHttpRedirectResponse($nb_data_logout_url);
    }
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

}
