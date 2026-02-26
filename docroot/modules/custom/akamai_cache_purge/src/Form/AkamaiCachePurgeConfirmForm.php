<?php

namespace Drupal\akamai_cache_purge\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;

/**
 * Purge confirmation form.
 */
class AkamaiCachePurgeConfirmForm extends ConfirmFormBase {

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to purge akamai cache?');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('<front>');
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'akamai_cache_purge_confirmation_form';
  }

  /**
   * Reset's the Identifier by deleting the override from state.
   *
   * Note, this method is implemented in submitForm on the Settings Form.
   * See @Drupal\acquia_connector\Form\SettingsForm.
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $form_state->setRedirect('akamai_cache_purge.purge_akamai_cache');
  }

}
