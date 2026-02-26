<?php

namespace Drupal\trs_sso_client\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines a form that configures forms module settings.
 */
class TrsSSOClientConfigurationForm extends ConfigFormBase {

  const SETTINGS = 'trs_sso_client.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'trs_sso_client_settings';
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
    $form["#attributes"]["autocomplete"] = "off";
    $form['trs_sso_client_debug'] = [
      '#type' => 'details',
      '#title' => 'Debug',
      '#open' => TRUE,
    ];
    $form['trs_sso_client_debug']['debug_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display debug messages?'),
      '#default_value' => $config->get('debug_checkbox'),
    ];
    /* Add API configuration settings here. */
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS)
      // Set the submitted configuration setting.
      ->set('local_checkbox', $form_state->getValue('debug_checkbox'))
      ->save();

    parent::submitForm($form, $form_state);

  }

}
