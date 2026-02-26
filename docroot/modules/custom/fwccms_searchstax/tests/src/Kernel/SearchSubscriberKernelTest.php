<?php

namespace Drupal\Tests\fwccms_searchstax\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\search_api\Query\QueryInterface;
use Drupal\search_api\Query\ResultSetInterface;
use Drupal\search_api_solr\Event\PostExtractResultsEvent;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Kernel tests for the SearchSubscriber spellcheck retry logic.
 *
 * @covers \Drupal\fwccms_searchstax\EventSubscriber\SearchSubscriber
 * @group fwccms_searchstax
 */
final class SearchSubscriberKernelTest extends KernelTestBase {

  /**
   * Modules to enable.
   *
   * @var array
   */
  protected static $modules = [
    'system',
    'user',
    'views',
    'search_api',
    'search_api_solr',
    'searchstax',
    'fwccms_searchstax',
  ];

  /**
   * Sets up the environment for each test.
   */
  protected function setUp(): void {
    parent::setUp();

    // Push a request onto the stack to avoid deprecation warnings.
    $request = Request::create('/search');
    $request->setSession(new Session(new MockArraySessionStorage()));
    $this->container->get('request_stack')->push($request);
  }

  /**
   * Tests that retry does not happen when results already exist.
   */
  public function testNoRetryWhenResultsExist(): void {
    $subscriber = $this->container->get('fwccms_searchstax.solr_event_subscriber');

    /** @var \Drupal\search_api\Query\QueryInterface|MockObject $query */
    $query = $this->createMock(QueryInterface::class);
    /** @var \Drupal\search_api\Query\ResultSetInterface|MockObject $result_set */
    $result_set = $this->createMock(ResultSetInterface::class);

    // Result set has results.
    $result_set->method('getResultCount')->willReturn(5);

    $event = new PostExtractResultsEvent($result_set, $query, NULL);

    // Should not call getOption or getExtraData.
    $query->expects($this->never())->method('getOption');
    $result_set->expects($this->never())->method('getExtraData');

    $subscriber->onPostExtractResults($event);
  }

  /**
   * Tests that retry does not happen when already retried.
   */
  public function testNoRetryWhenAlreadyRetried(): void {
    $subscriber = $this->container->get('fwccms_searchstax.solr_event_subscriber');

    /** @var \Drupal\search_api\Query\QueryInterface|MockObject $query */
    $query = $this->createMock(QueryInterface::class);
    /** @var \Drupal\search_api\Query\ResultSetInterface|MockObject $result_set */
    $result_set = $this->createMock(ResultSetInterface::class);

    $result_set->method('getResultCount')->willReturn(0);
    // Query has already been retried.
    $query->method('getOption')
      ->willReturnCallback(function ($key, $default) {
        if ($key === 'searchstax_spellcheck_retry') {
          return TRUE;
        }
        return $default;
      });

    $event = new PostExtractResultsEvent($result_set, $query, NULL);

    // Should not attempt to get spellcheck data.
    $result_set->expects($this->never())->method('getExtraData');

    $subscriber->onPostExtractResults($event);
  }

  /**
   * Tests that retry does not happen when spellcheck data is missing.
   */
  public function testNoRetryWhenNoSpellcheckData(): void {
    $subscriber = $this->container->get('fwccms_searchstax.solr_event_subscriber');

    /** @var \Drupal\search_api\Query\QueryInterface|MockObject $query */
    $query = $this->createMock(QueryInterface::class);
    /** @var \Drupal\search_api\Query\ResultSetInterface|MockObject $result_set */
    $result_set = $this->createMock(ResultSetInterface::class);

    $result_set->method('getResultCount')->willReturn(0);
    $query->method('getOption')
      ->willReturnCallback(function ($key, $default) {
        if ($key === 'searchstax_spellcheck_retry') {
          return FALSE;
        }
        return $default;
      });

    // No spellcheck data available.
    $result_set->method('getExtraData')
      ->willReturnCallback(function ($key) {
        return [];
      });

    $event = new PostExtractResultsEvent($result_set, $query, NULL);

    // Should not call getOriginalKeys.
    $query->expects($this->never())->method('getOriginalKeys');

    $subscriber->onPostExtractResults($event);
  }

  /**
   * Tests original result set is not modified when retry yields no results.
   */
  public function testNoUpdateWhenRetryYieldsNoResults(): void {
    $subscriber = $this->container->get('fwccms_searchstax.solr_event_subscriber');

    /** @var \Drupal\search_api\Query\QueryInterface|MockObject $query */
    $query = $this->createMock(QueryInterface::class);
    /** @var \Drupal\search_api\Query\ResultSetInterface|MockObject $result_set */
    $result_set = $this->createMock(ResultSetInterface::class);

    $result_set->method('getResultCount')->willReturn(0);
    $query->method('getOption')
      ->willReturnCallback(function ($key, $default) {
        if ($key === 'searchstax_spellcheck_retry') {
          return FALSE;
        }
        return $default;
      });
    $query->method('getOriginalKeys')->willReturn(['test']);

    $spell_data = ['collations' => ['collation', 'test']];
    $result_set->method('getExtraData')
      ->willReturnCallback(function ($key) use ($spell_data) {
        if ($key === 'search_api_spellcheck') {
          return $spell_data;
        }
        return NULL;
      });

    $retry_query = $this->createMock(QueryInterface::class);
    $retry_query->expects($this->once())->method('setOption')->willReturnSelf();
    $retry_query->expects($this->once())->method('keys')->with('test')->willReturnSelf();
    $retry_query->expects($this->once())->method('execute')->willReturnSelf();

    // Retry returns empty results.
    $empty_results = $this->createMock(ResultSetInterface::class);
    $empty_results->method('getResultCount')->willReturn(0);
    $empty_results->method('getResultItems')->willReturn([]);
    $retry_query->method('getResults')->willReturn($empty_results);

    $query->method('getOriginalQuery')->willReturn($retry_query);

    $event = new PostExtractResultsEvent($result_set, $query, NULL);

    // Should not modify original result set when retry yields nothing.
    $result_set->expects($this->never())->method('addResultItem');
    $result_set->expects($this->never())->method('setResultCount');
    // Note: setExtraData might still be called to record the attempt.
    $subscriber->onPostExtractResults($event);
  }

}
