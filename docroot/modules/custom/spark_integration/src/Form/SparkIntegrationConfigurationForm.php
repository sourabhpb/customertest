<?php

namespace Drupal\spark_integration\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\spark_integration\Service\CoherentSparkService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form that configures forms module settings.
 */
class SparkIntegrationConfigurationForm extends ConfigFormBase {

  const SETTINGS = 'spark_integration.settings';

  /**
   * Coherent Spark Service.
   *
   * @var \Drupal\spark_integration\Service\CoherentSparkService
   */
  protected $coherentSparkService;

  /**
   * The messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new SparkIntegrationConfigurationForm object.
   *
   * @param \Drupal\spark_integration\Service\CoherentSparkService $service
   *   The Coherent Spark Service.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   */
  public function __construct(CoherentSparkService $service, MessengerInterface $messenger, EntityTypeManagerInterface $entity_type_manager) {
    $this->coherentSparkService = $service;
    $this->messenger = $messenger;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('spark_integration.coherent_spark_service'),
      $container->get('messenger'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'spark_integration_settings';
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
    $form['spark_api_host'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Spark API Host'),
      '#description' => $this->t('Enter coherent spark API Host'),
      '#default_value' => $config->get('spark_api_host'),
      '#required' => TRUE,
    ];
    $form['spark_api_endpoint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Spark API endpoint'),
      '#description' => $this->t('Enter coherent spark API endpoint'),
      '#default_value' => $config->get('spark_api_endpoint'),
      '#required' => TRUE,
    ];
    $form['spark_tenant_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Spark Tenant Name'),
      '#description' => $this->t('Enter coherent spark Tenant name'),
      '#default_value' => $config->get('akamai_api_access_token') ?? 'fidelity',
      '#required' => TRUE,
    ];
    $form['spark_synthetic_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Spark Synthetic Key'),
      '#description' => $this->t('Enter coherent spark synthetic key'),
      '#default_value' => $config->get('spark_synthetic_key'),
      '#type' => 'password',
    ];
    $form['allowed_webform_element_types'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Allowed Webform field types'),
      '#default_value' => $config->get('allowed_webform_element_types') ?? "textfield,select,date,number,radios,checkbox,checkboxes",
      '#description' => $config->get('allowed_webform_element_types') ?? $this->t('Allowed webform field types. Please enter comma seperated values'),
    ];
    $form['spark_predefined_key_values'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Spark predefined key values'),
      '#default_value' => $config->get('spark_predefined_key_values') ?? "CurrentHover,CustomBasePCT,CustomVariablePCT,GoalHover,PlanName,SelectGoal,URL",
      '#description' => $this->t('Spark predefined key values. Please enter comma seperated values'),
    ];
    $form['spark_formatted_currency_variable_keys'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Spark formatted currency keys'),
      '#default_value' => $config->get('spark_formatted_currency_variable_keys') ?? "CurrentNumeratorBase,CurrentNumeratorMatch,CurrentNumeratorTotal,CurrentNumeratorVariable,DenominatorBaseVariable,DenominatorMatch,DenominatorTotal,GoalNumeratorBase,GoalNumeratorMatch,GoalNumeratorTotal,GoalNumeratorVariable",
      '#description' => $this->t('Spark formatted currency keys example $20000 display $20,000. Please enter comma seperated values'),
    ];
    $form['spark_formatted_date_variable_keys'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Spark formatted date keys'),
      '#default_value' => $config->get('spark_formatted_date_variable_keys') ?? "",
      '#description' => $this->t('Spark formatted date keys example 2018-07-18 display 07/18/2018. Please enter comma seperated values'),
    ];

    // Fetch all available date formats.
    $date_formats = $this->getDateFormats();

    $form['spark_date_format'] = [
      '#type' => 'select',
      '#title' => $this->t('Select a Date Format for Spark'),
      '#options' => $date_formats,
      '#empty_option' => '-- Select a Date Format --',
      '#default_value' => $config->get('spark_date_format') ?? '',
      '#description' => $this->t('Select a date format, Refer <a href="/admin/config/regional/date-time">Date and time formats</a>'),
    ];

    $form['spark_table_keys_with_percentage_values'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Spark table keys with percentage values'),
      '#default_value' => $config->get('spark_table_keys_with_percentage_values') ?? '',
      '#description' => $this->t('Spark formatted percentage keys example 1 display 100%. Please enter comma seperated values'),
    ];

    $form['spark_table_keys_with_dollar_values'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Spark table keys with dollar values'),
      '#default_value' => $config->get('spark_table_keys_with_dollar_values') ?? "RestrictedStockUnits(RSUs),PerformanceStockUnits(PSUs),StockOptions,ValueofUnvestedUnits,Total,StrikePrice,ValueofOutstandingOptions*",
      '#description' => $this->t('Example of Spark table formatted keys: 20,000 displayed as $20,000. Please enter table keys separated by commas.'),
    ];
    $form['spark_keys_with_suppression'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Spark keys for Supression'),
      '#default_value' => $config->get('spark_keys_with_suppression'),
      '#description' => $this->t('Spark keys which columns needs suppression in the table. Please enter comma seperated keys'),
    ];
    $form['spark_keys_without_percentage'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Spark keys without percentage'),
      '#default_value' => $config->get('spark_keys_without_percentage') ?? "CustomBasePCT,CustomVariablePCT",
      '#description' => $this->t('Spark keys that pass the value without percentage. Please enter comma seperated keys'),
    ];
    $form['client_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Client Name'),
      '#default_value' => $config->get('client_name') ?? "first_citizens",
      '#description' => $this->t('Enter Client Name. Add underscores if the client name has spaces.'),
    ];
    $form['webform_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Webform ID'),
      '#default_value' => $config->get('webform_id') ?? "deferral_maximizer",
      '#description' => $this->t('Enter Webform ID'),
    ];
    $form['webform_handler_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Webform Handler ID'),
      '#default_value' => $config->get('webform_handler_id') ?? "spark_integration_api_keys_match",
      '#description' => $this->t('Enter Webform Handler ID'),
    ];
    $form['spark_debug'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Debug (Log request and response)'),
      '#default_value' => $config->get('spark_debug') ?? "",
      '#description' => $this->t('Log the request and response data'),
    ];
    $form['actions']['submit']['#value'] = $this->t('Save');
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    // Get the values of the relevant fields.
    $formatted_date_keys = $form_state->getValue('spark_formatted_date_variable_keys');
    $date_format = $form_state->getValue('spark_date_format');

    // If spark_formatted_date_variable_keys has a value,
    // ensure spark_date_format is selected.
    if (!empty($formatted_date_keys) && empty($date_format)) {
      $form_state->setErrorByName('spark_date_format', $this->t('You must select a date format when "Spark formatted date keys" has a value.'));
    }
  }

  /**
   * Fetch all available date formats.
   *
   * @return array
   *   An associative array of date formats, keyed by format ID.
   */
  private function getDateFormats() {
    // Use the injected service to load the date format entities.
    $date_formats = $this->entityTypeManager
      ->getStorage('date_format')
      ->loadMultiple();

    $options = [];
    foreach ($date_formats as $format) {
      // Use the human-readable label as the option value.
      $options[$format->get('pattern')] = $format->label();
    }

    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);
    $config = $this->config('spark_integration.settings');
    $config->set('spark_api_host', $form_state->getValue('spark_api_host'));
    $config->set('spark_api_endpoint', $form_state->getValue('spark_api_endpoint'));
    $config->set('spark_tenant_name', $form_state->getValue('spark_tenant_name'));
    $config->set('allowed_webform_element_types', $form_state->getValue('allowed_webform_element_types'));
    $config->set('spark_predefined_key_values', $form_state->getValue('spark_predefined_key_values'));
    $config->set('spark_formatted_currency_variable_keys', $form_state->getValue('spark_formatted_currency_variable_keys'));
    $config->set('spark_formatted_date_variable_keys', $form_state->getValue('spark_formatted_date_variable_keys'));
    $config->set('spark_table_keys_with_percentage_values', $form_state->getValue('spark_table_keys_with_percentage_values'));
    $config->set('spark_date_format', $form_state->getValue('spark_date_format'));
    $config->set('spark_table_keys_with_dollar_values', $form_state->getValue('spark_table_keys_with_dollar_values'));
    $config->set('spark_keys_with_suppression', $form_state->getValue('spark_keys_with_suppression'));
    $config->set('spark_keys_without_percentage', $form_state->getValue('spark_keys_without_percentage'));
    $config->set('client_name', $form_state->getValue('client_name'));
    $config->set('webform_id', $form_state->getValue('webform_id'));
    $config->set('webform_handler_id', $form_state->getValue('webform_handler_id'));
    $config->set('spark_debug', $form_state->getValue('spark_debug'));

    $newkey = $form_state->getValue('spark_synthetic_key');
    // If submitted password is not equal to existing password.
    if ($newkey != '' && $newkey !== $config->get('spark_synthetic_key')) {
      $config->set('spark_synthetic_key', $newkey);
    }
    if ($this->coherentSparkService->testConnection()) {
      $this->messenger->addStatus($this->t('Spark connection was successful.'));
      $config->save();
    }
    else {
      $this->messenger->addError($this->t('Spark connection failed.'));
    }
  }

}
