<?php

namespace Drupal\common_services\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form that configures NetBenefits SSO settings.
 */
class CommonServicesForm extends ConfigFormBase {
  use StringTranslationTrait;

  const SETTINGS_PARENT = 'common_services.settings';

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
   * The config factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a CommonServicesForm object.
   *
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory service.
   */
  public function __construct(EntityFieldManagerInterface $entity_field_manager, EntityTypeManagerInterface $entity_type_manager, ConfigFactoryInterface $config_factory) {
    $this->entityFieldManager = $entity_field_manager;
    $this->entityTypeManager = $entity_type_manager;
    $this->configFactory = $config_factory;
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
      $container->get('entity_type.manager'),
      $container->get('config.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'common_services_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      static::SETTINGS_PARENT,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config(static::SETTINGS_PARENT);
    $form["#attributes"]["autocomplete"] = "off";

    // Use the injected entity type manager service to get node types.
    $node_type_storage = $this->entityTypeManager->getStorage('node_type');
    $content_types = $node_type_storage->loadMultiple();
    $content_types_options = [];
    foreach ($content_types as $content_type) {
      $content_types_options[$content_type->id()] = $content_type->label();
    }

    $form['common_services_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Common Services Settings'),
    ];

    $form['common_services_settings']['content_type'] = [
      '#title' => $this->t('Select content type'),
      '#type' => 'select',
      '#options' => $content_types_options,
      '#required' => TRUE,
      '#ajax' => [
        'callback' => '::updateFieldsDropdown',
        'wrapper' => 'map-fieldset-wrapper',
        'method' => 'replace',
        'effect' => 'fade',
      ],
      "#empty_option" => $this->t('- Select -'),
      '#default_value' => $config->get('content_type'),
    ];

    $form['common_services_settings']['debug'] = [
      '#type' => 'checkboxes',
      '#options' => [1 => $this->t('Enable Debugging')],
      '#default_value' => $config->get('debug') ?? [],
    ];
    $form['#tree'] = TRUE;

    $num_names = $form_state->get('num_names') ? $form_state->get('num_names') : $config->get('length');
    if ($num_names === NULL) {
      $num_names = 1;
    }
    $form_state->set('num_names', $num_names);

    $form['map_fieldset'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Map Fields with API'),
      '#prefix' => '<div id="map-fieldset-wrapper">',
      '#suffix' => '</div>',
    ];

    $selected_content_type = $form_state->getValue(['common_services_settings', 'content_type'])
      ? $form_state->getValue(['common_services_settings', 'content_type'])
      : $config->get('content_type');

    for ($i = 0; $i < $num_names; $i++) {
      $form['map_fieldset'][$i] = [
        '#type' => 'container',
        '#attributes' => ['style' => 'display: flex; align-items: center; gap: 10px;'],
      ];

      $form['map_fieldset'][$i]['fields'] = [
        '#type' => 'select',
        '#title' => $i == 0 ? $this->t('Select the field for Title') : $this->t('Select the field'),
        '#required' => TRUE,
        '#options' => $this->getFieldsForContentType($selected_content_type),
        '#default_value' => $config->get('api_mapping') ? $config->get('api_mapping')[$i]['fields'] : '',
        "#empty_option" => $this->t('- Select -'),
      ];

      $form['map_fieldset'][$i]['api'] = [
        '#type' => 'textfield',
        '#required' => TRUE,
        '#default_value' => $config->get('api_mapping') ? $config->get('api_mapping')[$i]['api'] : '',
        '#title' => $i == 0 ? $this->t('Select the mapping API for Title') : $this->t('Select the mapping API key for field'),
      ];
    }

    $form['map_fieldset']['actions'] = [
      '#type' => 'actions',
    ];
    $form['map_fieldset']['actions']['add_name'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add one more'),
      '#submit' => ['::addOne'],
      '#ajax' => [
        'callback' => '::addmoreCallback',
        'wrapper' => 'map-fieldset-wrapper',
      ],
    ];
    if ($num_names > 1) {
      $form['map_fieldset']['actions']['remove_name'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove one'),
        '#submit' => ['::removeCallback'],
        '#ajax' => [
          'callback' => '::addmoreCallback',
          'wrapper' => 'map-fieldset-wrapper',
        ],
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * AJAX callback to update the fields dropdown.
   */
  public function updateFieldsDropdown(array &$form, FormStateInterface $form_state) {
    // Reset the values of the fields.
    $num_names = $form_state->get('num_names');
    for ($i = 0; $i < $num_names; $i++) {
      $form['map_fieldset'][$i]['fields']['#value'] = NULL;
      $form['map_fieldset'][$i]['api']['#value'] = '';
    }
    return $form['map_fieldset'];
  }

  /**
   * Callback for both ajax-enabled buttons.
   *
   * Selects and returns the fieldset with the names in it.
   */
  public function addmoreCallback(array &$form, FormStateInterface $form_state) {
    return $form['map_fieldset'];
  }

  /**
   * Submit handler for the "add-one-more" button.
   *
   * Increments the max counter and causes a rebuild.
   */
  public function addOne(array &$form, FormStateInterface $form_state) {
    $name_field = $form_state->get('num_names');
    $add_button = $name_field + 1;
    $form_state->set('num_names', $add_button);
    // Since our buildForm() method relies on the value of 'num_names' to
    // generate 'name' form elements, we have to tell the form to rebuild. If we
    // don't do this, the form builder will not call buildForm().
    $form_state->setRebuild();
  }

  /**
   * Submit handler for the "remove one" button.
   *
   * Decrements the max counter and causes a form rebuild.
   */
  public function removeCallback(array &$form, FormStateInterface $form_state) {
    $name_field = $form_state->get('num_names');
    if ($name_field > 1) {
      $remove_button = $name_field - 1;
      $form_state->set('num_names', $remove_button);
    }
    // Since our buildForm() method relies on the value of 'num_names' to
    // generate 'name' form elements, we have to tell the form to rebuild. If we
    // don't do this, the form builder will not call buildForm().
    $form_state->setRebuild();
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
    $api_mapping = $form_state->getValue('map_fieldset');
    $length = $form_state->get('num_names');
    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS_PARENT)
      // Set the submitted configuration setting.
      ->set('content_type', $form_state->getValue(['common_services_settings', 'content_type']))
      ->set('debug', $form_state->getValue(['common_services_settings', 'debug']))
      ->set('api_mapping', $api_mapping)
      ->set('length', $length)
      ->save();
    parent::submitForm($form, $form_state);
  }

}
