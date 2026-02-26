<?php

namespace Drupal\custom_feeds_tamper\Plugin\Tamper;

use Drupal\Core\Form\FormStateInterface;
use Drupal\tamper\TamperableItemInterface;
use Drupal\tamper\TamperBase;

/**
 * Tamper test plugin for Feeds Tamper tests.
 *
 * @Tamper(
 *   id = "custom_feeds_tamper",
 *   label = @Translation("Username Map"),
 *   description = @Translation("This plugin customize the username."),
 *   category = "Custom"
 * )
 */
class UsernameMapPlugin extends TamperBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    $config = parent::defaultConfiguration();
    $config['string_source'] = 'mid';
    $config['substring_start'] = '-4';
    $config['substing_length'] = '4';
    return $config;
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form['string_source'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Source name'),
      '#default_value' => $this->getSetting('string_source'),
    ];

    $form['substring_start'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Sub string start'),
      '#default_value' => $this->getSetting('substring_start'),
    ];

    $form['substing_length'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Sub string length'),
      '#default_value' => $this->getSetting('substing_length'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $values = $form_state->getValues();
    $this->setConfiguration([
      'substring_start' => $values['substring_start'],
      'substing_length' => $values['substing_length'],
      'string_source' => $values['string_source'],
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function tamper($data, ?TamperableItemInterface $item = NULL) {
    if (!empty($data)) {
      $substring_start = $this->getSetting('substring_start');
      $string_source = $this->getSetting('string_source');
      $substing_length = $this->getSetting('substing_length');
      if (!empty($item->getSourceProperty($string_source))) {
        $sourceData = $item->getSourceProperty($string_source);
        $replacedString = substr($sourceData, $substring_start, $substing_length);
        return $data . $replacedString;
      }
    }
  }

}
