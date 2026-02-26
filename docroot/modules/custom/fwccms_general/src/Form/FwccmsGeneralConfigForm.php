<?php

namespace Drupal\fwccms_general\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines a configuration form for FWCCMS General settings.
 */
class FwccmsGeneralConfigForm extends ConfigFormBase {

  /**
   * Returns the names of the editable configuration objects.
   */
  protected function getEditableConfigNames() {
    return ['fwccms_general.settings'];
  }

  /**
   * Returns the unique ID of the form.
   */
  public function getFormId() {
    return 'fwccms_general_config_form';
  }

  /**
   * Builds the configuration form.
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
    $config = $this->config('fwccms_general.settings');
    $form['client_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Client Name'),
      '#default_value' => $config->get('client_name'),
      '#required' => TRUE,
      '#maxlength' => 64,
    ];

    $form['add_markup_to_menu'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add markup to menu'),
      '#default_value' => $config->get('add_markup_to_menu'),
      '#description' => $this->t('Check this to add custom markup to the menu.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * Handles form submission.
   *
   * @param array $form
   *   The form structure.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('fwccms_general.settings')
      ->set('client_name', $form_state->getValue('client_name'))
      ->set('add_markup_to_menu', $form_state->getValue('add_markup_to_menu'))
      ->save();
    parent::submitForm($form, $form_state);
  }

}
