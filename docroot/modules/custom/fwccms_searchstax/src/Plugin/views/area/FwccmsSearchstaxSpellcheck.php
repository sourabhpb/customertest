<?php

namespace Drupal\fwccms_searchstax\Plugin\views\area;

use Drupal\Core\Url;
use Drupal\Component\Utility\Html;
use Drupal\search_api\Plugin\views\filter\SearchApiFulltext;
use Drupal\views\Attribute\ViewsArea;
use Drupal\views\Plugin\views\area\AreaPluginBase;

/**
 * Views area for spellcheck summary.
 *
 * @ingroup views_area_handlers
 */
#[ViewsArea("fwccms_searchstax_spellcheck")]
class FwccmsSearchstaxSpellcheck extends AreaPluginBase {

  /**
   * {@inheritdoc}
   */
  public function render($empty = FALSE) {
    // Try to obtain the Search API query's ResultSet extra data.
    /** @var \Drupal\search_api\Query\ResultSetInterface $result */
    $results = $this->query->getSearchApiResults();
    $count = $results->getResultCount() ?? 0;

    $options = $this->options;
    // Display nothing if no results unless configured otherwise.
    if (!$options['empty'] && $count === 0) {
      return [];
    }

    if ($results) {
      $spell_info = $results->getExtraData('searchstax_spellchecked');
    }

    $filter_field_key = $this->getFilterFieldKey();
    $exposed_input = $this->view->getExposedInput();
    $original_keys = $exposed_input[$filter_field_key] ?? '';
    $start = $count ? 1 : 0;
    $end = $count;
    $escaped_original = Html::escape($original_keys);

    // If we don't have any spellcheck info, return a generic message.
    if (empty($spell_info) || !is_array($spell_info)) {
      // Nothing to show; render nothing.
      $markup = $this->t('Showing %start - %end of %total results for "%original".', [
        '%start' => $start,
        '%end' => $end,
        '%total' => $end,
        '%original' => $escaped_original,
      ]);

      return [
        '#type' => 'markup',
        '#markup' => $markup,
        '#allowed_tags' => ['a'],
      ];
    }

    $suggestion = $spell_info['suggestion'] ?? '';

    // Build "Search instead for" link by keeping current query params and
    // swapping the search keys to the original misspelled value. Many Search
    // API Views setups use 'keys' as the exposed fulltext parameter.
    if ($this->view->hasUrl()) {
      $path = '/' . $this->view->getUrl()->getInternalPath();
    }
    else {
      $path = \Drupal::service('path.current')->getPath();
    }
    $current_path = $path;
    $query_params = [];
    $query_params[$filter_field_key] = $original_keys;
    // If the user clicks "Search instead for", tell the subscriber not to
    // auto-retry with the spell-checked phrase.
    $query_params['searchstax_force_original'] = '1';

    $url = Url::fromUserInput($current_path, ['query' => $query_params])->toString();

    $escaped_suggestion = Html::escape($suggestion);

    $markup = $this->t('Showing %start - %end of %total results for "%suggestion". Search instead for <a href=":url">%original</a>', [
      '%start' => $start,
      '%end' => $end,
      '%total' => $end,
      '%suggestion' => $escaped_suggestion,
      ':url' => $url,
      '%original' => $escaped_original,
    ]);

    return [
      '#type' => 'markup',
      '#markup' => $markup,
      '#allowed_tags' => ['a'],
    ];
  }

  /**
   * Gets the filter field key for the current view.
   *
   * Having multiple full text search filters are currently not supported.
   *
   * @return string
   *   The filter field key.
   */
  protected function getFilterFieldKey() {
    $field_key = NULL;

    $filters = $this->view->filter;
    foreach ($filters as $filter) {
      if (!isset($field_key)) {
        if ($filter instanceof SearchApiFulltext && $filter->isExposed()) {
          $exposed_info = $filter->exposedInfo();
          $field_key = $exposed_info['value'];
        }
      }
    }

    return $field_key;
  }

}
