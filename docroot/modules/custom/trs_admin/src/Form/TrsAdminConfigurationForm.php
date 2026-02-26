<?php

namespace Drupal\trs_admin\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines a form that configures forms module settings.
 */
class TrsAdminConfigurationForm extends ConfigFormBase {

  const SETTINGS = 'trs_admin.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'trs_admin_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      static::SETTINGS,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config(static::SETTINGS);
    /* $state = \Drupal::state(); */
    $form["#attributes"]["autocomplete"] = "off";

    /* Add API configuration settings here. */
    $form['trs_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('API Interface Settings'),
    ];
    $form['trs_settings']['label1'] = [
      '#markup' => $this->t('Enter the API Endpoint'),
    ];
    $form['trs_settings']['api_endpoint'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('api_endpoint'),
    ];

    $form['trs_settings_testing'] = [
      '#type' => 'details',
      '#title' => 'Debug',
      '#open' => TRUE,
    ];
    $form['trs_settings_testing']['local_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Running on Local env? (If checked will use fmr proxy with api calls)'),
      '#default_value' => $config->get('local_checkbox'),
    ];

    // $form['actions']['#type'] = 'actions';
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS)
      // Set the submitted configuration setting.
      ->set('api_endpoint', $form_state->getValue('api_endpoint'))
      ->set('local_checkbox', $form_state->getValue('local_checkbox'))
      ->save();

    parent::submitForm($form, $form_state);

  }

}
