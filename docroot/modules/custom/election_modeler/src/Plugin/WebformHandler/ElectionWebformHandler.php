<?php

namespace Drupal\election_modeler\Plugin\WebformHandler;

use Drupal\webform\entity\WebformSubmission;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Webform submission settings handler.
 *
 * @WebformHandler(
 *   id = "election_modeler_submission_time_update",
 *   label = @Translation("Election modeler"),
 *   category = @Translation("Custom"),
 *   description = @Translation("Election modeler submission time capture."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_UNLIMITED,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 *   submission = \Drupal\webform\Plugin\WebformHandlerInterface::SUBMISSION_OPTIONAL,
 * )
 */
class ElectionWebformHandler extends WebformHandlerBase {
  /**
   * The config factory interface.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Coherent Spark Service.
   *
   * @var \Drupal\Core\Datetime\DateFormatter
   */
  protected $dateFormatterService;

  /**
   * Webform field machine name of current election capture time.
   *
   * Used for configurable machine name.
   *
   * @var array
   */
  protected $currentElectionCaptureTime;

  /**
   * Webform field machine name of previous election capture time.
   *
   * Used for configurable machine name.
   *
   * @var array
   */
  protected $previousElectionCaptureTime;

  /**
   * Webform field machine name of submission id field name as sid.
   *
   * Used for configurable machine name.
   *
   * @var array
   */
  protected $previousSubmissionId;

  /**
   * Creates an instance of the plugin.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The container to pull out services used in the plugin.
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->configFactory = $container->get('config.factory');
    $instance->dateFormatterService = $container->get('date.formatter');
    $config = $instance->configFactory->get('election_modeler.settings');
    $instance->currentElectionCaptureTime = $config->get('current_election_capture_time') ? $config->get('current_election_capture_time') : '';
    $instance->previousElectionCaptureTime = $config->get('previous_election_capture_time') ? $config->get('previous_election_capture_time') : '';
    $instance->previousSubmissionId = $config->get('previous_submission_id') ? $config->get('previous_submission_id') : '';
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(WebformSubmissionInterface $webform_submission) {
    // Submission timestamp.
    $submissionTime = $webform_submission->getCompletedTime();
    // Formated date and time.
    $dataSubmissionTimeFormated = $this->dateFormatterService->format($submissionTime, 'custom', 'Y-m-d\TH:i:s\+\0\0\0\0');

    // Update the submission on the fly before save.
    $data = $webform_submission->getData();
    if (!empty($this->currentElectionCaptureTime)) {
      // Configured in config form refer form field
      // "current_election_capture_time".
      $data[$this->currentElectionCaptureTime] = $dataSubmissionTimeFormated;
    }
    if (!empty($this->previousElectionCaptureTime)) {
      // Configured in config form refer form field
      // "previous_election_capture_time".
      $data[$this->previousElectionCaptureTime] = $dataSubmissionTimeFormated;
    }

    // Set the update values.
    $webform_submission->setData($data);
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(WebformSubmissionInterface $webform_submission, $update = TRUE) {
    if (!empty($this->previousSubmissionId)) {
      $sid = $webform_submission->id();
      $webform_submission = WebformSubmission::load($sid);
      // Configured in config form refer form field "previous_submission_id".
      $webform_submission->setElementData($this->previousSubmissionId, $sid);
      // Resave the webform submission without trigger any hooks or handlers.
      $webform_submission->resave();
    }
  }

}
