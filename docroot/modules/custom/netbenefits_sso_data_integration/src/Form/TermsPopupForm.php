<?php

namespace Drupal\netbenefits_sso_data_integration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides a Terms and Conditions popup form.
 */
class TermsPopupForm extends FormBase {

  /**
   * Config settings.
   *
   * @var ConfigNetBenefitsSsoSettings
   */
  protected $config = NULL;

  /**
   * Constructs a TermsPopupForm object.
   */
  public function __construct() {
    $this->config = $this->config('netbenefits_sso_data_integration.settings');
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'terms_popup_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#theme'] = 'tnc_form';

    $form['tnc_header'] = [
      '#markup' => $this->config->get('tnc_title'),
    ];

    $form['terms'] = [
      '#markup' => $this->config->get('tnc_content')['value'],
    ];

    $form['accept'] = [
      '#type' => 'checkbox',
      '#title' => $this->config->get('tnc_checkbox'),
      '#required' => TRUE,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->config->get('tnc_submit'),
      '#attributes' => [
        'class' => ['tnc-submit'],
      ],
      '#states' => [
        'enabled' => [
          ":input[name='accept']" => ['checked' => TRUE],
        ],
      ],
    ];

    $form['#attributes']['class'][] = 'terms-popup-form';
    $form['#attached']['library'][] = 'netbenefits_sso_data_integration/tnc_popup';

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $session = $this->getRequest()->getSession();
    $session->set('tnc_accepted', TRUE);
    $form_state->setRedirect('<front>');
  }

}
