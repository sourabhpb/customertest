<?php

namespace Drupal\trs_sso\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines a form that configures forms module settings.
 */
class TrsSSOConfigurationForm extends ConfigFormBase {

  const SETTINGS = 'trs_sso.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'trs_sso_settings';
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

    /* Add API configuration settings here. */
    $form['trs_sso_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('SSO Settings'),
    ];
    $form['trs_sso_settings']['label1'] = [
      '#markup' => $this->t('Token Endpoint'),
    ];
    $form['trs_sso_settings']['token_endpoint'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('token_endpoint'),
    ];
    $form['trs_sso_settings']['label2'] = [
      '#markup' => $this->t('Customer Endpoint'),
    ];
    $form['trs_sso_settings']['customer_endpoint'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('customer_endpoint'),
    ];

    $form['trs_sso_settings']['label3'] = [
      '#markup' => $this->t('Client ID'),
    ];
    $form['trs_sso_settings']['client_id'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('client_id'),
    ];
    $form['trs_sso_settings']['label4'] = [
      '#markup' => $this->t('Client Secret'),
    ];
    $form['trs_sso_settings']['client_secret'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('client_secret'),
    ];
    $form['trs_sso_settings']['label5'] = [
      '#markup' => $this->t('Redirect URI'),
    ];
    $form['trs_sso_settings']['redirect_uri'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('redirect_uri'),
    ];

    $form['trs_sso_debug'] = [
      '#type' => 'details',
      '#title' => 'Debug',
      '#open' => TRUE,
    ];
    $form['trs_sso_debug']['debug_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display debug messages?'),
      '#default_value' => $config->get('debug_checkbox'),
    ];
    $form['trs_sso_debug']['local_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Running on Local env?'),
      '#default_value' => $config->get('local_checkbox'),
    ];
    $form['trs_sso_debug']['no_request_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Do NOT make token request?'),
      '#default_value' => $config->get('no_request_checkbox'),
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
      ->set('token_endpoint', $form_state->getValue('token_endpoint'))
      ->set('customer_endpoint', $form_state->getValue('customer_endpoint'))
      ->set('client_id', $form_state->getValue('client_id'))
      ->set('client_secret', $form_state->getValue('client_secret'))
      ->set('service_name', $form_state->getValue('service_name'))
      ->set('redirect_uri', $form_state->getValue('redirect_uri'))
      ->set('debug_checkbox', $form_state->getValue('debug_checkbox'))
      ->set('local_checkbox', $form_state->getValue('local_checkbox'))
      ->set('no_request_checkbox', $form_state->getValue('no_request_checkbox'))
      ->save();

    parent::submitForm($form, $form_state);

  }

}
