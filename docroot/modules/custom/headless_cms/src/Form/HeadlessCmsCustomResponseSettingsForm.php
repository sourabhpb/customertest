<?php

namespace Drupal\headless_cms\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure.
 */
class HeadlessCmsCustomResponseSettingsForm extends ConfigFormBase {

  /**
   * A logger instance.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerChannelFactory;

  /**
   * An entity type manager instance.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Create function for dependency injection.
   */
  public static function create(ContainerInterface $container) {

    $loggerFactory = $container->get('logger.factory');

    return new static(
      $loggerFactory,
      $container->get('entity_type.manager')
    );
  }

  /**
   * Constructor.
   */
  public function __construct(LoggerChannelFactoryInterface $loggerChannelFactory, EntityTypeManagerInterface $entityTypeManager) {
    $this->entityTypeManager = $entityTypeManager;
    $this->loggerChannelFactory = $loggerChannelFactory;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return "headless_cms_custom_response_settings";
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['headless_cms.custom_response_settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    $config = $this->config('headless_cms.custom_response_settings');
    $availableViews = $config->get('views');
    $form['views'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select views to enable custom error response messages'),
      '#description' => $this->t('This will only show the views that are currently enabled and the custom error messages currently work for rest export views only.'),
      '#options' => Views::getViewsAsOptions(TRUE, 'enabled'),
      '#default_value' => $availableViews,
      '#required' => TRUE,
      '#size' => 6,
      '#multiple' => TRUE,
      '#limit_validation_errors' => [],
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * Form submission handler.
   *
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   An associative array containing the current state of the form.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);
    $this->config('headless_cms.custom_response_settings')
      ->set('views', $form_state->getValue('views'))
      ->save();
  }

}
