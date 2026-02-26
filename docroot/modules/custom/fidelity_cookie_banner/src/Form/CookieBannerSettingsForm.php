<?php

namespace Drupal\fidelity_cookie_banner\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines a form that configures forms module settings.
 */
class CookieBannerSettingsForm extends ConfigFormBase {

  const SETTINGS = 'fidelity_cookie_banner.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'fidelity_cookie_banner_settings_form';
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
    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable cookie banner Injection'),
      '#default_value' => $config->get('enabled') ?? FALSE,
    ];
    $form['prod_script'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Production cookie banner Script'),
      '#rows' => 10,
      '#default_value' => $config->get('prod_script') ?? '',
      '#description' => $this->t('This Cookie banner script will be loaded for Production environment.'),
    ];
    $form['nonprod_script'] = [
      '#type' => 'textarea',
      '#title' => $this->t('NonProduction cookie banner Script'),
      '#default_value' => $config->get('nonprod_script') ?? '',
      '#rows' => 10,
      '#description' => $this->t('This Cookie banner script will be loaded for Non Production environment.'),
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
      ->set('enabled', $form_state->getValue('enabled'))
      ->set('prod_script', $form_state->getValue('prod_script'))
      ->set('nonprod_script', $form_state->getValue('nonprod_script'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
