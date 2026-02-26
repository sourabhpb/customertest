<?php

namespace Drupal\passcode\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure passcodes settings for this site.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'passcode_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['passcodes.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $passcode_size = $form_state->get('passcode_size');
    $form_state->set('passcode_size', $passcode_size);
    $form['#tree'] = TRUE;
    $form['passcode_fieldset'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Passcodes'),
      '#prefix' => '<div id="passcodes-fieldset-wrapper">',
      '#suffix' => '</div>',
    ];

    if (empty($passcode_size)) {
      $passcode_size = count($this->config('passcodes.settings')->get('passcodes'));
      $form_state->set('passcode_size', $passcode_size);
    }

    $default_passcodes = $this->config('passcodes.settings')->get('passcodes');
    for ($i = 0; $i < $passcode_size; $i++) {
      $form['passcode_fieldset']['passcodes'][$i + 1] = [
        '#type' => 'textfield',
        '#title' => $this->t('Passcode') . ' ' . ($i + 1),
        '#default_value' => $default_passcodes[$i + 1],
        '#description' => $this->t('Passcode should be alphanumeric and maximum 15 chars long and should include symbols like: !@#$&'),
        '#maxlength' => 15,
        '#required' => TRUE,
      ];
    }

    $form['passcode_placeholder'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Passcode Placeholder'),
      '#default_value' => $this->config('passcodes.settings')->get('passcode_placeholder'),
      '#description' => $this->t('Provide an Input Value that can be used as placeholder for Passcode Input Element in Login Screen.'),
    ];

    $form['passcode_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Passcode Input Label'),
      '#default_value' => $this->config('passcodes.settings')->get('passcode_label'),
      '#description' => $this->t('Provide an Input Value that can be used as label for Passcode Input Element in Login Screen.'),
    ];

    $form['passcode_button_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Passcode Button Text'),
      '#default_value' => $this->config('passcodes.settings')->get('passcode_button_text'),
      '#description' => $this->t('Provide an Input Value that can be used as text for Submit Button in Passcode Input Element in Login Screen.'),
    ];

    $form['passcode_inactivity_timer'] = [
      '#type' => 'number',
      '#title' => $this->t('Passcode Inactivity Timer'),
      '#default_value' => $this->config('passcodes.settings')->get('passcode_inactivity_timer'),
      '#description' => $this->t('Please Enter Time in Seconds for Idle Scenerio, to unset session and Force user to Login Screen.'),
    ];

    $form['passcode_description'] = [
      '#type' => 'markup',
      '#markup' => '<p>' . $this->t('<strong>NOTE:</strong> Once this Module is Configured, Please Make Sure Passcode Authentication Form Block is Placed in Block Layout & Please be sure to Import Passcode Authentication Site Studio Component as well. Passcode Authentication Site Studio Component Configuration file can be found at <strong>config/sitestudio_config</strong>') . '</p>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];
    $form['passcode_fieldset']['actions']['add_passcode'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add one more'),
      '#submit' => ['::addOne'],
      '#ajax' => [
        'callback' => '::addmoreCallback',
        'wrapper' => 'passcodes-fieldset-wrapper',
      ],
    ];
    if ($passcode_size > 1) {
      $form['passcode_fieldset']['actions']['remove_passcode'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove'),
        '#submit' => ['::removeOne'],
        '#limit_validation_errors' => [],
        '#ajax' => [
          'callback' => '::removeCallback',
          'wrapper' => 'passcodes-fieldset-wrapper',
        ],
      ];
    }
    $form_state->setCached(FALSE);
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function addOne(array &$form, FormStateInterface $form_state) {
    $passcode_size = $form_state->get('passcode_size');
    $add_button = $passcode_size + 1;
    $form_state->set('passcode_size', $add_button);
    $form_state->setRebuild();
  }

  /**
   * {@inheritdoc}
   */
  public function addmoreCallback(array &$form, FormStateInterface $form_state) {
    return $form['passcode_fieldset'];
  }

  /**
   * {@inheritdoc}
   */
  public function removeCallback(array &$form, FormStateInterface $form_state) {
    return $form['passcode_fieldset'];
  }

  /**
   * {@inheritdoc}
   */
  public function removeOne(array &$form, FormStateInterface $form_state) {
    $passcode_size = $form_state->get('passcode_size');
    if ($passcode_size > 1) {
      $remove_button = $passcode_size - 1;
      $form_state->set('passcode_size', $remove_button);
    }
    $form_state->setRebuild();
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $password_regex = "/[a-zA-Z0-9!@#$&]{1,15}/";
    $values = $form_state->getValue(['passcode_fieldset', 'passcodes']);
    foreach ($values as $value) {
      if (!preg_match($password_regex, $value)) {
        $form_state->setErrorByName('Passcode', $this->t('The passcodes should be maximum 15 characters and can include: uppercase or lowercase alphabets, numbers and special characters (!@#$&).'));
      }
    }

    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValue(['passcode_fieldset', 'passcodes']);
    $this->config('passcodes.settings')
      ->set('passcodes', $values)
      ->save();
    $this->config('passcodes.settings')
      ->set('passcode_size', $form_state->getValue('passcode_size'))
      ->save();
    $this->config('passcodes.settings')
      ->set('passcode_button_text', $form_state->getValue('passcode_button_text'))
      ->save();
    $this->config('passcodes.settings')
      ->set('passcode_placeholder', $form_state->getValue('passcode_placeholder'))
      ->save();
    $this->config('passcodes.settings')
      ->set('passcode_label', $form_state->getValue('passcode_label'))
      ->save();
    $this->config('passcodes.settings')
      ->set('passcode_inactivity_timer', $form_state->getValue('passcode_inactivity_timer'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
