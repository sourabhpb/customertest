<?php

namespace Drupal\Tests\fwccms_geoip\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\language\Entity\ConfigurableLanguage;

/**
 * Tests the FWCCMS GeoIP configuration form.
 *
 * @group fwccms_geoip
 */
class FwccmsGeoipConfigFormTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'language',
    'fwccms_geoip',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['system', 'language', 'fwccms_geoip']);

    // Add some test languages.
    ConfigurableLanguage::createFromLangcode('en-gb')->save();
    ConfigurableLanguage::createFromLangcode('de')->save();
    ConfigurableLanguage::createFromLangcode('fr')->save();
  }

  /**
   * Tests default configuration values.
   */
  public function testDefaultConfiguration(): void {
    $config = $this->config('fwccms_geoip.settings');

    $this->assertEquals('X-Geo-Country', $config->get('geoip_header'));
    $this->assertEquals('en', $config->get('default_language'));
    $this->assertFalse($config->get('debug_mode'));
    $this->assertEquals([], $config->get('country_language_mappings'));
  }

  /**
   * Tests saving configuration.
   */
  public function testSaveConfiguration(): void {
    $config = $this->config('fwccms_geoip.settings');

    $mappings = [
      [
        'countries' => ['GB', 'IE'],
        'language' => 'en-gb',
      ],
      [
        'countries' => ['DE', 'AT'],
        'language' => 'de',
      ],
    ];

    $config
      ->set('geoip_header', 'X-Custom-Header')
      ->set('default_language', 'fr')
      ->set('debug_mode', TRUE)
      ->set('country_language_mappings', $mappings)
      ->save();

    // Reload config.
    \Drupal::service('config.factory')->clearStaticCache();
    $config = $this->config('fwccms_geoip.settings');

    $this->assertEquals('X-Custom-Header', $config->get('geoip_header'));
    $this->assertEquals('fr', $config->get('default_language'));
    $this->assertTrue($config->get('debug_mode'));
    $this->assertEquals($mappings, $config->get('country_language_mappings'));
  }

  /**
   * Tests configuration schema validation.
   */
  public function testConfigurationSchema(): void {
    /** @var \Drupal\Core\Config\TypedConfigManagerInterface $typed_config */
    $typed_config = $this->container->get('config.typed');

    $definition = $typed_config->getDefinition('fwccms_geoip.settings');
    $this->assertNotEmpty($definition, 'Configuration schema exists.');

    $config = $this->config('fwccms_geoip.settings');

    // Get the typed config data.
    $schema = $typed_config->get('fwccms_geoip.settings');
    $this->assertNotNull($schema, 'Configuration schema is valid.');

    // Validate the config matches the schema.
    $errors = [];
    foreach ($config->get() as $key => $value) {
      $element = $schema->get($key);
      if ($element === NULL) {
        $errors[] = "Key '$key' is not defined in schema.";
      }
    }

    $this->assertEmpty($errors, 'Configuration matches schema: ' . implode(', ', $errors));
  }

}
