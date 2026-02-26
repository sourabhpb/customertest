<?php

namespace Drupal\spark_integration\Form;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\spark_integration\Service\CoherentSparkService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form that configures forms module settings.
 */
class SparkIntegrationTokenConfigurationForm extends ConfigFormBase {

  const TOKENSETTINGS = 'spark_integration.token_settings';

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
   * Constructs a new SparkIntegrationConfigurationForm object.
   *
   * @param \Drupal\spark_integration\Service\CoherentSparkService $service
   *   The Coherent Spark Service.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   */
  public function __construct(CoherentSparkService $service, MessengerInterface $messenger, EntityFieldManagerInterface $entity_field_manager, EntityTypeManagerInterface $entity_type_manager) {
    $this->coherentSparkService = $service;
    $this->messenger = $messenger;
    $this->entityFieldManager = $entity_field_manager;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('spark_integration.coherent_spark_service'),
      $container->get('messenger'),
      $container->get('entity_field.manager'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'spark_integration_token_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      static::TOKENSETTINGS,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config(static::TOKENSETTINGS);
    $form['#tree'] = TRUE;
    $form['spark_token_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Spark token settings'),
    ];
    $form['spark_token_settings']['spark_token_enable'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable spark values as token'),
      '#default_value' => $config->get('spark_token_enable'),
    ];

    $form['spark_token_settings']['spark_token_types'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Type settings'),
      '#states' => [
        'visible' => [
          ':input[name="spark_token_settings[spark_token_enable]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $spark_token_type_options = [];
    $spark_token_type_options[''] = $this->t('- Select -');
    $spark_token_type_options['custom'] = 'Custom';
    $spark_token_type_options['reference'] = 'Reference Entity with custom';

    $form['spark_token_settings']['spark_token_types']['spark_token_type'] = [
      '#title' => $this->t('Select token type'),
      '#type' => 'select',
      '#options' => $spark_token_type_options,
      '#required' => TRUE,
      "#empty_option" => $this->t('- Select -'),
      '#default_value' => $config->get('spark_token_type'),
    ];

    $form['spark_token_settings']['spark_token_types']['map_fieldset'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Spark mapping'),
      '#prefix' => '<div id="map-fieldset-wrapper">',
      '#suffix' => '</div>',
    ];

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Reference entity settings'),
      '#states' => [
        'visible' => [
          ':input[name="spark_token_settings[spark_token_types][spark_token_type]"]' => ['value' => 'reference'],
        ],
      ],
    ];

    // Use the injected entity type manager service to get node types.
    $node_type_storage = $this->entityTypeManager->getStorage('node_type');
    $content_types = $node_type_storage->loadMultiple();
    $content_types_options = [];
    foreach ($content_types as $content_type) {
      $content_types_options[$content_type->id()] = $content_type->label();
    }

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings']['reference_spark_input_key'] = [
      '#title' => $this->t('Spark Input Key'),
      '#type' => 'textfield',
      '#default_value' => $config->get('reference_spark_input_key'),
    ];

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings']['reference_user_entity_field'] = [
      '#title' => $this->t('Select user field for mapping content'),
      '#type' => 'select',
      '#options' => $this->getFieldsForContentType('user', 'user'),
      "#empty_option" => $this->t('- Select -'),
      '#default_value' => $config->get('reference_user_entity_field'),
      '#description' => $this->t('For example: Mid as reference field between user and content entity.'),
    ];

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings']['reference_content_type'] = [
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
      '#default_value' => $config->get('reference_content_type'),
      '#description' => $this->t('After select content type entity, as admin map the spark keys and fields.'),
    ];

