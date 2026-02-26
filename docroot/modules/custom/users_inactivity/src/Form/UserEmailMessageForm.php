<?php

namespace Drupal\users_inactivity\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure user Email Message for the Inactive users.
 */
class UserEmailMessageForm extends ConfigFormBase {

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
    return "users_inactivity_email_message";
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['users_inactivity.email_message'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    // Since we are extending ConfigFormBase instaad of FormBase
    // it gives use access to the config object.
    $config = $this->config('users_inactivity.email_message');

    $form['email_message'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Email Message Section'),
    ];
    // These email tokens are shared for all settings, so just define
    // the list once to help ensure they stay in sync.
    $email_token_help = $this->t('Available variables are: [site:name], [user:name], [site:login-url].');

    $form['email_message_group'] = [
      '#type' => 'details',
      '#title' => $this->t('Avilable Tokens'),
      '#description' => $this->t('These are the Tokens Avilable for this Body Message.') . ' ' . $email_token_help,
      '#group' => 'email_message',
    ];

    $form['email_message']['email_message_subject'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Subject'),
      '#default_value' => $config->get('email_message_subject'),
      '#maxlength' => 300,
    ];
    $form['email_message']['email_message_body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Body'),
      '#default_value' => $config->get('email_message_body'),
      '#rows' => 15,
    ];
    $form['inactive_users_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Inactive Users Management settings'),
    ];
    $form['inactive_users_settings']['inactive_users_idle_time'] = [
      '#title' => $this->t('Time period (in Days)'),
      '#required' => TRUE,
      '#type' => 'number',
      '#attributes' => [
        'min' => 0,
      ],
      '#default_value' => $config->get('inactive_users_idle_time'),
      '#description' => $this->t('After these X number of Days trigger an Remainder Email.'),
    ];
    $markup = '<div><p><strong><em>Please Make sure that Cron Job is Configured Only once in 24 Hours, Ohterwise, Email Remainders will be Triggered Mulitple Times on the above Mentioned Day.</em></strong></p></div>';
    $form['inactive_users_settings']['field_mycustommarkup'] = [
      '#type' => 'markup',
      '#markup' => $markup,
      '#weight' => 1,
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
    $this->config('users_inactivity.email_message')
      ->set('email_message_subject', $form_state->getValue('email_message_subject'))
      ->set('email_message_body', $form_state->getValue('email_message_body'))
      ->set('inactive_users_idle_time', $form_state->getValue('inactive_users_idle_time'))
      ->save();
  }

}
