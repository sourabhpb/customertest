<?php

namespace Drupal\trs_api_proxy\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines a form that configures forms module settings.
 */
class TrsApiProxyConfigurationForm extends ConfigFormBase {

  const SETTINGS = 'trs_api_proxy.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'trs_api_proxy_settings';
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
    $form['trs_api_proxy_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('API Proxy Settings'),
    ];

    $form['trs_api_proxy_settings']['ppt_endpoint'] = [
      '#markup' => $this->t('Enter the Participant API Endpoint'),
    ];
    $form['trs_api_proxy_settings']['participant_endpoint'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('participant_endpoint'),
    ];

    $form['trs_api_proxy_settings']['sso_login_url_label'] = [
      '#markup' => $this->t('Enter the SSO login URL'),
    ];
    $form['trs_api_proxy_settings']['sso_login_url'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('sso_login_url'),
      '#maxlength'     => 400,
    ];

    $form['trs_api_proxy_testing'] = [
      '#type' => 'details',
      '#title' => 'Testing',
      '#open' => TRUE,
    ];
    $form['trs_api_proxy_testing']['testing_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Testing?'),
      '#default_value' => $config->get('testing_checkbox'),
    ];
    $form['trs_api_proxy_testing']['label_tier'] = [
      '#markup' => $this->t('Enter the application tier (1, 2, 3)'),
    ];
    $form['trs_api_proxy_testing']['tier'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('tier'),
    ];
    $form['trs_api_proxy_testing']['test_ppt_endpoint'] = [
      '#markup' => $this->t('Enter the Participant API Endpoint for Testing'),
    ];
    $form['trs_api_proxy_testing']['test_participant_endpoint'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('test_participant_endpoint'),
    ];
    $form['trs_api_proxy_testing']['label3'] = [
      '#markup' => $this->t('ESG Oauth Client ID'),
    ];
    $form['trs_api_proxy_testing']['client_id'] = [
      '#type'          => 'textfield',
      '#default_value' => $config->get('client_id'),
    ];
    $form['trs_api_proxy_testing']['label4'] = [
      '#markup' => $this->t('ESG Oauth Client Secret'),
    ];
    $form['trs_api_proxy_testing']['client_secret'] = [
      '#type'          => 'password',
      '#default_value' => $config->get('client_secret'),
    ];

    $form['trs_api_proxy_debug'] = [
      '#type' => 'details',
      '#title' => 'Debug',
      '#open' => TRUE,
    ];
    $form['trs_api_proxy_debug']['debug_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display debug messages?'),
      '#default_value' => $config->get('debug_checkbox'),
    ];
    $form['trs_api_proxy_debug']['local_checkbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Running on Local env? (If checked will use fmr proxy with api calls)'),
      '#default_value' => $config->get('local_checkbox'),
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
      ->set('participant_endpoint', $form_state->getValue('participant_endpoint'))
      ->set('sso_login_url', $form_state->getValue('sso_login_url'))
      ->set('test_participant_endpoint', $form_state->getValue('test_participant_endpoint'))
      ->set('testing_checkbox', $form_state->getValue('testing_checkbox'))
      ->set('tier', $form_state->getValue('tier'))
      ->set('client_id', $form_state->getValue('client_id'))
      // ->set('client_secret', $form_state->getValue('client_secret'))
      ->set('debug_checkbox', $form_state->getValue('debug_checkbox'))
      ->set('local_checkbox', $form_state->getValue('local_checkbox'));

    // Only add this if it's not empty.
    if ($form_state->getValue('client_secret') != '') {
      $this->configFactory->getEditable(static::SETTINGS)->set('client_secret', $form_state->getValue('client_secret'));
    }

    $this->configFactory->getEditable(static::SETTINGS)->save();

    parent::submitForm($form, $form_state);

  }

}
