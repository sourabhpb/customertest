<?php

declare(strict_types=1);

namespace Drupal\fwccms_searchstax\EventSubscriber;

use Drupal\search_api\Query\QueryInterface;
use Drupal\search_api\Query\ResultSetInterface;
use Drupal\search_api_solr\Event\PostExtractResultsEvent;
use Drupal\searchstax\Service\SearchStaxServiceInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Listens to events dispatched by the Search API Solr module.
 */
final class SearchSubscriber implements EventSubscriberInterface {

  /**
   * The SearchStax utility service.
   */
  protected SearchStaxServiceInterface $searchStaxUtilityService;

  /**
   * The request stack.
   */
  protected RequestStack $requestStack;

  /**
   * Logger for the module.
   */
  protected LoggerInterface $logger;

  /**
   * Constructs a new class instance.
   *
   * @param \Drupal\searchstax\Service\SearchStaxServiceInterface|null $searchStaxUtilityService
   *   The searchstax utility service object.
   * @param \Symfony\Component\HttpFoundation\RequestStack|null $requestStack
   *   The request stack.
   * @param \Psr\Log\LoggerInterface|null $logger
   *   The logger service.
   */
  public function __construct(?SearchStaxServiceInterface $searchStaxUtilityService = NULL, ?RequestStack $requestStack = NULL, ?LoggerInterface $logger = NULL) {
    $this->searchStaxUtilityService = $searchStaxUtilityService;
    $this->requestStack = $requestStack;
    $this->logger = $logger;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $listeners = [];
    $listeners[PostExtractResultsEvent::class] = ['onPostExtractResults'];
    return $listeners;
  }

  /**
   * Auto-retry with spellcheck suggestions when no results found.
   *
   * @param \Drupal\search_api_solr\Event\PostExtractResultsEvent $event
   *   The PostExtractResultsEvent.
   */
  public function onPostExtractResults(PostExtractResultsEvent $event): void {
    try {
      $result_set = $event->getSearchApiResultSet();
      $query = $event->getSearchApiQuery();

      if (!$this->shouldRetryQuery($query, $result_set)) {
        return;
      }

      $spellcheck_data = $this->getSpellcheckData($result_set, $event);
      if (empty($spellcheck_data)) {
        return;
      }

      $suggested_phrase = $this->getCorrectedPhrase($spellcheck_data, $query);
      if (empty($suggested_phrase)) {
        return;
      }

      // Remember original keys for UI (views plugin will read this).
      $original_keys = $query->getOriginalKeys();

      /** @var \Drupal\search_api\Query\QueryInterface $spellcheck_query */
      $spellcheck_query = $query->getOriginalQuery();
      // This is a retry query, mark it as such so we don't end up in loops.
      $spellcheck_query->setOption('searchstax_spellcheck_retry', TRUE);
      // Update the keys with the new suggested phrase.
      $spellcheck_query->keys($suggested_phrase);

      // Execute retry.
      $spellcheck_query->execute();
      $new_results = $spellcheck_query->getResults();

      if (!$new_results || $new_results->getResultCount() === 0) {
        return;
      }

      // Populate the original result set with the new results (original had 0).
      foreach ($new_results->getResultItems() as $item) {
        $result_set->addResultItem($item);
      }
      $result_set->setResultCount($new_results->getResultCount());

      // Add a small helper extra telling the UI what happened.
      $result_set->setExtraData('searchstax_spellchecked', [
        'original_keys' => $original_keys,
        'suggestion' => $suggested_phrase,
      ]);
    }
    catch (\Throwable $e) {
      $this->logger->error($e->getMessage());
    }
  }

  /**
   * Determines if spellcheck retry should be attempted.
   *
   * @param \Drupal\search_api\Query\QueryInterface $query
   *   The Search API query.
   * @param \Drupal\search_api\Query\ResultSetInterface $result_set
   *   The Search API result set.
   *
   * @return bool
   *   TRUE if retry should be attempted, FALSE otherwise.
   */
  protected function shouldRetryQuery(QueryInterface $query, ResultSetInterface $result_set): bool {
    // Has results already.
    if ($result_set->getResultCount() > 0) {
      return FALSE;
    }

    // Already retried (per-query flag).
    if ($query->getOption('searchstax_spellcheck_retry', FALSE)) {
      return FALSE;
    }

    // User explicitly requested original search.
    $request = $this->requestStack->getCurrentRequest();
    if ($request && $request->query->get('searchstax_force_original')) {
      return FALSE;
    }

    return TRUE;
  }

  /**
   * Gets spellcheck data from result set or raw Solarium response.
   *
   * @param \Drupal\search_api\Query\ResultSetInterface $result_set
   *   The Search API result set.
   * @param \Drupal\search_api_solr\Event\PostExtractResultsEvent $event
   *   The PostExtractResultsEvent.
   *
   * @return array
   *   The spellcheck data array, or empty array if none found.
   */
  protected function getSpellCheckData(ResultSetInterface $result_set, PostExtractResultsEvent $event): array {
    // Try Search API extracted data first.
    $spell = $result_set->getExtraData('search_api_spellcheck') ?: [];

    // Fallback to raw Solarium data.
    if (empty($spell)) {
      $solarium = $event->getSolariumResult();
      if ($solarium && method_exists($solarium, 'getData')) {
        $data = $solarium->getData();
        $spell = $data['spellcheck'] ?? [];
      }
    }

    return $spell;
  }

  /**
   * Extracts the corrected phrase from spellcheck data.
   *
   * Priority:
   * 1. Collation (Solr's suggested complete phrase).
   * 2. Build from individual term suggestions.
   *
   * @param array $spellcheck_data
   *   The spellcheck data array.
   * @param \Drupal\search_api\Query\QueryInterface $query
   *   The Search API query.
   *
   * @return string|null
   *   The corrected phrase, or NULL if none could be constructed.
   */
  protected function getCorrectedPhrase(array $spellcheck_data, QueryInterface $query): ?string {
    // Extract collation from alternating array format.
    // Format: ['collation', 'corrected phrase', ...].
    $collations = $spellcheck_data['collations'] ?? [];
    if (!empty($collations)) {
      // Find the first non-'collation' string value.
      foreach ($collations as $collation) {
        if (is_string($collation) && $collation !== 'collation') {
          return $collation;
        }
      }
    }

    // Build corrected phrase from individual suggestions.
    $suggestions = $spellcheck_data['suggestions'] ?? [];
    if (empty($suggestions)) {
      return NULL;
    }

    $corrections = [];
    for ($i = 0; $i < count($suggestions); $i += 2) {
      $term = (string) $suggestions[$i];
      $data = $suggestions[$i + 1];

      if ($correction = $data['suggestion'][0] ?? NULL) {
        $corrections[strtolower($term)] = $correction;
        continue;
      }
    }

    $original_keys = $query->getOriginalKeys();
    $original = is_array($original_keys)
      ? implode(' ', $original_keys)
      : (string) $original_keys;

    $tokens = preg_split('/\s+/', trim($original), -1, PREG_SPLIT_NO_EMPTY);

    $corrected = array_map(function ($token) use ($corrections) {
      $lower = strtolower($token);
      return $corrections[$lower] ?? $token;
    }, $tokens);

    return implode(' ', $corrected);
  }

}
