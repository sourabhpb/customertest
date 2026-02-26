<?php

namespace Drupal\Tests\fwccms_geoip\Unit;

use Drupal\fwccms_geoip\GeoipLanguageResolver;
use Drupal\Tests\UnitTestCase;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Unit tests for GeoipLanguageResolver service.
 *
 * @group fwccms_geoip
 * @coversDefaultClass \Drupal\fwccms_geoip\GeoipLanguageResolver
 */
class GeoipLanguageResolverTest extends UnitTestCase {

  /**
   * The config factory mock.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $configFactory;

  /**
   * The request stack mock.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $requestStack;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->requestStack = new RequestStack();
  }

  /**
   * Creates a resolver instance with given config.
   *
   * @param array $config
   *   Configuration array.
   *
   * @return \Drupal\fwccms_geoip\GeoipLanguageResolver
   *   The resolver instance.
   */
  protected function createResolver(array $config): GeoipLanguageResolver {
    $configObject = $this->createMock(ImmutableConfig::class);
    $configObject->method('get')
      ->willReturnCallback(function ($key) use ($config) {
        return $config[$key] ?? NULL;
      });

    $this->configFactory->method('get')
      ->with('fwccms_geoip.settings')
      ->willReturn($configObject);

    return new GeoipLanguageResolver($this->configFactory, $this->requestStack);
  }

  /**
   * Creates a request with the specified country header.
   *
   * @param string $country_code
   *   The country code to set in the header.
   * @param string $header_name
   *   The header name (default: X-Geo-Country).
   */
  protected function setRequestCountry(string $country_code, string $header_name = 'X-Geo-Country'): void {
    $request = new Request();
    $request->headers->set($header_name, $country_code);
    $this->requestStack->push($request);
  }

