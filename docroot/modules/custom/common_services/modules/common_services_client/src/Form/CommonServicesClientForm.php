<?php

namespace Drupal\common_services_client\Form;

use Drupal\common_services\Form\CommonServicesForm;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a form that configures NetBenefits SSO settings.
 */
class CommonServicesClientForm extends CommonServicesForm {
  use StringTranslationTrait;

  const SETTINGS = 'common_services_client.settings';

  /**
   * The entity field manager service.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * The config factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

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
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_field.manager'),
      $container->get('entity_type.manager'),
      $container->get('config.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'common_services_client_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [
      static::SETTINGS,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config(static::SETTINGS);
    $form = parent::buildForm($form, $form_state);

    $form['endpoint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Endpoint'),
      '#default_value' => $config->get('endpoint'),
      '#required' => TRUE,
    ];

    $form['oauthendpoint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('OAuth Endpoint'),
      '#default_value' => $config->get('oauthendpoint'),
      '#required' => TRUE,
    ];

    $form['oauthclientid'] = [
      '#type' => 'textfield',
      '#title' => $this->t('OAuth Client ID'),
      '#default_value' => $config->get('oauthclientid'),
      '#required' => TRUE,
    ];

    $form['oauthclientsecret'] = [
      '#type' => 'textfield',
      '#title' => $this->t('OAuth Client Secret'),
      '#default_value' => $config->get('oauthclientsecret'),
      '#required' => TRUE,
    ];

    $form['oauthscope'] = [
      '#type' => 'textfield',
      '#title' => $this->t('OAuth Scope'),
      '#default_value' => $config->get('oauthscope'),
      '#required' => TRUE,
    ];

    $form['oauthgranttype'] = [
      '#type' => 'textfield',
      '#title' => $this->t('OAuth Grant Type'),
      '#default_value' => $config->get('oauthgranttype'),
      '#required' => TRUE,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    parent::submitForm($form, $form_state);

    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS)
      // Set the submitted configuration setting.
      ->set('endpoint', $form_state->getValue('endpoint'))
      ->set('oauthclientid', $form_state->getValue('oauthclientid'))
      ->set('oauthclientsecret', $form_state->getValue('oauthclientsecret'))
      ->set('oauthendpoint', $form_state->getValue('oauthendpoint'))
      ->set('oauthscope', $form_state->getValue('oauthscope'))
      ->set('oauthgranttype', $form_state->getValue('oauthgranttype'))
      ->save();
  }

}
