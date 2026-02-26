<?php

namespace Drupal\netbenefits_sso\Form;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form that configures NetBenefits SSO settings.
 */
class NetBenefitsSSOConfigurationForm extends ConfigFormBase {
  use StringTranslationTrait;

  const SETTINGS = 'netbenefits_sso.settings';

  /**
   * The entity field manager service.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a NetBenefitsSSOConfigurationForm object.
   *
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   */
  public function __construct(EntityFieldManagerInterface $entity_field_manager, EntityTypeManagerInterface $entity_type_manager) {
    $this->entityFieldManager = $entity_field_manager;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Creates an instance of this class.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The service container.
   *
   * @return static
   *   A static instance of this class.
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_field.manager'),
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

    // Use the injected entity type manager service to get node types.
    $node_type_storage = $this->entityTypeManager->getStorage('node_type');
    $content_types = $node_type_storage->loadMultiple();
    $content_types_options = [];
    foreach ($content_types as $content_type) {
      $content_types_options[$content_type->id()] = $content_type->label();
    }

    $form['netbenefits_sso_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('NetBenefits SSO Settings'),
    ];

    $form['netbenefits_sso_settings']['client_id_label'] = [
      '#markup' => $this->t('Enter Client ID (with leading zeroes). This is used for SSO URL.'),
    ];
    $form['netbenefits_sso_settings']['client_id'] = [
      '#type' => 'textfield',
      '#default_value' => $config->get('client_id'),
    ];
    $form['netbenefits_sso_settings']['client_id_auth'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable this checkbox for Client ID authentication.'),
      '#default_value' => $config->get('client_id_auth'),
    ];

    $form['netbenefits_sso_settings']['plan_id_label'] = [
      '#markup' => $this->t('Enter Plan ID (with leading zeroes). This is used for SSO URL.'),
    ];
    $form['netbenefits_sso_settings']['plan_id'] = [
      '#type' => 'textfield',
      '#default_value' => $config->get('plan_id'),
    ];

    $form['netbenefits_sso_settings']['has_ous'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Does this client have OUS participants? Make sure to have a chooser page set.'),
      '#default_value' => $config->get('has_ous'),
    ];

    $form['netbenefits_sso_settings']['chooser_page_label'] = [
      '#markup' => $this->t('Relative URL for chooser page (i.e. /landing). Make sure this page is created as a Public Page content type.'),
    ];
    $form['netbenefits_sso_settings']['chooser_page'] = [
      '#type' => 'textfield',
      '#default_value' => $config->get('chooser_page'),
    ];

    $form['netbenefits_sso_settings']['access_denied_page_label'] = [
      '#markup' => $this->t('Relative URL for access denied page (i.e. /access-denied). Make sure this page is created as a Public Page content type.'),
    ];
    $form['netbenefits_sso_settings']['access_denied_page'] = [
      '#type' => 'textfield',
      '#default_value' => $config->get('access_denied_page'),
    ];

    $form['netbenefits_sso_debug'] = [
      '#type' => 'details',
      '#title' => $this->t('Debug'),
      '#open' => TRUE,
    ];
    $form['netbenefits_sso_debug']['debug_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display debug messages?'),
      '#default_value' => $config->get('debug_checkbox'),
    ];
    $form['netbenefits_sso_debug']['local_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Running on Local env?'),
      '#default_value' => $config->get('local_checkbox'),
    ];
    $form['netbenefits_sso_debug']['allow_session_test'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Allow forced session testing?'),
      '#default_value' => $config->get('allow_session_test'),
    ];
    $form['netbenefits_sso_debug']['test_token'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Enter test token'),
      '#default_value' => $config->get('test_token'),
      '#maxlength' => 400,
    ];

    $form['multisite_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Select this Checkbox for Multisite'),
      '#default_value' => $config->get('multisite_checkbox'),
    ];

    $form['netbenefits_sso_multisite_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('NetBenefits SSO - Multi Site Settings'),
      '#states' => [
        'visible' => [
          ':input[name="multisite_checkbox"]' => [
            'checked' => TRUE,
          ],
        ],
      ],
    ];

    $form['netbenefits_sso_multisite_settings']['fields'] = [
      '#type' => 'fieldset',
      '#prefix' => '<div id="wrapper-dropdown">',
      '#suffix' => '</div>',
      '#weight' => 2,
    ];

    $form['isAjax'] = [
      '#type' => 'hidden',
      '#default_value' => 0,
    ];

    $form['netbenefits_sso_multisite_settings']['content_type'] = [
      '#title' => $this->t('Select content type'),
      '#type' => 'select',
      '#options' => $content_types_options,
      '#ajax' => [
        'callback' => '::updateFieldsDropdown',
        'wrapper' => 'wrapper-dropdown',
        'method' => 'replace',
        'effect' => 'fade',
      ],
      "#empty_option" => $this->t('- Select -'),
      '#default_value' => $config->get('content_type'),
    ];

    $selected_content_type = $form_state->hasValue('content_type')
      ? $form_state->getValue('content_type')
      : $config->get('content_type');

    // Fields dropdown.
    $form['netbenefits_sso_multisite_settings']['fields']['multi_client_url'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the field for Client URL'),
      '#options' => $this->getFieldsForContentType($selected_content_type),
      '#default_value' => $config->get('multi_client_url'),
      "#empty_option" => $this->t('- Select -'),
    ];

    $form['netbenefits_sso_multisite_settings']['fields']['multi_client_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the field for Client ID'),
      '#options' => $this->getFieldsForContentType($selected_content_type),
      '#default_value' => $config->get('multi_client_id'),
      "#empty_option" => $this->t('- Select -'),
    ];

    $form['netbenefits_sso_multisite_settings']['fields']['multi_plan_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the field for Plan ID'),
      '#options' => $this->getFieldsForContentType($selected_content_type),
      '#default_value' => $config->get('multi_plan_id'),
      "#empty_option" => $this->t('- Select -'),
    ];

    $form['netbenefits_sso_multisite_settings']['fields']['disable_sso'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the field for disabling SSO'),
      '#options' => $this->getFieldsForContentType($selected_content_type),
      '#default_value' => $config->get('disable_sso'),
      "#empty_option" => $this->t('- Select -'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * AJAX callback to update the fields dropdown.
   */
  public function updateFieldsDropdown(array &$form, FormStateInterface $form_state) {
    return $form['netbenefits_sso_multisite_settings']['fields'];
  }

  /**
   * Get the fields for the selected content type.
   */
  protected function getFieldsForContentType($content_type) {
    $fields = [];

    if ($content_type) {
      $field_configs = $this->entityFieldManager->getFieldDefinitions('node', $content_type);
      foreach ($field_configs as $field_config) {
        $fields[$field_config->getName()] = $field_config->getLabel();
      }
    }

    // Filter required fields from list of fields.
    $fields_filtered = [];
    $flag = 0;
    foreach ($fields as $key => $value) {
      if ($key == 'menu_link') {
        $flag = 1;
        continue;
      }
      if ($flag == 1) {
        $fields_filtered[$key] = $key;
      }
    }

    return $fields_filtered;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Check if the 'multisite_checkbox' field is checked (i.e., equals 1).
    if ($form_state->getValue('multisite_checkbox') == 1) {
      if (empty($form_state->getValue('content_type'))) {
        $form_state->setErrorByName('content_type', $this->t('Please select a value'));
      }
      if (empty($form_state->getValue('multi_client_url'))) {
        $form_state->setErrorByName('multi_client_url', $this->t('Please select a value'));
      }
      if (empty($form_state->getValue('multi_client_id'))) {
        $form_state->setErrorByName('multi_client_id', $this->t('Please select a value'));
      }
      if (empty($form_state->getValue('multi_plan_id'))) {
        $form_state->setErrorByName('multi_plan_id', $this->t('Please select a value'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Check if the 'multisite_checkbox' field is unchecked (i.e., equals 0).
    if ($form_state->getValue('multisite_checkbox') == 0) {
      // Set the fields to empty values.
      $form_state->setValue('content_type', '');
      $form_state->setValue('multi_client_url', '');
      $form_state->setValue('multi_client_id', '');
      $form_state->setValue('multi_plan_id', '');
      $form_state->setValue('disable_sso', '');
    }
    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS)
      // Set the submitted configuration setting.
      ->set('client_id', $form_state->getValue('client_id'))
      ->set('plan_id', $form_state->getValue('plan_id'))
      ->set('has_ous', $form_state->getValue('has_ous'))
      ->set('client_id_auth', $form_state->getValue('client_id_auth'))
      ->set('chooser_page', $form_state->getValue('chooser_page'))
      ->set('access_denied_page', $form_state->getValue('access_denied_page'))
      ->set('debug_checkbox', $form_state->getValue('debug_checkbox'))
      ->set('local_checkbox', $form_state->getValue('local_checkbox'))
      ->set('allow_session_test', $form_state->getValue('allow_session_test'))
      ->set('test_token', $form_state->getValue('test_token'))
      ->set('multisite_checkbox', $form_state->getValue('multisite_checkbox'))
      ->set('content_type', $form_state->getValue('content_type'))
      ->set('multi_client_url', $form_state->getValue('multi_client_url'))
      ->set('multi_client_id', $form_state->getValue('multi_client_id'))
      ->set('multi_plan_id', $form_state->getValue('multi_plan_id'))
      ->set('disable_sso', $form_state->getValue('disable_sso'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
