<?php

namespace Drupal\headless_cms\Plugin\Field\FieldWidget;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\Plugin\Field\FieldWidget\OptionsWidgetBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Plugin implementation of the 'translation_provider_options_select' widget.
 *
 * @FieldWidget(
 *   id = "translation_provider_options_select",
 *   label = @Translation("Translation Provider Options Widget"),
 *   field_types = {
 *     "list_string"
 *   }
 * )
 */
class TranslationProviderOptionsSelectWidget extends OptionsWidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $element = parent::formElement($items, $delta, $element, $form, $form_state);

    // Fetch dynamic options using the overridden method.
    $options = $this->getOptions($items->getEntity());

    $element += [
      '#type' => 'select',
      '#options' => $options,
      '#default_value' => $this->getSelectedOptions($items),
      '#multiple' => $this->multiple && count($options) > 1,
    ];

    return $element;
  }

  /**
   * {@inheritdoc}
   */
  protected function getOptions($entity) {
    $options = ['_none' => '- None -'];
    // Assuming this function returns dynamic labels.
    $translatorLabels = tmgmt_translator_labels();
    if (is_array($translatorLabels) && count($translatorLabels) > 0) {
      $options = array_merge($options, $translatorLabels);
    }
    return $options;
  }

}
