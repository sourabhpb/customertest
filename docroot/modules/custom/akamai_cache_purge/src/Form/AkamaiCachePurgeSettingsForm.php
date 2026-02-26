<?php

namespace Drupal\akamai_cache_purge\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure EmployeeId Paths Settings for this site.
 */
class AkamaiCachePurgeSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'akamai_cache_purge.settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['akamai_cache_purge.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('akamai_cache_purge.settings');
    $form['akamai_api_host'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Enter Akamai API host'),
      '#description' => $this->t('Enter Akamai API host without https. Example host looks like - akab-uqyhqi3ac5krwp44-qqgxhmjx3pgq3dsv.luna.akamaiapis.net'),
      '#default_value' => $config->get('akamai_api_host'),
      '#required' => TRUE,
    ];
    $form['akamai_api_access_token'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Access Token'),
      '#description' => $this->t('Enter Akamai API client access token'),
      '#default_value' => $config->get('akamai_api_access_token'),
      '#required' => TRUE,
    ];
    $form['akamai_api_client_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Client ID'),
      '#description' => $this->t('Enter Akamai API client ID'),
      '#default_value' => $config->get('akamai_api_client_id'),
      '#required' => TRUE,
    ];
    $form['akamai_api_client_secret'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Client Secret'),
      '#description' => $this->t('Enter Akamai API client secret'),
      '#default_value' => $config->get('akamai_api_client_secret'),
      '#required' => TRUE,
    ];
    $form['akamai_cpcode'] = [
      '#type' => 'textfield',
      '#title' => $this->t('CP code'),
      '#description' => $this->t('Enter Content Provider code that identify your traffic on the Akamai network'),
      '#default_value' => $config->get('akamai_cpcode'),
      '#required' => TRUE,
    ];
    $form['akamai_fmr_proxy'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Running on Local env? (If checked will use fmr proxy with api calls)'),
      '#default_value' => $config->get('akamai_fmr_proxy'),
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
    $this->config('akamai_cache_purge.settings')
      ->set('akamai_api_host', $form_state->getValue('akamai_api_host'))
      ->set('akamai_api_access_token', $form_state->getValue('akamai_api_access_token'))
      ->set('akamai_api_client_id', $form_state->getValue('akamai_api_client_id'))
      ->set('akamai_api_client_secret', $form_state->getValue('akamai_api_client_secret'))
      ->set('akamai_cpcode', $form_state->getValue('akamai_cpcode'))
      ->set('akamai_fmr_proxy', $form_state->getValue('akamai_fmr_proxy'))
      ->save();

  }

}
