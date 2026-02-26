<?php

namespace Drupal\fwccms_general\Services;

use Drupal\views\ViewExecutable;
use Drupal\views\Views;
use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\Unicode;
use Drupal\Component\Utility\Xss;
use Drupal\Core\Entity\EntityRepositoryInterface;

use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Coherent Spark Service.
 */
class ViewsFiletrsService {

  /**
   * The entity repository service.
   *
   * @var \Drupal\Core\Entity\EntityRepositoryInterface
   */
  protected $entityRepository;

  /**
   * The Config Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * A logger instance.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerChannel;

  /**
   * The cache.default cache backend.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cacheBackend;

  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $token;

  /**
   * The renderer service.
   *
   * @var Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * Coherent Spark Service Constructor.
   *
   * @param \Drupal\Core\Entity\EntityRepositoryInterface $entity_repository
   *   The entity repository service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_channel
   *   The logger.
   */
  public function __construct(EntityRepositoryInterface $entity_repository, LoggerChannelFactoryInterface $logger_channel) {
    $this->entityRepository = $entity_repository;
    $this->loggerChannel = $logger_channel->get('fwccms_general_views_filters_service');
  }

  /**
   * Retrieves suggestions from views.
   *
   * This function outputs text suggestions in response to Ajax requests.
   * The output is a Array  of suggestions found.
   *
   * @param string $view_name
   *   The View name.
   * @param string $view_display
   *   The View display.
   * @param string $filter_name
   *   The string filter identifier field.
   * @param string $view_args
   *   The View arguments, contextual filters.
   * @param bool $is_entity_id
   *   The replace normal output with entity_id.
   *
   * @return array|string[]
   *   When valid field name is specified, an array response containing the
   *   autocomplete suggestions for searched strings. Otherwise a blank array
   *   response containing a failure.
   */
  public function autocomplete($view_name, $view_display, $filter_name, array $view_args, $is_entity_id = FALSE) {

    // Get view and execute.
    $view = Views::getView($view_name);
    $matches = $field_names = [];

    // Determine if the given user has access to the view.
    // Note that this sets the display handler if it hasn't been.
    if (!$view->access($view_display)) {
      return $matches;
    }

    $string = "";
    $view->setDisplay($view_display);
    if (!empty($view_args)) {
      $view->setArguments(explode('||', implode("||", $view_args)));
      // $view->setArguments($view_args);
    }
    // Set display and display handler vars for quick access.
    $display_handler = $view->display_handler;

    // Get exposed filter options for our field.
    // Also, check if filter is exposed and autocomplete is enabled for this
    // filter (and if filter exists/exposed at all).
    /** @var \Drupal\views\Plugin\views\filter\FilterPluginBase[] $filters */
    $filters = $display_handler->getOption('filters');

    if (empty($filters[$filter_name]['exposed']) && !$is_entity_id) {
      return $matches;
    }

    $current_filter = $filters[$filter_name];
    $expose_options = $current_filter['expose'];

    // We must set a null coalescing variable until we can be sure that the
    // config value has been created (via an update hook when merged).
    $enable_arguments = $expose_options['autocomplete_contextual'] ?? FALSE;
    // Force "Display all values" for arguments set and ignore "No Contextual
    // filter present" settings unless indicated by 'autocomplete_contextual'.
    $arguments = $display_handler->getOption('arguments');
    if (!empty($arguments) && !$enable_arguments) {
      foreach ($arguments as $k => $argument) {
        $arguments[$k]['default_action'] = 'ignore';
      }
      $display_handler->setOption('arguments', $arguments);
    }

    // Do not filter if the string length is less that minimum characters
    // setting.
    if (strlen(trim($string)) < $expose_options['autocomplete_min_chars']) {
      return $matches;
    }
    // Determine fields which will be used for output.
    if (empty($expose_options['autocomplete_field']) && !empty($current_filter['name'])) {
      if ($view->getHandler($view->current_display, 'field', $filters[$filter_name]['id'])) {
        $field_names = [$filters[$filter_name]['id']];
        // Force raw data for no autocomplete field defined.
        $expose_options['autocomplete_raw_suggestion'] = 1;
        $expose_options['autocomplete_raw_dropdown'] = 1;
      }
      else {
        // Field is not set, report about it to watchdog and return empty array.
        // Field is not set, report about it to watchdog and return empty array.
        $this->loggerChannel->error('Field for autocomplete filter %label is not set in view %view, display %display', [
          '%label' => $expose_options['label'],
          '%view' => $view->id(),
          '%display' => $view->current_display,
        ]);

        return $matches;
      }
    }
    // Text field autocomplete filter.
    elseif (!empty($expose_options['autocomplete_field'])) {
      $field_names = [$expose_options['autocomplete_field']];
    }
    // For combine fields autocomplete filter.
    elseif (!empty($current_filter['fields'])) {
      $field_names = array_keys($current_filter['fields']);
    }

    // Get fields options and check field exists in this display.
    foreach ($field_names as $field_name) {
      $field_options = $view->getHandler($view->current_display, 'field', $field_name);
      if (empty($field_options)) {
        // Field not exists, report about it to watchdog and return empty array.
        $this->loggerChannel->error('Field for autocomplete filter %label not exists in view %view, display %display', [
          '%label' => $expose_options['label'],
          '%view' => $view->id(),
          '%display' => $view->current_display,
        ]);

        return $matches;
      }
    }

    // Collect exposed filter values and set them to the view.
    $view->setExposedInput($this->getExposedInput($view, $expose_options));

    // Disable cache for view, because caching autocomplete is a waste of time
    // and memory.
    $display_handler->setOption('cache', ['type' => 'none']);

    // Force limit for results.
    if (empty($expose_options['autocomplete_items'])) {
      $pager_type = 'none';
    }
    else {
      $pager_type = 'some';
    }
    $pager = [
      'type' => $pager_type,
      'options' => [
        'items_per_page' => $expose_options['autocomplete_items'],
        'offset' => 0,
      ],
    ];
    $display_handler->setOption('pager', $pager);

    // Execute view query.
    $view->preExecute();
    $view->execute();
    $view->postExecute();
    $display_handler = $view->display_handler;

    // Render field on each row and fill matches array.
    $use_raw_suggestion = !empty($expose_options['autocomplete_raw_suggestion']);
    $use_raw_dropdown = !empty($expose_options['autocomplete_raw_dropdown']);

    /** @var \Drupal\views\Plugin\views\style\StylePluginBase $style_plugin */
    $style_plugin = $display_handler->getPlugin('style');
    /** @var \Drupal\views\Plugin\views\field\FieldHandlerInterface $fields_handler */
    $fields_handler = $display_handler->getHandlers('field');

    $view->row_index = 0;

    foreach ($view->result as $index => $row) {
      $view->row_index = $index;
      // Access the field handler for your target field.
      foreach ($field_names as $field_name) {
        $rendered_field = $raw_field = '';
        // Render field only if suggestion or dropdown item not in RAW format.
        if (!$use_raw_suggestion || !$use_raw_dropdown) {
          $rendered_field = $style_plugin->getField($index, $field_name);
        }
        // Get the raw field value only if suggestion or dropdown item is in
        // RAW format.
        if ($use_raw_suggestion || $use_raw_dropdown) {
          $view_field = $fields_handler[$field_name];

          // Make sure we get the right entity.
          $view_entity = NULL;
          $field_relationship = $view_field->options['relationship'];
          if ($field_relationship === 'none') {
            $view_entity = $view->result[$index]->_entity;
          }
          elseif (!empty($view->result[$index]->_relationship_entities[$field_relationship])) {
            $view_entity = $view->result[$index]->_relationship_entities[$field_relationship];
          }
          // Check if we have the entity and its field.
          $real_field_name = $view_field->field;
          if ($view_entity && $view_entity->$real_field_name) {
            $entity = $this->entityRepository->getTranslationFromContext($view_entity);
            // Make sure we get the right entity field (value).
            $raw_field = $entity->$real_field_name->value;
            if ($is_entity_id) {
              $raw_field = $entity->id();
            }
          }
          // Get the view value, if the filter is not an entity field.
          else {
            $raw_field = $style_plugin->getFieldValue($index, $field_name);
          }

          if (!is_array($raw_field)) {
            $raw_field = [['value' => $raw_field]];
          }
          else {
            $raw_field_items = $raw_field;
            $raw_field = [];
            foreach ($raw_field_items as $raw_field_item) {
              $raw_field[] = ['value' => $raw_field_item];
            }
          }
        }

        if (empty($raw_field) && !empty($rendered_field)) {
          $raw_field = [['value' => $rendered_field]];

        }

        if (is_array($raw_field)) {
          foreach ($raw_field as $item) {
            if (isset($item['value']) && strstr(mb_strtolower($item['value']), mb_strtolower($string))) {
              $dropdown = $use_raw_dropdown ? Html::escape($item['value']) : $rendered_field;
              if ($dropdown != '') {
                if ($use_raw_suggestion) {
                  $suggestion = Unicode::truncate(Html::escape($item['value']), 128);
                }
                else {
                  $suggestion = Unicode::truncate(Xss::filter($rendered_field, []), 128);
                }
                $suggestion = Html::decodeEntities($suggestion);

                // Add a class wrapper for a few required CSS overrides.
                $matches[] = [
                  'value' => $suggestion,
                  'label' => $dropdown,
                ];
              }
            }
          }
        }
      }
    }
    unset($view->row_index);

    // @todo No results message
    // Follow https://www.drupal.org/node/2346973 issue when Drupal core will
    // provide a solution for such messages.
    if (!empty($matches)) {
      $matches = array_values(array_unique($matches, SORT_REGULAR));
    }

    return $matches;
  }

  /**
   * Collect exposed filter values for setting them to the view.
   *
   * @param \Drupal\views\ViewExecutable $view
   *   The view.
   * @param array $expose_options
   *   The options for the exposed filter.
   *
   * @return array|string[]
   *   The exposed input.
   */
  protected function getExposedInput(ViewExecutable $view, array $expose_options) {
    $display_handler = $view->display_handler;
    $filters = $display_handler->getOption('filters');

    if (!empty($expose_options['autocomplete_dependent'])) {
      $exposed_input = $view->getExposedInput();
    }
    else {
      $exposed_input = [];
      // Need to reset the default values for exposed filters.
      foreach ($display_handler->getOption('filters') as $name => $filter) {
        if (!empty($filters[$name]['exposed'])) {
          if (!empty($filter['is_grouped'])) {
            $filters[$name]['group_info']['default_group'] = 'All';
          }
          $filters[$name]['value'] = [];
        }
      }
      $display_handler->setOption('filters', $filters);
    }
    $exposed_input[$expose_options['identifier']] = "";
    return $exposed_input;
  }

}
