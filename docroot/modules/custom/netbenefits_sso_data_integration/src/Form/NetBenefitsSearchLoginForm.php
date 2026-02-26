<?php

namespace Drupal\netbenefits_sso_data_integration\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\netbenefits_sso_data_integration\Service\NetbenefitsSystemService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * NetBenefitsLocalLoginForm for SSO Login Search for Development and Testing.
 */
class NetBenefitsSearchLoginForm extends FormBase {

  /**
   * A logger instance.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerChannelFactory;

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
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * Constructor.
   */
  public function __construct(LoggerChannelFactoryInterface $loggerChannelFactory, NetbenefitsSystemService $ssoLoginServiceObject, EntityTypeManagerInterface $entity_type_manager, ConfigFactoryInterface $config_factory, AccountInterface $current_user) {
    $this->loggerChannel = $loggerChannelFactory->get('netbenefits_sso_data_integration');
    $this->ssoLoginService = $ssoLoginServiceObject;
    $this->entityTypeManager = $entity_type_manager;
    $this->configFactory = $config_factory->get('netbenefits_sso_data_integration.settings');
    $this->currentUser = $current_user;
  }

  /**
   * Create function for dependency injection.
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('logger.factory'),
      $container->get('netbenefits_sso_data_integration.sso_helper_service'),
      $container->get('entity_type.manager'),
      $container->get('config.factory'),
      $container->get('current_user'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'netbenefits_sso_search_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    // The User only has access to the form when in Development mode.
    // Get the value of the development mode flag from configuration form.
    if (!$this->configFactory->get('local_checkbox')) {
      // Get the Admin Setting Form Url.
      $config_url = Url::fromRoute('netbenefits_sso_data_integration.configuration')->toString();

      $form['user_login_field_heading'] = [
        '#type' => 'markup',
        '#markup' => $this->t('Please Enable the Development Mode to access the Search Form.Click <a href="@url"> here </a> to configure.', ['@url' => $config_url]),
      ];
      return $form;
    }

    $form['user_login_field_heading'] = [
      '#type' => 'markup',
      '#markup' => $this->t('<h5>Please Enter the Following Data to Login</h5>'),
    ];

    $form['user_login_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('MID'),
      '#description' => $this->t('Input the MID value for user login for Local development.'),
      '#required' => FALSE,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Search'),
    ];

    // Default submit Button.
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Validate the user in system for provided SSO Login ID.
    if (!empty($form_state->getValue('user_login_field'))) {
      $login_sso_value = $form_state->getValue('user_login_field');
      $login_sso_field = $this->configFactory->get('user_field_machine_name');
      $user_id = $this->ssoLoginService->getUserBySsoField($login_sso_field, $login_sso_value);
      if (!$user_id) {
        $form_state->setErrorByName('user_login_field', $this->t('Please enter a valid MID for Login'));
        $this->loggerChannel->error('Unable to login user with SSO.Invalid User Login: ' . $user_id);
      }
    }
    if (empty($form_state->getValue('user_login_field'))) {
      $form_state->setErrorByName('user_login_field', $this->t('Please enter the Login field value.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {

    // Required field for the SSO Local Development Login.
    $login_sso_value = $form_state->getValue('user_login_field');
    $user_sso_field = $this->configFactory->get('user_field_machine_name');
    if (!empty($login_sso_value)) {

      // Login the user in the Drupal system when the MID exists.
      $user_id = $this->ssoLoginService->getUserBySsoField($user_sso_field, $login_sso_value);
      if ($user_id) {
        $user_id = array_values($user_id)[0];

        // @todo Add the logout if the user session is existing for the drupal.
        // Issue of the https://www.drupal.org/project/drupal/issues/3255711
        $user = $this->entityTypeManager->getStorage('user')->load($user_id);
        if ($user) {
          // The system will bypass the check for the agent NetBenefits SSO.
          $this->loggerChannel->info('User with Participation ID ' . $user_id . 'Logged into the CMS system.');
          $this->ssoLoginService->userSsoFieldLogin($user);
        }
      }
    }
    else {
      // Log the error when empty value is passed for the login SSO field.
      $this->loggerChannel->error('Empty required field for SSO Search Login.');
    }
  }

}
