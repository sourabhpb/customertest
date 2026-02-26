<?php

namespace Drupal\election_modeler\Form;

use Drupal\Core\Asset\LibraryDiscoveryInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure election modeler settings for this site.
 */
class ElectionModelerConfigForm extends ConfigFormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The library discovery service.
   *
   * @var \Drupal\Core\Asset\LibraryDiscoveryInterface
   */
  protected $libraryDiscovery;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a new ElectionModelerConfigForm object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Asset\LibraryDiscoveryInterface $library_discovery
   *   The library discovery service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    LibraryDiscoveryInterface $library_discovery,
    ConfigFactoryInterface $config_factory,
  ) {
    parent::__construct($config_factory);
    $this->entityTypeManager = $entity_type_manager;
    $this->libraryDiscovery = $library_discovery;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('library.discovery'),
      $container->get('config.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['election_modeler.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'election_modeler_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('election_modeler.settings');
    $system_timezone = $this->configFactory->get('system.date')->get('timezone.default');

    $form['client_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Client Name'),
      '#default_value' => $config->get('client_name'),
    ];

    // Add the webform selection field.
    $webform_options = $this->getWebformOptions();
    $form['webform_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Webform Settings'),
    ];
    $form['webform_settings']['selected_webform'] = [
      '#type' => 'select',
      '#title' => $this->t('Select Webform'),
      '#options' => $webform_options,
      '#default_value' => $config->get('selected_webform'),
      '#description' => $this->t('Select the webform to be used for the election.'),
      '#required' => TRUE,
    ];

    $form['webform_settings']['current_election_capture_time'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Current capture time field machine name'),
      '#default_value' => $config->get('current_election_capture_time'),
      '#description' => $this->t('Webform field machine name of current election capture time.'),
      '#required' => TRUE,
    ];

    $form['webform_settings']['previous_election_capture_time'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Previous submission time field machine name'),
      '#default_value' => $config->get('previous_election_capture_time'),
      '#description' => $this->t('Webform field machine name of previous election capture time.'),
      '#required' => TRUE,
    ];

    $form['webform_settings']['previous_submission_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Previous submission id field machine name'),
      '#default_value' => $config->get('previous_submission_id'),
      '#description' => $this->t('Webform field machine name of submission id field name as sid.'),
      '#required' => TRUE,
    ];

    $form['window_open_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Window Open Date'),
      '#default_value' => $config->get('window_open_date') ? DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $config->get('window_open_date')) : NULL,
      '#description' => $this->t('Set the date and time when the election window opens. This field uses the system timezone (@timezone).', ['@timezone' => $system_timezone]),
    ];

    $form['window_close_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Window Close Date'),
      '#default_value' => $config->get('window_close_date') ? DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $config->get('window_close_date'), new \DateTimeZone($system_timezone)) : NULL,
      '#description' => $this->t('Set the date and time when the election window opens. This field uses the system timezone (@timezone).', ['@timezone' => $system_timezone]),
    ];

    $form['open_message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Message When Window Opens'),
      '#default_value' => $config->get('open_message'),
    ];

    $form['close_message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Message When Window Closes'),
      '#default_value' => $config->get('close_message'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('election_modeler.settings');
    $system_timezone = $this->configFactory->get('system.date')->get('timezone.default');

    $window_open_date = $form_state->getValue('window_open_date')->setTimezone(new \DateTimeZone($system_timezone))->format('Y-m-d\TH:i:s');
    $window_close_date = $form_state->getValue('window_close_date')->setTimezone(new \DateTimeZone($system_timezone))->format('Y-m-d\TH:i:s');
    $open_message = $form_state->getValue('open_message');
    $close_message = $form_state->getValue('close_message');
    $selected_webform_id = $form_state->getValue('selected_webform');

    $current_election_capture_time = $form_state->getValue('current_election_capture_time');
    $previous_election_capture_time = $form_state->getValue('previous_election_capture_time');
    $previous_submission_id = $form_state->getValue('previous_submission_id');

    // Fetch the selected webform entity.
    $webform = $this->entityTypeManager->getStorage('webform')->load($selected_webform_id);

    if ($webform) {
      // Set the webform's open and close dates.
      $webform->set('open', $window_open_date);
      $webform->set('close', $window_close_date);

      // Check if the close date is in the past.
      $current_date = new \DateTime('now', new \DateTimeZone($system_timezone));
      $close_date = new \DateTime($window_close_date, new \DateTimeZone($system_timezone));

      if ($current_date > $close_date) {
        // If close date is in the past, set status to 'closed'.
        $webform->set('status', 'closed');
        $status_message = $this->t('The webform has been closed as the close date is in the past.');
      }
      else {
        // Otherwise, set status to 'scheduled'.
        $webform->set('status', 'scheduled');
        $status_message = $this->t('The webform has been scheduled and will be available from @open_date to @close_date.', [
          '@open_date' => $window_open_date,
          '@close_date' => $window_close_date,
        ]);
      }

      // Enable scheduling for the webform.
      $webform->set('schedule', TRUE);

      // Set custom open and close messages.
      $settings = $webform->getSettings();
      $settings['form_open_message'] = $open_message;
      $settings['form_close_message'] = $close_message;
      $webform->setSettings($settings);

      $webform->save();

      // Retrieve the field information from the selected webform.
      $webform_fields = $webform->getElementsDecoded();

      // Set data values.
      $data_values = [
        'window_open_date' => $window_open_date,
        'window_close_date' => $window_close_date,
        'webform_status' => $webform->get('status'),
        'webform_fields' => $webform_fields,
        'open_message' => $open_message,
        'close_message' => $close_message,
      ];

      // Save this information in the configuration.
      $config
        ->set('window_open_date', $window_open_date)
        ->set('window_close_date', $window_close_date)
        ->set('open_message', $open_message)
        ->set('close_message', $close_message)
        ->set('client_name', $form_state->getValue('client_name'))
        ->set('selected_webform', $selected_webform_id)
        ->set('current_election_capture_time', $current_election_capture_time)
        ->set('previous_election_capture_time', $previous_election_capture_time)
        ->set('previous_submission_id', $previous_submission_id)
        ->set('data_values', $data_values)
        ->save();

      $this->messenger()->addStatus($status_message);
      if ($webform->get('status') === 'closed') {
        $this->messenger()->addWarning($this->t('Custom open and close messages have been set, but the webform is currently closed.'));
      }
      else {
        $this->messenger()->addStatus($this->t('Custom open and close messages have been set.'));
      }
    }

    parent::submitForm($form, $form_state);
  }

  /**
   * Get available webforms as options.
   *
   * @return array
   *   An array of webform options.
   */
  protected function getWebformOptions(): array {
    $webform_storage = $this->entityTypeManager->getStorage('webform');
    $webforms = $webform_storage->loadMultiple();

    $options = [];
    foreach ($webforms as $webform) {
      $options[$webform->id()] = $webform->label();
    }

    return $options;
  }

  /**
   * Form Validation.
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $client_name = $form_state->getValue('client_name');
    $library_name = strtolower(str_replace(' ', '_', $client_name));

    if (!$this->libraryDiscovery->getLibraryByName('election_modeler', $library_name)) {
      $form_state->setErrorByName('client_name', $this->t('No library found for client "@client". Please ensure a corresponding library is defined.', ['@client' => $client_name]));
    }
  }

}
