<?php

namespace Drupal\client_utilities\Form;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form that configures forms module settings.
 */
class ClientUtilitiesConfigForm extends ConfigFormBase {

  const SETTINGS = 'client_utilities.settings';

  /**
   * Entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The entity field manager service.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * Constructs a ClientUtilitiesForm object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager service.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, EntityFieldManagerInterface $entity_field_manager) {
    $this->entityTypeManager = $entity_type_manager;
    $this->entityFieldManager = $entity_field_manager;
  }

  /**
   * Create function for dependency injection.
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('entity_field.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'client_utilities_settings';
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
    $form['client_utilities_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Client Utilities Settings'),
    ];

    $form['client_utilities_settings']['content_type'] = [
      '#title' => $this->t('Select content type'),
      '#type' => 'select',
      '#options' => $content_types_options,
      '#ajax' => [
        'callback' => '::updateFieldsDropdown',
        'wrapper' => 'map-fieldset-wrapper',
        'method' => 'replace',
        'effect' => 'fade',
      ],
      "#empty_option" => $this->t('- Select -'),
      '#default_value' => $config->get('content_type'),
    ];
    $form['#tree'] = TRUE;
    $form['map_fieldset'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Select Fields for client URL and E-Review Number'),
      '#prefix' => '<div id="map-fieldset-wrapper">',
      '#suffix' => '</div>',
    ];

    $selected_content_type = $form_state->getValue(['client_utilities_settings', 'content_type'])
      ? $form_state->getValue(['client_utilities_settings', 'content_type'])
      : $config->get('content_type');

    $form['map_fieldset']['field_client_url'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the field for Client Url'),
      '#options' => $this->getFieldsForContentType($selected_content_type),
      '#default_value' => $config->get('field_client_url') ? $config->get('field_client_url') : '',
      "#empty_option" => $this->t('- Select -'),
    ];

    $form['map_fieldset']['field_ereview_number'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the field for E-Review Number'),
      '#options' => $this->getFieldsForContentType($selected_content_type),
      '#default_value' => $config->get('field_ereview_number') ? $config->get('field_ereview_number') : '',
      "#empty_option" => $this->t('- Select -'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * AJAX callback to update the fields dropdown.
   */
  public function updateFieldsDropdown(array &$form, FormStateInterface $form_state) {
    // Reset the values of the fields.
    $form['map_fieldset']['field_client_url']['#value'] = NULL;
    $form['map_fieldset']['field_ereview_number']['#value'] = NULL;
    return $form['map_fieldset'];
  }

  /**
   * Get the fields for the selected content type.
   */
  protected function getFieldsForContentType($content_type) {
    $fields = [];
    $fields_filtered = [];
    if ($content_type) {
      $field_configs = $this->entityFieldManager->getFieldDefinitions('node', $content_type);
      foreach ($field_configs as $field_config) {
        $fields[$field_config->getName()] = $field_config->getLabel();
      }
      $fields_filtered['title'] = $fields['title'];
    }
    // Filter required fields from list of fields.
    $flag = 0;
    foreach ($fields as $key => $value) {
      if ($key == 'path') {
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

  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS)
      // Set the submitted configuration setting.
      ->set('content_type', $form_state->getValue(['client_utilities_settings', 'content_type']))
      ->set('field_client_url', $form_state->getValue(['map_fieldset', 'field_client_url']))
      ->set('field_ereview_number', $form_state->getValue(['map_fieldset', 'field_ereview_number']))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
