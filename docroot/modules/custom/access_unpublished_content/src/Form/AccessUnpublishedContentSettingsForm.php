<?php

namespace Drupal\access_unpublished_content\Form;

use Drupal\access_unpublished_content\AccessUnpublishedContentService;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure Cookie Settings for this site.
 */
class AccessUnpublishedContentSettingsForm extends ConfigFormBase {

  /**
   * The AccessUnpublishedContentService as a service.
   *
   * @var \Drupal\access_unpublished_content\AccessUnpublishedContentService
   */
  protected $accessUnpublishedContentService;

  /**
   * AccessUnpublishedContentService constructor.
   *
   * @param \Drupal\access_unpublished_content\AccessUnpublishedContentService $access_unpublished_content_sync
   *   AccessUnpublishedContentService service.
   */
  public function __construct(AccessUnpublishedContentService $access_unpublished_content_sync) {
    $this->accessUnpublishedContentService = $access_unpublished_content_sync;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('access_unpublished_content.sync')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'access_unpublished_content.settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['access_unpublished_content.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $configValues = $this->accessUnpublishedContentService->getSettings();

    $config = $this->config('access_unpublished_content.settings');
    $form['auc_cookie_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Enter Cookie Name'),
      '#description' => $this->t('Enter Cookie Name. Example - accessUnpublishedContent'),
      '#default_value' => $configValues['cookieName'],
      '#required' => TRUE,
    ];

    $form['auc_cookie_value'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Access Cookie Value'),
      '#description' => $this->t('Enter Cookie Value. Example - true'),
      '#default_value' => $configValues['cookieValue'],
      '#required' => TRUE,
    ];

    $form['auc_cookie_instruction_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Instruction Page title'),
      '#default_value' => $configValues['aucTitle'],
      '#required' => TRUE,
    ];

    $form['auc_cookie_instruction_message'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Instruction Page Message'),
      '#default_value' => $configValues['aucMessage'],
      '#format' => $config->get('auc_cookie_instruction_message_format') ? $config->get('auc_cookie_instruction_message_format') : 'cohesion',
      '#required' => TRUE,
    ];

    $form['auc_cookie_confirmation_button'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Instruction Page confirm button label'),
      '#default_value' => $configValues['aucConfirmationButton'],
      '#required' => TRUE,
    ];

    $form['auc_cookie_draft_button'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Draft button label'),
      '#default_value' => $configValues['aucDraftButton'],
      '#required' => TRUE,
    ];

    $form['actions']['submit']['#value'] = $this->t('Save');
    return parent::buildForm($form, $form_state);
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
    parent::submitForm($form, $form_state);
    $values = $form_state->getValues();
    $this->config('access_unpublished_content.settings')
      ->set('auc_cookie_name', $values['auc_cookie_name'])
      ->set('auc_cookie_value', $values['auc_cookie_value'])
      ->set('auc_cookie_instruction_title', $values['auc_cookie_instruction_title'])
      ->set('auc_cookie_instruction_message', $values['auc_cookie_instruction_message']['value'])
      ->set('auc_cookie_instruction_message_format', $values['auc_cookie_instruction_message']['format'])
      ->set('auc_cookie_confirmation_button', $values['auc_cookie_confirmation_button'])
      ->set('auc_cookie_draft_button', $values['auc_cookie_draft_button'])
      ->save();
  }

}
