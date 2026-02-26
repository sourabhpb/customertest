<?php

namespace Drupal\custom_google_analytics\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines a form that configures forms module settings.
 */
class CustomGoogleAnalyticsConfigurationForm extends ConfigFormBase {

  const SETTINGS = 'custom_google_analytics.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'custom_google_analytics';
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
    $form['custom_google_analytics_debug'] = [
      '#type' => 'details',
      '#title' => 'Debug',
      '#open' => TRUE,
    ];

    $form['custom_google_analytics_debug']['debug_removescript_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Debug: Remove google analytics script'),
      '#default_value' => $config->get('debug_removescript_checkbox'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS)
      // Set the submitted configuration setting.
      ->set('debug_removescript_checkbox', $form_state->getValue('debug_removescript_checkbox'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
