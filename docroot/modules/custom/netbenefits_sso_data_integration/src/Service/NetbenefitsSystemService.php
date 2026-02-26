<?php

namespace Drupal\netbenefits_sso_data_integration\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * NetBenefits SSO Data Integration Service Helper class.
 */
class NetbenefitsSystemService {

  /**
   * Entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Drupal\Core\Config\ConfigFactoryInterface definition.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * ConfigEntityUpdater constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, ConfigFactoryInterface $config_factory) {
    $this->entityTypeManager = $entity_type_manager;
    $this->configFactory = $config_factory->get('netbenefits_sso_data_integration.settings');
  }

  /**
   * Finalizes the user login.
   *
   * @param \Drupal\user\UserInterface $user
   *   The user.
   */
  public function userSsoFieldLogin($user) {
    // Regenerate the session ID to prevent against session fixation attacks.
    // This is called before hook_user_login() in case one of those functions
    // fails or incorrectly does a redirect which would leave the old session
    // in place.
    user_login_finalize($user);
  }

  /**
   * Logs the user out and end the CMS/SSO session.
   */
  public function userLogout() {
    user_logout();
  }

  /**
   * Get the user from the system by provided SSO matching field.
   *
   * @param string $field_name
   *   The machine name of the field.Dynamic for future login field change.
   * @param mixed $field_value
   *   The machine name of the field.Dynamic for future login field change.
   *
   * @return mixed
   *   The user entity if found OR Null if not found in the system.
   */
  public function getUserBySsoField($field_name, $field_value) {
    // Build the query & execute to get the user ID.
    // Limit the result to 1 in case there are multiple entries.
    $user_storage = $this->entityTypeManager->getStorage('user');
    $query = $user_storage->getQuery()->accessCheck(FALSE);
    $query->condition($field_name, $field_value);
    $query->condition('roles', 'netbenefits_sso', '=');
    $query->range(0, 1);
    $uid = $query->execute();

    return(!empty($uid)) ? $uid : $this->createNewUser($field_name, $field_value, 'netbenefits_sso');
  }

  /**
   * Create an user if user is not exists after sso login.
   *
   * @param string $field_mid_name
   *   The machine name of the field.Dynamic for future login field change.
   * @param string $field_mid_value
   *   The Dynamic field value.
   * @param string $role
   *   The role machine name.
   *
   * @return mixed
   *   The user entity if found OR Null if not found in the system.
   *
   * @throws \Random\RandomException
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function createNewUser($field_mid_name, $field_mid_value, $role) {
    // Create new user config.
    $create_new_user_sse_login = $this->configFactory->get('create_new_user_sso_login');
    if (!empty($create_new_user_sse_login)) {
      // Create new user on the SSO Login.
      $user = User::create();

      // Mandatory.
      // secure random password; Drupal will hash it.
      $user->setPassword(bin2hex(random_bytes(32)));
      $user->enforceIsNew();
      $user->setUsername($field_mid_value);

      $user->activate();
      // Add a role to user.
      $user->addRole($role);
      $user->set($field_mid_name, $field_mid_value);

      // Save user account.
      $user->save();

      return(!empty($user->id())) ? [$user->id() => $user->id()] : NULL;
    }
    return NULL;
  }

  /**
   * Checks the permission of the logged in User.
   *
   * @param int $user_id
   *   The User Id of the logged in User.
   */
  public function checkValidUserPermission($user_id) {
    // Get the Unique login field for Netbenefits SSO Login.
    $login_sso_field = $this->configFactory->get('user_field_machine_name');
    if (!empty($login_sso_field)) {
      $user_storage = $this->entityTypeManager->getStorage('user');
      $query = $user_storage->getQuery()->accessCheck(FALSE);
      $query->condition('roles', 'netbenefits_sso');
      $query->condition('uid', $user_id);
      $query->exists($login_sso_field);
      $result = $query->execute();
    }
    else {
      $result = NULL;
    }
    return $result;
  }

  /**
   * Send HTTP response.
   */
  public function sendHttpResponse($message, $code = 200) {
    return new Response($message, $code, ['content-type' => 'application/json']);
  }

  /**
   * Send HTTP Redirect response.
   */
  public function sendHttpRedirectResponse($url) {
    // Redirect to Site URL, with parameters.
    return new TrustedRedirectResponse($url);
  }

  /**
   * Send HTTP Error response.
   */
  public function sendHttpErrorResponse($error_cd = 0, $http_cd = 400) {
    $message = '<p>Sorry, you do not have access to this site. If you believe this is an error, please contact HR.</p>';
    if ($error_cd > 0) {
      $message .= '<p>Code: ' . $error_cd . '</p>';
    }
    return new Response($message, $http_cd, ['content-type' => 'text/html']);
  }

}
