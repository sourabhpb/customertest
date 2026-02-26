<?php

namespace Drupal\fwccms_general\Plugin\WebformHandler;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Webform submission settings handler.
 *
 * @WebformHandler(
 *   id = "dependentfields_handler",
 *   label = @Translation("Dependent Fields Handler"),
 *   category = @Translation("Custom"),
 *   description = @Translation("Allows Webform to match endpoint api keys."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_UNLIMITED,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 *   submission = \Drupal\webform\Plugin\WebformHandlerInterface::SUBMISSION_OPTIONAL,
 * )
 */
class DependentFieldsWebformHandler extends WebformHandlerBase {
  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $tokenService;

  /**
   * Coherent Spark Service.
   *
   * @var \Drupal\fwccms_general\Services\ViewsFiletrsService
   */
  protected $fwccmwsViewsFiltersService;

  /**
   * Creates an instance of the plugin.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The container to pull out services used in the plugin.
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->entityTypeManager = $container->get('entity_type.manager');
    $instance->tokenService = $container->get('token');
    $instance->fwccmwsViewsFiltersService = $container->get('fwccms_general.views_filters_service');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function alterForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    // Update the elements for custom configs.
    $form['elements'] = $this->applyCustomConfigElements($form['elements'], $form_state);
    $form['#attached']['library'][] = 'fwccms_general/dependent_webform_handler';
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(WebformSubmissionInterface $webform_submission) {
    parent::preSave($webform_submission);
    $webform = $webform_submission->getWebform();
    $elements = $webform->getElementsDecodedAndFlattened();

    // Replace a token.
    foreach ($elements as $element_key => $element) {
      // Check condition token replace  if config exists and have options.
      if (!empty($element['#custom-config']['token_replace']) && $element['#custom-config']['token_replace']) {
        if (!empty($element['#custom-config']['token_element_custom_setting']) && !empty($element[$element['#custom-config']['token_element_custom_setting']])) {
          // Token replace based on the element key.
          $token_string = $element[$element['#custom-config']['token_element_custom_setting']];
          $replaced_value = $this->tokenService->replace($token_string, ['webform_submission' => $webform_submission], ['clear' => TRUE]);
          if ($replaced_value == $token_string) {
            $replaced_value = "";
          }
          $webform_submission->setElementData($element_key, $replaced_value);
        }
      }
    }
  }

  /**
   * Ajax callback function for the Webform handler.
   *
   * @param array $form
   *   Nested array of form elements that comprise
   *   the webform element properties.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   *
   * @return array
   *   The updated nested array of form elements.
   */
  public function updateForm(array &$form, FormStateInterface $form_state) {
    return $form;
  }

  /**
   * Update webform elements properties based on custom configurations.
   *
   * @param array $elements
   *   The webform elements.
   * @param Drupal\Core\Form\FormStateInterface $form_state
   *   The options for the exposed filter.
   *
   * @return array|string[]
   *   The updated elements.
   */
  public function applyCustomConfigElements($elements, $form_state) {
    if (empty($elements)) {
      return $elements;
    }

    // Check AJAX request.
    $triggerAjax = $form_state->getTriggeringElement();

    // Update elements based on custom config.
    foreach ($elements as $element_key => $element) {
      if (!str_starts_with($element_key, '#')) {
        // #Ajax set
        $element_custom_config = !empty($element['#custom-config']) ? $element['#custom-config'] : [];
        if (!empty($element_custom_config['ajax'])) {
          foreach ($element_custom_config['ajax'] as $ajax_config_key => $ajax_config_value) {
            // Dynamic add ajax based on config.
            if ($ajax_config_key == 'callback') {
              $elements[$element_key]['#ajax'][$ajax_config_key] = [$this, $ajax_config_value];
            }
            else {
              $elements[$element_key]['#ajax'][$ajax_config_key] = $ajax_config_value;
            }
          }

          // Dynamic add ajax progress type if config exists.
          if (!empty($element_custom_config['ajax_progress_type'])) {
            $elements[$element_key]['#ajax']['progress']['type'] = $element_custom_config['ajax_progress_type'];
          }

          // Dynamic add ajax progress message if config exists.
          if (!empty($element_custom_config['ajax_progress_message'])) {
            $elements[$element_key]['#ajax']['progress']['message'] = $this->t('@ajax_progress_message', ['@ajax_progress_message' => $element_custom_config['ajax_progress_message']]);
          }
        }

        // Options for select.
        if (!empty($element_custom_config['parentfields'])
          && !empty($element_custom_config['views_parameters'])) {

          $remove_class_name = !empty($element_custom_config['remove_class_name']) ? $element_custom_config['remove_class_name'] : "";
          $views_parameters = $element_custom_config['views_parameters'];
          $parentfields = $element_custom_config['parentfields'];
          $fetch_entity_id = !empty($element_custom_config['fetch_entity_id']) && $element_custom_config['fetch_entity_id'] ? TRUE : FALSE;

          // Dynamic load options form views based on config.
          $fieldElementsOptions = $this->fetchElementValues($views_parameters, $parentfields, $form_state, $elements, $fetch_entity_id);

          if (!empty($fieldElementsOptions)) {
            $elements[$element_key]['#options'] = $fieldElementsOptions;

            // Remove the selected disabled class
            // if config exists and have options.
            if (isset($elements[$element_key]) && isset($elements[$element_key]['#attributes']['class']) && !empty($remove_class_name)) {
              $elements[$element_key]['#attributes']['class'] = array_diff($elements[$element_key]['#attributes']['class'], [$remove_class_name]);
            }
            // Remove the disable if config exists.
            if (!empty($element_custom_config['disabled_remove_not_empty']) && $element_custom_config['disabled_remove_not_empty']) {
              $elements[$element_key]['#disabled'] = FALSE;
            }

            // Only AJAX request. Remove #default_value from child.
            if ($triggerAjax) {
              $elements[$element_key]['#default_value'] = "";
            }

          }
        }

        // Auto select first element.
        if (!empty($elements[$element_key]['#options'])
          && count($elements[$element_key]['#options']) > 0
          && (!empty($element_custom_config['auto_select_first_option']) && $element_custom_config['auto_select_first_option'])) {
          $auto_select = current($elements[$element_key]['#options']);

          $elements[$element_key]['#default_value'] = $auto_select;
          $elements[$element_key]['#value'] = $auto_select;
        }

        // For sub elements(recursive for sub elements)
        if (!empty($element_custom_config['sub_element_key'])) {
          $elements[$element_custom_config['sub_element_key']] = $this->applyCustomConfigElements($elements[$element_custom_config['sub_element_key']], $form_state);
        }
      }
    }
    return $elements;
  }

  /**
   * Collect dynamic values.
   *
   * @param array $views_parameters
   *   The custm cinfig for views.
   * @param array $parentfields
   *   The custom config for parentfields, need to fetch value as arguments.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   * @param array $elements
   *   The webform elements.
   * @param bool $is_entity_id
   *   The token value need respose as entity_id inseat real value.
   *
   * @return array|string[]
   *   An array response containing the dynamic values. Otherwise a blank array
   *   response containing a failure.
   */
  public function fetchElementValues($views_parameters, $parentfields, $form_state, $elements, $is_entity_id = FALSE) {
    $view_name = $views_parameters['view_name'];
    $view_display = $views_parameters['view_display'];
    $filter_exposed_filter_identifier = $views_parameters['filter_exposed_filter_identifier'];
    $view_args = [];

    $isParentfieldEmpty = FALSE;
    $fieldElements = [];
    foreach ($parentfields as $parentfield) {
      if (empty($form_state->getValue($parentfield))) {
        $isParentfieldEmpty = TRUE;
        break;
      }
      $view_args[] = $form_state->getValue($parentfield);
    }

    // Fetch value based on ajax dynamic.
    // If empty.
    if ($isParentfieldEmpty) {
      $fieldElements = [];
    }
    else {
      $fieldElements = $this->fwccmwsViewsFiltersService->autocomplete($view_name, $view_display, $filter_exposed_filter_identifier, $view_args, $is_entity_id);
    }

    // Default value.
    if (empty($fieldElements)) {
      $parentFieldElemnt = $elements;
      $isParentfieldEmpty = FALSE;

      foreach ($parentfields as $parentfield) {
        $parentFieldElemnt = $elements[$parentfield];
        if (empty($parentFieldElemnt['#default_value'])) {
          $isParentfieldEmpty = TRUE;
          break;
        }
        $view_args[] = $parentFieldElemnt['#default_value'];
      }

      // If empty.
      if ($isParentfieldEmpty) {
        $fieldElements = [];
      }
      else {
        $fieldElements = $this->fwccmwsViewsFiltersService->autocomplete($view_name, $view_display, $filter_exposed_filter_identifier, $view_args, $is_entity_id);
      }
    }

    $fieldElementsOptions = [];
    if (!empty($fieldElements)) {
      foreach ($fieldElements as $fieldElement) {
        $fieldElementsOptions[$fieldElement['value']] = $fieldElement['label'];
      }
    }

    return $fieldElementsOptions;
  }

}
