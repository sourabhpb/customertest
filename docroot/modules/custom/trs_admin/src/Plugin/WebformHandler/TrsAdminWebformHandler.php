<?php

namespace Drupal\trs_admin\Plugin\WebformHandler;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\Utility\WebformFormHelper;
use Drupal\webform\WebformSubmissionInterface;

/**
 * Webform validate handler.
 *
 * @WebformHandler(
 *   id = "trs_admin_custom_validator",
 *   label = @Translation("TRS Admin Form custom validation"),
 *   category = @Translation("Settings"),
 *   description = @Translation("This Handler uses form_alter to implement custom validation."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_SINGLE,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 *   submission = \Drupal\webform\Plugin\WebformHandlerInterface::SUBMISSION_OPTIONAL,
 * )
 */
class TrsAdminWebformHandler extends WebformHandlerBase {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    // Flatten webform elements.
    $elements = &WebformFormHelper::flattenElements($form['elements']);
    $current_page = $webform_submission->getCurrentPage();

    // Validate Pillar Section.
    if ($current_page == 'page_12') {
      $this->validatePillars($form, $elements, $form_state);
    }
  }

  /**
   * Validate Pillars.
   */
  private function validatePillars(array &$form, $elements, FormStateInterface $form_state) {
    foreach ($elements['trs_pillars']['#default_value'] as $pillar) {
      $name_value = !empty($form_state->getValue('pillar_name')) ? Html::escape($form_state->getValue('pillar_name')) : NULL;
      $message = "Function: validatePillars - pillar_name. " . $name_value;
      \Drupal::logger('trs_admin_validate')->notice($message);

      if (!empty($name_value)) {
        $code_value = !empty($form_state->getValue('pillar_code')) ? Html::escape($form_state->getValue('pillar_code')) : NULL;
        if ($code_value == NULL) {
          $form_state->setErrorByName('pillar_code', $this->t('You must enter a Pillar Code.'));

          // Write to watchdog.
          $message = "Function: validatePillars - pillar_code is missing. " . $pillar['pillar_name'];
          \Drupal::logger('trs_admin_validate')->notice($message);
        }
      }
    }
  }

}