    // Dynamic select content type.
    $selected_content_type = $form_state->getValue(['spark_token_settings', 'spark_token_types', 'map_fieldset',
      'reference_entity_settings', 'reference_content_type',
    ])
    ? $form_state->getValue(['spark_token_settings', 'spark_token_types', 'map_fieldset',
      'reference_entity_settings', 'reference_content_type',
    ])
    : $config->get('reference_content_type');

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings']['reference_node_entity_field'] = [
      '#title' => $this->t('Select content type field for mapping user'),
      '#type' => 'select',
      '#options' => $this->getFieldsForContentType('node', $selected_content_type),
      "#empty_option" => $this->t('- Select -'),
      '#default_value' => $config->get('reference_node_entity_field'),
      '#description' => $this->t('For example: Mid as reference field between user and content entity.'),
    ];

    // Reference map filed configurations.
    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Reference Entity with Sparks keys mapping'),
      '#prefix' => '<div id="reference-map-fieldset-wrapper">',
      '#suffix' => '</div>',
      '#states' => [
        'visible' => [
          ':input[name="spark_token_settings[spark_token_types][spark_token_type]"]' => ['value' => 'reference'],
        ],
      ],
    ];

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['spark_token_types_table'] = [
      '#type' => 'table',
      '#header' => [$this->t('Spark Input Keys'), $this->t('Default value')],
      '#empty' => $this->t('There are no items yet.'),
      '#tableselect' => FALSE,
    ];

    // Gather the number of names in the form already.
    $reference_num_names = $form_state->get('reference_num_names') ? $form_state->get('reference_num_names') : $config->get('reference_length');
    // We have to ensure that there is at least one name field.
    if ($reference_num_names === NULL) {
      $reference_num_names = 1;
    }

    $form_state->set('reference_num_names', $reference_num_names);

    for ($i = 0; $i < $reference_num_names; $i++) {
      $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['spark_token_types_table'][$i]['spark_predefined_keys'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Spark Input Key'),
        '#default_value' => !empty($config->get('reference_spark_api_mapping')[$i]['spark_predefined_keys']) ? $config->get('reference_spark_api_mapping')[$i]['spark_predefined_keys'] : "",
        "#empty_option" => $this->t('- Select -'),
      ];

      $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['spark_token_types_table'][$i]['spark_predefined_mapping'] = [
        '#type' => 'select',
        '#title' => $this->t('Select the field for spark key'),
        '#options' => $this->getFieldsForContentType('node', $selected_content_type),
        '#default_value' => !empty($config->get('reference_spark_api_mapping')[$i]['spark_predefined_mapping']) ? $config->get('reference_spark_api_mapping')[$i]['spark_predefined_mapping'] : "",
        "#empty_option" => $this->t('- Select -'),
      ];
    }

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['actions'] = [
      '#type' => 'actions',
      '#weight' => 10,
    ];
    $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['actions']['reference_add_name'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add one more'),
      '#name' => 'reference_add_name',
      '#submit' => [
        'callback' => [$this, 'addOne'],
      ],
      '#ajax' => [
        'callback' => '::addmoreCallback',
        'wrapper' => 'map-fieldset-wrapper',
      ],
    ];

    // If there is more than one name, add the remove button.
    if ($reference_num_names > 1) {
      $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['actions']['reference_remove_name'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove one'),
        '#name' => 'reference_remove_name',
        '#submit' => [
          'callback' => [$this, 'removeCallback'],
        ],
        '#ajax' => [
          'callback' => '::addmoreCallback',
          'wrapper' => 'map-fieldset-wrapper',
        ],
      ];
    }

    // Custom map filed configurations.
    $form['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Custom Sparks keys mapping'),
      '#prefix' => '<div id="custom-map-fieldset-wrapper">',
      '#suffix' => '</div>',
      '#states' => [
        'visible' => [
          ':input[name="spark_token_settings[spark_token_types][spark_token_type]"]' => ['!value' => ''],
        ],
      ],
    ];

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['spark_token_types_table'] = [
      '#type' => 'table',
      '#header' => [$this->t('Spark Input Keys'), $this->t('Default value')],
      '#empty' => $this->t('There are no items yet.'),
      '#tableselect' => FALSE,
    ];

    // Gather the number of names in the form already.
    $custom_num_names = $form_state->get('custom_num_names') ? $form_state->get('custom_num_names') : $config->get('custom_length');
    // We have to ensure that there is at least one name field.
    if ($custom_num_names === NULL) {
      $custom_num_names = 1;
    }

    $form_state->set('custom_num_names', $custom_num_names);

    for ($i = 0; $i < $custom_num_names; $i++) {
      $form['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['spark_token_types_table'][$i]['spark_predefined_keys'] = [
        '#type' => 'textfield',

        '#title' => $this->t('Spark Input Key'),
        '#default_value' => !empty($config->get('custom_spark_api_mapping')[$i]['spark_predefined_keys']) ? $config->get('custom_spark_api_mapping')[$i]['spark_predefined_keys'] : "",
        "#empty_option" => $this->t('- Select -'),
      ];

      $form['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['spark_token_types_table'][$i]['spark_predefined_mapping'] = [
        '#type' => 'textfield',
        '#default_value' => !empty($config->get('custom_spark_api_mapping')[$i]['spark_predefined_mapping']) ? $config->get('custom_spark_api_mapping')[$i]['spark_predefined_mapping'] : "",
        '#title' => $this->t('Enter defult value'),
        '#description' => $this->t('Example for 0 value place 0%.'),
      ];
    }

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['actions'] = [
      '#type' => 'actions',
      '#weight' => 10,
    ];
    $form['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['actions']['custom_add_name'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add one more'),
      '#name' => 'custom_add_name',
      '#submit' => [
        'callback' => [$this, 'addOne'],
      ],
      '#ajax' => [
        'callback' => '::addmoreCallback',
        'wrapper' => 'map-fieldset-wrapper',
      ],
    ];
    // If there is more than one name, add the remove button.
    if ($custom_num_names > 1) {
      $form['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['actions']['custom_remove_name'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove one'),
        '#name' => 'custom_remove_name',
        '#submit' => [
          'callback' => [$this, 'removeCallback'],
        ],
        '#ajax' => [
          'callback' => '::addmoreCallback',
          'wrapper' => 'map-fieldset-wrapper',
        ],
      ];
    }

    $form['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['spark_response_keys_token_expose'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Spark response keys as token expose'),
      '#default_value' => $config->get('spark_response_keys_token_expose') ?? "",
      '#description' => $this->t('Blank will expose all the respons keys as token in drupal. Spark response keys that uses as token in drupal. Please enter comma seperated keys'),
      '#weight' => 11,
    ];

    $form['actions']['submit']['#value'] = $this->t('Save');

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save changes'),
      // TableSelect: Enable the built-in form validation for #tableselect for
      // this form button, so as to ensure that the bulk operations form cannot
      // be submitted without any selected items.
      '#tableselect' => TRUE,
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * Callback for both ajax-enabled buttons.
   *
   * Selects and returns the fieldset with the names in it.
   */
  public static function addmoreCallback(array &$form, FormStateInterface $form_state) {
    // Reset the values of the fields.
    return $form['spark_token_settings']['spark_token_types']['map_fieldset'];
  }

  /**
   * Submit handler for the "add-one-more" button.
   *
   * Increments the max counter and causes a rebuild.
   */
  public function addOne(array &$form, FormStateInterface $form_state) {
    if (isset($form_state->getTriggeringElement()['#name']) && $form_state->getTriggeringElement()['#name'] == 'custom_add_name') {
      $custom_name_field = $form_state->get('custom_num_names');
      $custom_add_button = $custom_name_field + 1;
      $form_state->set('custom_num_names', $custom_add_button);
    }

    if (isset($form_state->getTriggeringElement()['#name']) && $form_state->getTriggeringElement()['#name'] == 'reference_add_name') {
      $reference_name_field = $form_state->get('reference_num_names');
      $reference_add_button = $reference_name_field + 1;
      $form_state->set('reference_num_names', $reference_add_button);

    }
    // Since our buildForm() method relies on the value of 'custom_num_names' to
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
    if (isset($form_state->getTriggeringElement()['#name']) && $form_state->getTriggeringElement()['#name'] == 'custom_remove_name') {
      $custom_name_field = $form_state->get('custom_num_names');
      if ($custom_name_field > 1) {
        $custom_remove_button = $custom_name_field - 1;
        $form_state->set('custom_num_names', $custom_remove_button);
      }
    }

    if (isset($form_state->getTriggeringElement()['#name']) && $form_state->getTriggeringElement()['#name'] == 'reference_remove_name') {
      $reference_name_field = $form_state->get('reference_num_names');
      if ($reference_name_field > 1) {
        $reference_remove_button = $reference_name_field - 1;
        $form_state->set('reference_num_names', $reference_remove_button);
      }
    }
    $form_state->setRebuild();
  }

  /**
   * AJAX callback to update the fields dropdown.
   */
  public function updateFieldsDropdown(array &$form, FormStateInterface $form_state) {
    // Reset the values of the fields.
    $reference_num_names = $form_state->get('reference_num_names');
    for ($i = 0; $i < $reference_num_names; $i++) {
      $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['spark_token_types_table'][$i]['spark_predefined_keys']['#value'] = NULL;
      $form['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['spark_token_types_table'][$i]['spark_predefined_mapping']['#value'] = '';
    }
    return $form['spark_token_settings']['spark_token_types']['map_fieldset'];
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

    $config = $this->config(static::TOKENSETTINGS);
    $values = $form_state->getValues();
    $custom_length = $form_state->get('custom_num_names');
    $reference_length = $form_state->get('reference_num_names');
    $spark_token_type = $values['spark_token_settings']['spark_token_types']['spark_token_type'];
    $config->set('spark_token_enable', $values['spark_token_settings']['spark_token_enable'])
      ->set('spark_token_type', $spark_token_type)
      ->set('custom_spark_api_mapping', $values['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['spark_token_types_table'])
      ->set('spark_response_keys_token_expose', $values['spark_token_settings']['spark_token_types']['map_fieldset']['custom_map_fieldset']['spark_response_keys_token_expose'])
      ->set('custom_length', $custom_length)
      ->set('reference_spark_input_key', ($spark_token_type == 'reference') ? $values['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings']['reference_spark_input_key'] : "")
      ->set('reference_user_entity_field', ($spark_token_type == 'reference') ? $values['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings']['reference_user_entity_field'] : "")
      ->set('reference_node_entity_field', ($spark_token_type == 'reference') ? $values['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings']['reference_node_entity_field'] : "")
      ->set('reference_content_type', ($spark_token_type == 'reference') ? $values['spark_token_settings']['spark_token_types']['map_fieldset']['reference_entity_settings']['reference_content_type'] : "")
      ->set('reference_spark_api_mapping', ($spark_token_type == 'reference') ? $values['spark_token_settings']['spark_token_types']['map_fieldset']['reference_map_fieldset']['spark_token_types_table'] : "")
      ->set('reference_length', ($spark_token_type == 'reference') ? $reference_length : 1)
      ->save();
    parent::submitForm($form, $form_state);
  }

  /**
   * Get the fields for the selected content type.
   */
  protected function getFieldsForContentType($entityType, $content_type) {
    $fields = [];
    $fields_filtered = [];
    if ($content_type) {
      $fieldDefinitions = $this->entityFieldManager->getFieldDefinitions($entityType, $content_type);
      foreach ($fieldDefinitions as $field_config) {
        $fieldMachineName = $field_config->getName();
        $fieldLabel = $fieldDefinitions[$fieldMachineName]->getLabel();
        if (!empty($fieldMachineName)) {
          $fields_filtered[$fieldMachineName] = $fieldLabel;
        }
      }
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

}
