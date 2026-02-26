<?php

namespace Drupal\employee_id_authentication\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Configure Employee ID Authentication settings for this site.
 */
class EmployeeIDAuthenticationForm extends ConfigFormBase {
  /**
   * The entity field manager.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * The Config Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs an Employee ID Authentication Form object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The factory for configuration objects.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entityTypeManager.
   */
  public function __construct(ConfigFactoryInterface $configFactory, EntityTypeManagerInterface $entityTypeManager) {
    parent::__construct($configFactory);
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'employee_id_auth_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['employee_id_auth_form'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);
    $employeeIDPathConfigFrom = $this->configFactory->get('employee_id_paths.settings');
    $form['employee_id'] = [
      '#type' => 'password',
      '#title' => $employeeIDPathConfigFrom->get('employee_id_login_Input_element_label'),
      '#placeholder' => $employeeIDPathConfigFrom->get('employee_id_login_Input_placeholder'),
    ];
    $form['actions']['submit']['#value'] = $employeeIDPathConfigFrom->get('employee_id_login_Input_element_submit_button_label');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $employee_id = $form_state->getValue('employee_id');
    $query = $this->entityTypeManager->getStorage('node')->getQuery()
      ->condition('type', 'authentication')
      ->condition('field_employee_id', $employee_id);
    $nids = $query->execute();
    if (!count($nids) >= 1) {
      $form_state->setErrorByName('employee_id_auth', $this->t('Given Employee ID is Invalid, Please Enter Valid Employee ID.'));
      $employeeIDAccessDenied = $this->configFactory->get('employee_id_paths.settings');
      $employeeIDAccessDeniedPath = $employeeIDAccessDenied->get('employee_id_login_access_denied');
      $res = new RedirectResponse($employeeIDAccessDeniedPath);
      $res->send();
      return;
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {

    $hash = hash("sha256", rand());
    setrawcookie('Drupal.visitor.employee_id_access', rawurlencode($hash), 0, "/");
    $intial_user_request = $_SESSION['initial_user_request'];
    $url = Url::fromUserInput($intial_user_request);
    $_SESSION[$hash] = TRUE;
    $form_state->setRedirectUrl($url);
    unset($_SESSION['initial_user_request']);
  }

}
