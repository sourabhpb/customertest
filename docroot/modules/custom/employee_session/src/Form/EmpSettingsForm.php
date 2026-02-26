<?php

namespace Drupal\employee_session\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * EmpSettingsForm class. THis class proves employee session admin form.
 */
class EmpSettingsForm extends ConfigFormBase {

  /**
   * Returns a unique string identifying the form.
   *
   * The returned ID should be a unique string that can be a valid PHP function
   * name, since it's used in hook implementation names such as
   * hook_form_FORM_ID_alter().
   *
   * @return string
   *   The unique string identifying the form.
   */
  public function getFormId() {
    return 'emp_session_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'employee_session.admin_settings',
    ];
  }

  /**
   * Form constructor.
   *
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   *
   * @return array
   *   The form structure.
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('employee_session.admin_settings');

    $form['session_time'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Session Time'),
      '#description' => $this->t('Enter the Session Time For Employee In Seconds'),
      '#default_value' => $config->get('session_time'),
      '#required' => TRUE,
    ];

    $form['session_expired_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Session Expiry URL'),
      '#description' => $this->t('Enter the Session Expiry URL for Redirection'),
      '#default_value' => $config->get('session_expired_url'),
      '#required' => TRUE,
    ];

    // Group submit handlers in an actions element with a key of "actions" so
    // that it gets styled correctly, and so that other modules may add actions
    // to the form. This is not required, but is convention.
    $form['actions'] = [
      '#type' => 'actions',
    ];

    // Add a submit button that handles the submission of the form.
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return parent::buildForm($form, $form_state);

  }

  /**
   * Form submission handler.
   *
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   */
  /**
   * {@inheritdoc}
   */

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    parent::submitForm($form, $form_state);

    $this->config('employee_session.admin_settings')
      ->set('session_time', $form_state->getValue('session_time'))
      ->set('session_expired_url', $form_state->getValue('session_expired_url'))
      ->save();
  }

}