  /**
   * Tests getting country code from header.
   *
   * @covers ::getCountryCode
   */
  public function testGetCountryCode(): void {
    $this->setRequestCountry('US');
    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [],
    ]);

    $this->assertEquals('US', $resolver->getCountryCode());
  }

  /**
   * Tests getting country code with custom header name.
   *
   * @covers ::getCountryCode
   */
  public function testGetCountryCodeCustomHeader(): void {
    $this->setRequestCountry('GB', 'X-Custom-Country');
    $resolver = $this->createResolver([
      'geoip_header' => 'X-Custom-Country',
      'default_language' => 'en',
      'country_language_mappings' => [],
    ]);

    $this->assertEquals('GB', $resolver->getCountryCode());
  }

  /**
   * Tests getting country code when header is missing.
   *
   * @covers ::getCountryCode
   */
  public function testGetCountryCodeMissing(): void {
    $request = new Request();
    $this->requestStack->push($request);

    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [],
    ]);

    $this->assertNull($resolver->getCountryCode());
  }

  /**
   * Tests resolving to default language when no country code.
   *
   * @covers ::resolveLanguage
   */
  public function testResolveLanguageDefault(): void {
    $request = new Request();
    $this->requestStack->push($request);

    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [],
    ]);

    $this->assertEquals('en', $resolver->resolveLanguage());
  }

  /**
   * Tests resolving language with single country mapping.
   *
   * @covers ::resolveLanguage
   */
  public function testResolveLanguageSingleMapping(): void {
    $this->setRequestCountry('GB');

    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [
        [
          'countries' => ['GB'],
          'language' => 'en-gb',
        ],
      ],
    ]);

    $this->assertEquals('en-gb', $resolver->resolveLanguage());
  }

  /**
   * Tests resolving language with multiple country mappings.
   *
   * @covers ::resolveLanguage
   */
  public function testResolveLanguageMultipleCountries(): void {
    $mappings = [
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [
        [
          'countries' => ['GB', 'IE'],
          'language' => 'en-gb',
        ],
        [
          'countries' => ['US', 'CA'],
          'language' => 'en-us',
        ],
        [
          'countries' => ['DE', 'AT', 'CH'],
          'language' => 'de',
        ],
      ],
    ];

    // Test UK.
    $this->setRequestCountry('GB');
    $resolver = $this->createResolver($mappings);
    $this->assertEquals('en-gb', $resolver->resolveLanguage());

    // Test Ireland - need new request stack.
    $this->requestStack = new RequestStack();
    $this->setRequestCountry('IE');
    $resolver = $this->createResolver($mappings);
    $this->assertEquals('en-gb', $resolver->resolveLanguage());

    // Test US - need new request stack.
    $this->requestStack = new RequestStack();
    $this->setRequestCountry('US');
    $resolver = $this->createResolver($mappings);
    $this->assertEquals('en-us', $resolver->resolveLanguage());

    // Test Germany - need new request stack.
    $this->requestStack = new RequestStack();
    $this->setRequestCountry('DE');
    $resolver = $this->createResolver($mappings);
    $this->assertEquals('de', $resolver->resolveLanguage());
  }

  /**
   * Tests resolving to default when country not in mappings.
   *
   * @covers ::resolveLanguage
   */
  public function testResolveLanguageUnmappedCountry(): void {
    $this->setRequestCountry('JP');

    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [
        [
          'countries' => ['GB', 'IE'],
          'language' => 'en-gb',
        ],
        [
          'countries' => ['US', 'CA'],
          'language' => 'en-us',
        ],
      ],
    ]);

    $this->assertEquals('en', $resolver->resolveLanguage());
  }

  /**
   * Tests resolving language with all EU countries.
   *
   * @covers ::resolveLanguage
   */
  public function testResolveLanguageEuCountries(): void {
    $eu_countries = [
      'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
      'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
      'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
    ];

    $mappings = [
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [
        [
          'countries' => $eu_countries,
          'language' => 'eu-en',
        ],
      ],
    ];

    // Test a few EU countries.
    $test_countries = ['DE', 'FR', 'ES', 'IT', 'PT', 'SE'];
    foreach ($test_countries as $country) {
      $this->requestStack = new RequestStack();
      $this->setRequestCountry($country);
      $resolver = $this->createResolver($mappings);
      $this->assertEquals('eu-en', $resolver->resolveLanguage(), "Failed for country: $country");
    }
  }

  /**
   * Tests requiresRegionSelection method.
   *
   * @covers ::requiresRegionSelection
   */
  public function testRequiresRegionSelection(): void {
    $this->setRequestCountry('GB');

    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [
        [
          'countries' => ['GB', 'IE'],
          'language' => 'en-gb',
        ],
      ],
    ]);

    // Should require selection for mapped countries.
    $this->assertTrue($resolver->requiresRegionSelection());

    // Should not require selection for unmapped countries.
    $this->requestStack = new RequestStack();
    $this->setRequestCountry('US');
    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [
        [
          'countries' => ['GB', 'IE'],
          'language' => 'en-gb',
        ],
      ],
    ]);
    $this->assertFalse($resolver->requiresRegionSelection());
  }

  /**
   * Tests country code is case insensitive.
   *
   * @covers ::getCountryCode
   * @covers ::resolveLanguage
   */
  public function testCountryCodeCaseInsensitive(): void {
    $this->setRequestCountry('gb');

    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [
        [
          'countries' => ['GB'],
          'language' => 'en-gb',
        ],
      ],
    ]);

    // Should normalize to uppercase.
    $this->assertEquals('GB', $resolver->getCountryCode());
    $this->assertEquals('en-gb', $resolver->resolveLanguage());
  }

  /**
   * Tests passing country code directly to resolveLanguage.
   *
   * @covers ::resolveLanguage
   */
  public function testResolveLanguageWithProvidedCountryCode(): void {
    $request = new Request();
    $this->requestStack->push($request);

    $resolver = $this->createResolver([
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'country_language_mappings' => [
        [
          'countries' => ['GB'],
          'language' => 'en-gb',
        ],
        [
          'countries' => ['US'],
          'language' => 'en-us',
        ],
      ],
    ]);

    // Test providing different country codes directly.
    $this->assertEquals('en-gb', $resolver->resolveLanguage('GB'));
    $this->assertEquals('en-us', $resolver->resolveLanguage('US'));
    $this->assertEquals('en', $resolver->resolveLanguage('JP'));
  }

}
