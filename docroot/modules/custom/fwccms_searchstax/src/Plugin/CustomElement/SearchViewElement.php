<?php

namespace Drupal\fwccms_searchstax\Plugin\CustomElement;

use Drupal\cohesion_elements\CustomElementPluginBase;
use Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException;
use Drupal\Component\Plugin\Exception\PluginNotFoundException;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Url;

/**
 * Provides a Site Studio custom element to render a Views block display.
 *
 * Site Studio Custom Element: Single select for View block displays.
 *
 * @CustomElement(
 *   id = "fwccms_searchstax_view_element",
 *   label = @Translation("Search View (Block Display)")
 * )
 */
final class SearchViewElement extends CustomElementPluginBase {

  use StringTranslationTrait;

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Static cache of dropdown options per request.
   *
   * @var array<string, string>|null
   */
  private static ?array $optionsCache = NULL;

  /**
   * Creates an instance of the plugin.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The container.
   * @param array $configuration
   *   Plugin configuration.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   *
   * @return self
   *   The created plugin instance.
   */
  public static function create(
    ContainerInterface $container,
    array $configuration,
    $plugin_id,
    $plugin_definition,
  ): self {
    /** @var self $instance */
    $instance = parent::create(
      $container,
      $configuration,
      $plugin_id,
      $plugin_definition
    );
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * Builds the element configuration fields.
   *
   * @return array
   *   A render array describing the configurable fields.
   */
  public function getFields(): array {
    $options = $this->buildDisplayOptions();

    return [
      'view_id' => [
        'title' => (string) $this->t('Drupal View (Block display)'),
        'type' => 'select',
        'options' => $options,
        'required' => TRUE,
        'validationMessage' => (string) $this->t('This field is required.'),
      ],
      'items_per_page' => [
        'title' => (string) $this->t('Items per page'),
        'type' => 'textfield',
        'placeholder' => '10',
        'validationMessage' => (string) $this->t('Enter a positive integer.'),
      ],
      'search_sort_selector' => [
        'title' => (string) $this->t('Show Sort Selector)'),
        'type' => 'select',
        'options' => [
          'search-sort-enable' => $this->t('Enable'),
          'search-sort-disable' => $this->t('Disable'),
        ],
        'default_value' => 'search-sort-enable',
        'description' => $this->t('Choose to toggle on/off sort.'),
        'required' => TRUE,
        'validationMessage' => (string) $this->t('This field is required.'),
      ],
      'view_type' => [
        'type' => 'select',
        'options' => [
          'form' => $this->t('Only Expose Form'),
          'fullview' => $this->t('Full view'),
        ],
        'title' => $this->t('View display type'),
        'default_value' => 'fullview',
        'description' => $this->t('Choose view display type.'),
        'required' => TRUE,
        'validationMessage' => (string) $this->t('This field is required.'),
      ],
      // Dependent Field (only visible for form)
      'form_action_path' => [
        'type' => 'textfield',
        'title' => $this->t('Form redirect URL'),
        'description' => $this->t('Enter a redirect url after form submit. Allowed only internal path such as /[page-url]'),
        // Define dependency using #states.
        'states' => [
          'visible' => [
            ':input[name="settings[view_type]"]' => ['value' => 'form'],
          ],
        ],
      ],
    ];
  }

  /**
   * Renders the selected Views block display.
   *
   * @param array $element_settings
   *   Element settings provided by Site Studio.
   * @param string $element_markup
   *   The markup (unused).
   * @param string $element_class
   *   The CSS class (unused).
   * @param array $element_context
   *   Contextual info (unused).
   *
   * @return array
   *   A render array for the selected view display, or empty array on failure.
   */
  public function render(
    $element_settings,
    $element_markup,
    $element_class,
    $element_context = [],
  ): array {
    $selected = (string) ($element_settings['view_id'] ?? '');
    if ($selected === '' || !str_contains($selected, ':')) {
      // Silent fail when selection is missing or malformed.
      return [];
    }

    [$view_id, $display_id] = explode(':', $selected, 2);
    $view_id = trim($view_id);
    $display_id = trim($display_id);

    $view = Views::getView($view_id);
    if (!$view || !$view->storage->getDisplay($display_id) || !$view->access($display_id)) {
      return [];
    }

    $view->setDisplay($display_id);
    $view_type = $element_settings['view_type'] ?? "fullview";
    if (!empty($view_type) && $view_type != 'form') {
      $items_per_page = (int) ($element_settings['items_per_page'] ?? 0);
      if ($items_per_page > 0) {
        $view->setItemsPerPage($items_per_page);
      }

      // Build the renderable array and set cache contexts.
      $build = $view->buildRenderable($display_id);

      $search_sort_selector = (string) ($element_settings['search_sort_selector'] ?? '');
      if (!empty($search_sort_selector)) {
        // Add class to manage the sort option show or hide.
        $build['#attributes']['class'][] = $search_sort_selector;
      }

      // We need to vary the cache by the entire query string.
      // The view already provides base cacheability;
      // we merge additional contexts
      // needed for this element's behavior.
      $cache_metadata = new CacheableMetadata();
      $cache_metadata->addCacheContexts([
        'url.query_args',
      ]);

      // Merge with existing cache metadata from the view's render array.
      $cache_metadata->applyTo($build);
    }
    else {
      $actionPath = $element_settings['form_action_path'] ?? "/";
      $build = $this->formRender($view, $actionPath);
    }

    return $build;
  }

  /**
   * Builds combined "view_id:display_id" options for Views block displays.
   *
   * @return array<string, string>
   *   An associative array of option keys to labels.
   */
  private function buildDisplayOptions(): array {
    if (self::$optionsCache !== NULL) {
      return self::$optionsCache;
    }

    $displays = ['' => (string) $this->t('- Select -')];

    try {
      $storage = $this->entityTypeManager->getStorage('view');
    }
    catch (InvalidPluginDefinitionException | PluginNotFoundException) {
      // Fail silently; return an empty option list.
      self::$optionsCache = $displays;
      return self::$optionsCache;
    }

    // Only enabled views; respect entity access when listing options.
    $ids = $storage->getQuery()
      ->condition('status', 1)
      ->accessCheck(TRUE)
      ->execute();

    if (!$ids) {
      self::$optionsCache = $displays;
      return self::$optionsCache;
    }

    /** @var \Drupal\views\Entity\View[] $views */
    $views = $storage->loadMultiple($ids);

    foreach ($views as $view) {
      // Only include Views that use a Search API index as their base table.
      $base_table = $view->get('base_table') ?? '';
      if (!str_starts_with($base_table, 'search_api_index_')) {
        continue;
      }

      $view_label = $view->label() ?: $view->id();
      $display_configs = (array) $view->get('display');

      foreach ($display_configs as $display_id => $display) {
        if (($display['display_plugin'] ?? NULL) !== 'block') {
          continue;
        }

        $display_id = (string) ($display['id'] ?? $display_id);
        if ($display_id === '') {
          continue;
        }

        $key = $view->id() . ':' . $display_id;
        $title = (string) ($display['display_title'] ?? '');
        $default_title = (string) $this->t('Block');
        $description = $display['display_options']['block_description'] ?? NULL;

        $parts = array_unique(array_filter([
          $view_label,
          ($title !== $default_title) ? $title : '',
          is_string($description) ? $description : NULL,
        ]));

        $displays[$key] = implode(' - ', $parts) . ' (' . $key . ')';
      }
    }

    // Keep empty option at top, sort the rest naturally.
    $empty = ['' => $displays['']];
    unset($displays['']);
    asort($displays, SORT_NATURAL);
    self::$optionsCache = $empty + $displays;

    return self::$optionsCache;
  }

  /**
   * Normalizes a user-entered path for Url::fromUserInput().
   *
   * @param string|null $path
   *   User-entered path.
   *
   * @return string
   *   A non-empty string that starts with '/', '?', or '#'.
   */
  private function normalizeUserInputPath(?string $path): string {
    $path = trim((string) ($path ?? ''));

    if ($path === '') {
      return '/';
    }

    $first = $path[0];
    if ($first !== '/' && $first !== '?' && $first !== '#') {
      $path = '/' . $path;
    }

    return $path;
  }

  /**
   * Builds the form array with a passed View object and path string.
   *
   * @param \Drupal\views\ViewExecutable|null $view
   *   (required) The view object obtained from Views::getView().
   * @param string|null $actionPath
   *   (optional) The path as a string.
   *
   * @return array
   *   The form as a renderable array.
   */
  public function formRender($view, $actionPath): array {
    if (!$view) {
      return [];
    }

    $view->initHandlers();

    // Get the exposed form plugin.
    $exposed_form_plugin = $view->display_handler->getPlugin('exposed_form');
    if (!$exposed_form_plugin) {
      return [];
    }

    // Render the form.
    // Passing TRUE forces the rendering of the form array.
    $form = $exposed_form_plugin->renderExposedForm(TRUE);

    // Normalize user input to avoid InvalidArgumentException.
    $safe_action_path = $this->normalizeUserInputPath(
      is_string($actionPath) ? $actionPath : NULL
    );

    // Generate the relative URL with current language prefix.
    $form['#action'] = Url::fromUserInput($safe_action_path)->toString();

    return $form;
  }

}
