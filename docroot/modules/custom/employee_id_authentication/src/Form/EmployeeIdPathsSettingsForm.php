<?php

namespace Drupal\employee_id_authentication\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure EmployeeId Paths Settings for this site.
 */
class EmployeeIdPathsSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'employee_id_paths.settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['employee_id_paths.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('employee_id_paths.settings');
    $form['employee_id_login'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Employee Id Login Path'),
      '#description' => $this->t('Please Enter Path for Employee Id Authentication Login Page'),
      '#default_value' => $config->get('employee_id_login'),
      '#required' => TRUE,
    ];
    $form['employee_id_login_access_denied'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Employee Id Access Denied Path'),
      '#description' => $this->t('Please Enter Path for Employee Id Authentication Access Denied Page'),
      '#default_value' => $config->get('employee_id_login_access_denied'),
      '#required' => TRUE,
    ];
    $form['employee_id_login_Input_placeholder'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Employee ID Input Element Placeholder'),
      '#description' => $this->t('Provide an Input Value that can be used as placeholder for Employee ID Input Element in Login Screen.'),
      '#default_value' => $config->get('employee_id_login_Input_placeholder'),
      '#required' => TRUE,
    ];
    $form['employee_id_login_Input_element_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Employee ID Input Element Label'),
      '#description' => $this->t('Provide an Input Value that can be used as label for Employee ID Input Element in Login Screen, We can also use HTML Tags Like H1 TO H6 and P tags as well.'),
      '#default_value' => $config->get('employee_id_login_Input_element_label'),
      '#required' => TRUE,
    ];
    $form['employee_id_login_Input_element_submit_button_label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Employee ID Submit Button Text'),
      '#description' => $this->t('Provide an Input Value that can be used as text for Submit Button in Employee ID Input Element in Login Screen.'),
      '#default_value' => $config->get('employee_id_login_Input_element_submit_button_label'),
      '#required' => TRUE,
    ];
    $form['employee_id_login_inactivity_timer'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Employee ID Inactivity Timer in Seconds'),
      '#description' => $this->t('Please Enter Time in Seconds for Idle Scenerio, to unset session and Force user to Login Screen.'),
      '#default_value' => $config->get('employee_id_login_inactivity_timer'),
      '#required' => TRUE,
    ];
    $form['employee_id_description'] = [
      '#type' => 'markup',
      '#markup' => '<p>' . $this->t('<strong>NOTE:</strong> Once this Module is Configured, Please Make Sure Employee ID Authentication Form Block is Placed in Block Layout & Please be sure to Import Employee ID Authentication Site Studio Component as well. Employee ID Authentication Site Studio Component Configuration file can be found at <strong>config/sitestudio_config</strong>') . '</p>',
    ];
    $form['actions']['submit']['#value'] = $this->t('Submit');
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
    $this->config('employee_id_paths.settings')
      ->set('employee_id_login', $form_state->getValue('employee_id_login'))
      ->set('employee_id_login_access_denied', $form_state->getValue('employee_id_login_access_denied'))
      ->set('employee_id_login_Input_placeholder', $form_state->getValue('employee_id_login_Input_placeholder'))
      ->set('employee_id_login_Input_element_label', $form_state->getValue('employee_id_login_Input_element_label'))
      ->set('employee_id_login_Input_element_submit_button_label', $form_state->getValue('employee_id_login_Input_element_submit_button_label'))
      ->set('employee_id_login_inactivity_timer', $form_state->getValue('employee_id_login_inactivity_timer'))
      ->save();

  }

}
