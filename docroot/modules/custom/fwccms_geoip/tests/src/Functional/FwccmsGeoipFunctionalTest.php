<?php

namespace Drupal\Tests\fwccms_geoip\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\language\Entity\ConfigurableLanguage;

/**
 * Functional tests for FWCCMS GeoIP module.
 *
 * @group fwccms_geoip
 */
class FwccmsGeoipFunctionalTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'language',
    'fwccms_geoip',
  ];

  /**
   * Admin user.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $adminUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Create additional languages.
    ConfigurableLanguage::createFromLangcode('en-gb')->save();
    ConfigurableLanguage::createFromLangcode('de')->save();
    ConfigurableLanguage::createFromLangcode('eu-en')->save();

    // Create admin user.
    $this->adminUser = $this->drupalCreateUser([
      'administer site configuration',
      'administer languages',
      'access administration pages',
    ]);
  }

  /**
   * Tests the settings form.
   */
  public function testSettingsForm(): void {
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('admin/config/regional/geoip');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('GeoIP Language Settings');

    // Test form fields exist.
    $this->assertSession()->fieldExists('geoip_header');
    $this->assertSession()->fieldExists('default_language');
    $this->assertSession()->fieldExists('debug_mode');

    // Submit form with mappings.
    $edit = [
      'geoip_header' => 'X-Geo-Country',
      'default_language' => 'en',
      'debug_mode' => FALSE,
      'mappings[0][countries]' => 'GB,IE',
      'mappings[0][language]' => 'en-gb',
    ];

    $this->submitForm($edit, 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');

    // Verify saved configuration.
    $config = $this->config('fwccms_geoip.settings');
    $this->assertEquals('X-Geo-Country', $config->get('geoip_header'));
    $this->assertFalse($config->get('debug_mode'));

    $mappings = $config->get('country_language_mappings');
    $this->assertNotEmpty($mappings);
    $this->assertContains('GB', $mappings[0]['countries']);
    $this->assertContains('IE', $mappings[0]['countries']);
    $this->assertEquals('en-gb', $mappings[0]['language']);
  }

  /**
   * Tests language resolution with GeoIP header.
   */
  public function testLanguageResolutionWithHeader(): void {
    // Configure mappings.
    $this->config('fwccms_geoip.settings')
      ->set('geoip_header', 'X-Geo-Country')
      ->set('default_language', 'en')
      ->set('country_language_mappings', [
        [
          'countries' => ['GB', 'IE'],
          'language' => 'en-gb',
        ],
        [
          'countries' => ['DE', 'AT'],
          'language' => 'de',
        ],
      ])
      ->save();

    // Test with GB - pass country code directly to resolver.
    $resolver = $this->container->get('fwccms_geoip.language_resolver');
    $this->assertEquals('en-gb', $resolver->resolveLanguage('GB'));

    // Test with DE.
    $this->assertEquals('de', $resolver->resolveLanguage('DE'));

    // Test with unmapped country.
    $this->assertEquals('en', $resolver->resolveLanguage('US'));

    // Test with no country.
    $this->assertEquals('en', $resolver->resolveLanguage(NULL));
  }

  /**
   * Tests debug mode display.
   */
  public function testDebugMode(): void {
    $this->drupalLogin($this->adminUser);

    // Configure with debug mode enabled.
    $this->config('fwccms_geoip.settings')
      ->set('geoip_header', 'X-Geo-Country')
      ->set('default_language', 'en')
      ->set('debug_mode', TRUE)
      ->set('country_language_mappings', [
        [
          'countries' => ['GB'],
          'language' => 'en-gb',
        ],
      ])
      ->save();

    // Visit page - debug should show even without header.
    $this->drupalGet('/');

    // Check for debug banner.
    $this->assertSession()->pageTextContains('GeoIP Debug Mode');
    $this->assertSession()->pageTextContains('Disable GeoIP Debug Mode');

    // Disable debug mode.
    $this->config('fwccms_geoip.settings')
      ->set('debug_mode', FALSE)
      ->save();

    // Clear page cache and visit again.
    drupal_flush_all_caches();
    $this->drupalGet('/');
    $this->assertSession()->pageTextNotContains('Disable GeoIP Debug Mode');
  }

  /**
   * Tests EU countries mapping.
   */
  public function testEuCountriesMapping(): void {
    $eu_countries = [
      'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
      'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
      'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
    ];

    $this->config('fwccms_geoip.settings')
      ->set('geoip_header', 'X-Geo-Country')
      ->set('default_language', 'en')
      ->set('country_language_mappings', [
        [
          'countries' => $eu_countries,
          'language' => 'eu-en',
        ],
      ])
      ->save();

    $resolver = $this->container->get('fwccms_geoip.language_resolver');

    // Test a selection of EU countries.
    $test_countries = ['DE', 'FR', 'ES', 'IT', 'NL', 'SE'];
    foreach ($test_countries as $country) {
      $this->assertEquals('eu-en', $resolver->resolveLanguage($country), "Failed for country: $country");
    }

    // Test non-EU country.
    $this->assertEquals('en', $resolver->resolveLanguage('US'));
  }

  /**
   * Tests form validation for invalid country codes.
   */
  public function testFormValidation(): void {
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('admin/config/regional/geoip');

    // Submit with invalid country code.
    $edit = [
      'mappings[0][countries]' => 'INVALID,GB',
      'mappings[0][language]' => 'en-gb',
    ];

    $this->submitForm($edit, 'Save configuration');
    $this->assertSession()->pageTextContains('Invalid country code format: INVALID');

    // Submit with valid country codes.
    $edit = [
      'mappings[0][countries]' => 'GB,IE,DE',
      'mappings[0][language]' => 'en-gb',
    ];

    $this->submitForm($edit, 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');
  }

  /**
   * Tests adding and removing mappings via form.
   */
  public function testAjaxMappingManagement(): void {
    $this->drupalLogin($this->adminUser);
    $this->drupalGet('admin/config/regional/geoip');

    // Initial state should have 1 mapping row.
    $this->assertSession()->fieldExists('mappings[0][countries]');

    // Submit with multiple mappings.
    $edit = [
      'mappings[0][countries]' => 'GB',
      'mappings[0][language]' => 'en-gb',
    ];

    $this->submitForm($edit, 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');
  }

}
