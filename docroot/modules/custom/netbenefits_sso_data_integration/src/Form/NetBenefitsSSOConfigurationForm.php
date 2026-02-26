<?php

namespace Drupal\netbenefits_sso_data_integration\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form that configures forms module settings.
 */
class NetBenefitsSSOConfigurationForm extends ConfigFormBase {

  const SETTINGS = 'netbenefits_sso_data_integration.settings';

  /**
   * Entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructor.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Create function for dependency injection.
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'netbenefits_sso_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      static::SETTINGS,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config(static::SETTINGS);
    $form["#attributes"]["autocomplete"] = "off";
    $form['netbenefits_sso_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('NetBenefits SSO Settings'),
    ];

    $form['netbenefits_sso_settings']['client_id_label'] = [
      '#markup' => $this->t('Enter Client ID (with leading zeroes). This is used for SSO URL.'),
    ];
    $form['netbenefits_sso_settings']['client_id'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('client_id'),
    ];

    $form['netbenefits_sso_settings']['plan_id_label'] = [
      '#markup' => $this->t('Enter Plan ID (with leading zeroes). This is used for SSO URL.'),
    ];
    $form['netbenefits_sso_settings']['plan_id'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('plan_id'),
    ];

    $form['netbenefits_sso_settings']['has_ous'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Does this client have OUS participants? Make sure to have a chooser page set.'),
      '#default_value' => $config->get('has_ous'),
    ];

    $form['netbenefits_sso_settings']['chooser_page_label'] = [
      '#markup' => $this->t('Relative URL for chooser page (i.e. /landing).
        Make sure this page is created as a Public Page content type.'),
    ];
    $form['netbenefits_sso_settings']['chooser_page'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('chooser_page'),
    ];

    $form['netbenefits_sso_settings']['access_denied_page_label'] = [
      '#markup' => $this->t('Relative URL for access denied page (i.e. /access-denied).
        Make sure this page is created as a Public Page content type.'),
    ];
    $form['netbenefits_sso_settings']['access_denied_page'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('access_denied_page'),
    ];

    $form['netbenefits_data_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('NetBenefits SSO Data Integration Settings'),
    ];
    $form['netbenefits_data_settings']['user_field_machine_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('The machine name of the User Login Unique field'),
      '#description' => $this->t('The field used above is the unique Netbenefits SSO field for User Login.Make sure to add the field value.'),
      '#default_value' => $config->get('user_field_machine_name'),
    ];

    $form['netbenefits_tnc_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('NetBenefits Terms and Conditions Modal Popup Settings'),
    ];

    $form['netbenefits_tnc_settings']['tnc_flag'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Modal Popup'),
      '#default_value' => $config->get('tnc_flag'),
      '#description' => $this->t('Check this box to enable the modal popup.'),
    ];

    $form['netbenefits_tnc_settings']['tnc_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Popup Title'),
      '#default_value' => $config->get('tnc_title'),
      '#description' => $this->t('Enter the title for the popup.'),
    ];

    $tnc_content = $config->get('tnc_content');
    $default_value = '';
    if (is_array($tnc_content) && isset($tnc_content['value'])) {
      $default_value = $tnc_content['value'];
    }

    $form['netbenefits_tnc_settings']['tnc_content'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Popup Content'),
      '#default_value' => $default_value,
      '#description' => $this->t('Enter the content for the popup.'),
    ];

    $form['netbenefits_tnc_settings']['tnc_checkbox'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Checkbox Content'),
      '#default_value' => $config->get('tnc_checkbox'),
      '#description' => $this->t('Enter the content for the checkbox in the popup.'),
    ];

    $form['netbenefits_tnc_settings']['tnc_submit'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Submit Label'),
      '#default_value' => $config->get('tnc_submit'),
      '#description' => $this->t('Enter the label for the submit button in the popup.'),
    ];
    $content_options = $this->getContentTypes();
    $form['netbenefits_data_settings']['content_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select Content Type'),
      '#options' => $content_options,
      '#default_value' => $config->get('content_types'),
    ];
    $form['netbenefits_sso_debug'] = [
      '#type' => 'details',
      '#title' => 'Debug',
      '#open' => TRUE,
    ];
    $form['netbenefits_sso_debug']['local_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Running on Local env?'),
      '#default_value' => $config->get('local_checkbox'),
    ];

    $form['netbenefits_sso_debug']['create_new_user_sso_login'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Create new user on the SSO Login?'),
      '#default_value' => $config->get('create_new_user_sso_login'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    if (empty($form_state->getValue('user_field_machine_name'))) {
      $form_state->setErrorByName('user_field_machine_name', $this->t('Please add the User Unique field Machine Name in the configuration.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS)
      // Set the submitted configuration setting.
      ->set('client_id', $form_state->getValue('client_id'))
      ->set('plan_id', $form_state->getValue('plan_id'))
      ->set('has_ous', $form_state->getValue('has_ous'))
      ->set('chooser_page', $form_state->getValue('chooser_page'))
      ->set('access_denied_page', $form_state->getValue('access_denied_page'))
      ->set('local_checkbox', $form_state->getValue('local_checkbox'))
      ->set('create_new_user_sso_login', $form_state->getValue('create_new_user_sso_login'))
      ->set('content_types', array_filter(($form_state->getValue('content_types'))))
      ->set('user_field_machine_name', $form_state->getValue('user_field_machine_name'))
      ->set('tnc_title', $form_state->getValue('tnc_title'))
      ->set('tnc_content', $form_state->getValue('tnc_content'))
      ->set('tnc_checkbox', $form_state->getValue('tnc_checkbox'))
      ->set('tnc_flag', $form_state->getValue('tnc_flag'))
      ->set('tnc_submit', $form_state->getValue('tnc_submit'))
      ->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Get the list of content type in the CMS.
   */
  public function getContentTypes() {
    $content_types = $this->entityTypeManager->getStorage('node_type')->loadMultiple();
    // Prepare options array for the select element.
    $options = [];
    foreach ($content_types as $content_type) {
      $options[$content_type->id()] = $content_type->label();
    }
    return $options;
  }

}
