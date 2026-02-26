<?php

namespace Drupal\grouped\Plugin\views\style;

use Drupal\Core\Form\FormStateInterface;
use Drupal\views\Plugin\views\style\StylePluginBase;

/**
 * A Views style that renders markup for Bootstrap tabs.
 *
 * @ingroup views_style_plugins
 *
 * @ViewsStyle(
 *   id = "group_selector",
 *   title = @Translation("Group Selector"),
 *   help = @Translation("Displays rows as Select."),
 *   theme = "views_view_selector",
 *   display_types = {"normal"}
 * )
 */
class GroupedViewsStyle extends StylePluginBase {

  /**
   * {@inheritdoc}
   */
  protected $usesRowPlugin = TRUE;

  /**
   * Does the style plugin support custom css class for the rows.
   *
   * @var bool
   */
  protected $usesRowClass = TRUE;

  /**
   * Set default options.
   */
  protected function defineOptions() {
    $options = parent::defineOptions();

    $options['default_label'] = ['default' => 'Select Group'];
    $options['wrapper_class'] = ['default' => ''];
    $options['option_value'] = ['default' => ''];
    $options['option_label'] = ['default' => ''];

    return $options;
  }

  /**
   * Render the given style.
   */
  public function buildOptionsForm(&$form, FormStateInterface $form_state) {
    parent::buildOptionsForm($form, $form_state);
    $options = $this->displayHandler->getFieldLabels(TRUE);
    $form['option_value'] = [
      '#title' => $this->t('Option value field'),
      '#description' => $this->t('Select the field that will be used as option value.'),
      '#type' => 'select',
      '#default_value' => $this->options['option_value'],
      '#options' => $options,
    ];

    $form['option_label'] = [
      '#title' => $this->t('Option Label text field'),
      '#description' => $this->t('Select the field that will be used as the Option label.'),
      '#type' => 'select',
      '#default_value' => $this->options['option_label'],
      '#options' => $options,
    ];

    $form['default_label'] = [
      '#title' => $this->t('Default label'),
      '#description' => $this->t('Default label of selector'),
      '#type' => 'textfield',
      '#default_value' => $this->options['default_label'],
    ];

    $form['wrapper_class'] = [
      '#title' => $this->t('Wrapper classes'),
      '#type' => 'textfield',
      '#default_value' => $this->options['wrapper_class'],
    ];

  }

}
