<?php

namespace Drupal\Tests\fwccms_searchstax\Unit;

use Symfony\Component\HttpFoundation\Request;
use Drupal\Tests\UnitTestCase;
use Drupal\fwccms_searchstax\EventSubscriber\SearchSubscriber;
use Drupal\searchstax\Service\SearchStaxServiceInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Drupal\search_api\Query\QueryInterface;
use Drupal\search_api\Query\ResultSetInterface;

/**
 * Unit tests for the SearchSubscriber helper logic.
 *
 * @covers \Drupal\fwccms_searchstax\EventSubscriber\SearchSubscriber
 *
 * @group fwccms_searchstax
 */
class SearchSubscriberTest extends UnitTestCase {

  /**
   * SearchStax service mock.
   *
   * @var \Drupal\searchstax\Service\SearchStaxServiceInterface|MockObject
   */
  protected $serviceMock;

  /**
   * Request stack mock.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack|MockObject
   */
  protected $requestStack;

  /**
   * Logger mock.
   *
   * @var \Psr\Log\LoggerInterface|MockObject
   */
  protected $logger;

  /**
   * Setup test environment.
   */
  protected function setUp(): void {
    parent::setUp();
    $this->serviceMock = $this->createMock(SearchStaxServiceInterface::class);
    $this->requestStack = $this->createMock(RequestStack::class);
    $this->logger = $this->createMock(LoggerInterface::class);
  }

  /**
   * Create the SearchSubscriber instance.
   */
  protected function createSubscriber(): SearchSubscriber {
    return new SearchSubscriber($this->serviceMock, $this->requestStack, $this->logger);
  }

  /**
   * Tests the early return conditions of shouldRetryQuery().
   */
  public function testShouldRetryQueryEarlyReturns(): void {
    $subscriber = $this->createSubscriber();

    $query = $this->createMock(QueryInterface::class);
    $result_set = $this->createMock(ResultSetInterface::class);

    // Case: results > 0 -> no retry.
    $result_set->method('getResultCount')->willReturn(5);

    $ref = new \ReflectionMethod($subscriber, 'shouldRetryQuery');
    $ref->setAccessible(TRUE);
    $this->assertFalse($ref->invoke($subscriber, $query, $result_set));

    // Case: already retried flag set on query.
    $result_set->method('getResultCount')->willReturn(0);
    $query->method('getOption')->with('searchstax_spellcheck_retry', FALSE)->willReturn(TRUE);
    $this->assertFalse($ref->invoke($subscriber, $query, $result_set));

    // Case: request has force flag.
    $query = $this->createMock(QueryInterface::class);
    $query->method('getOption')->with('searchstax_spellcheck_retry', FALSE)->willReturn(FALSE);
    $result_set->method('getResultCount')->willReturn(0);

    $request = new Request([], [], [], [], [], [], NULL);
    $request->query->set('searchstax_force_original', '1');
    $this->requestStack->method('getCurrentRequest')->willReturn($request);

    $this->assertFalse($ref->invoke($subscriber, $query, $result_set));
  }

  /**
   * Tests getCorrectedPhrase() method with various spellcheck data inputs.
   */
  public function testGetCorrectedPhraseUsesCollationAndSuggestions(): void {
    $subscriber = $this->createSubscriber();

    $query = $this->createMock(QueryInterface::class);
    $query->method('getOriginalKeys')->willReturn('cokie polcy');

    // Collations present (alternating array form).
    $spell_data = [
      'collations' => ['collation', 'cookie policy'],
    ];
    $ref = new \ReflectionMethod($subscriber, 'getCorrectedPhrase');
    $ref->setAccessible(TRUE);
    $this->assertSame('cookie policy', $ref->invoke($subscriber, $spell_data, $query));

    // No collation -> build from suggestions flat alternating format.
    $spell_data = [
      'suggestions' => [
        0 => 'cokie',
        1 => [
          'numFound' => 1,
          'startOffset' => 0,
          'endOffset' => 5,
          'suggestion' => ['cookie'],
        ],
        2 => 'polcy',
        3 => [
          'numFound' => 1,
          'startOffset' => 6,
          'endOffset' => 11,
          'suggestion' => ['policy'],
        ],
      ],
    ];
    $query->method('getOriginalKeys')->willReturn(['cokie', 'polcy']);
    $this->assertSame('cookie policy', $ref->invoke($subscriber, $spell_data, $query));
  }

}
