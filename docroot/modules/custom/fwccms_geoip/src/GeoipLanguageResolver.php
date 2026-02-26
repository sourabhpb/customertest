<?php

namespace Drupal\fwccms_geoip;

use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service for resolving language based on GeoIP country code.
 */
class GeoipLanguageResolver {

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs a GeoipLanguageResolver object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   */
  public function __construct(ConfigFactoryInterface $config_factory, RequestStack $request_stack) {
    $this->configFactory = $config_factory;
    $this->requestStack = $request_stack;
  }

  /**
   * Get the country code from the request header.
   *
   * @return string|null
   *   The country code or NULL if not found.
   */
  public function getCountryCode(): ?string {
    $config = $this->configFactory->get('fwccms_geoip.settings');
    $header = $config->get('geoip_header') ?: 'X-Geo-Country';

    $request = $this->requestStack->getCurrentRequest();
    if ($request) {
      $country_code = $request->headers->get($header);
      // Return null if header is empty string or null.
      if (empty($country_code)) {
        return NULL;
      }
      return strtoupper($country_code);
    }

    return NULL;
  }

  /**
   * Resolve the language code based on country code.
   *
   * @param string|null $country_code
   *   The country code. If NULL, will attempt to get from request.
   *
   * @return string
   *   The resolved language code.
   */
  public function resolveLanguage($country_code = NULL): string {
    if ($country_code === NULL) {
      $country_code = $this->getCountryCode();
    }

    $config = $this->configFactory->get('fwccms_geoip.settings');
    $default_language = $config->get('default_language') ?: 'en';

    // If no country code, return default.
    if (empty($country_code)) {
      return $default_language;
    }

    // Normalize country code to uppercase.
    $country_code = strtoupper($country_code);

    // Check country mappings.
    $mappings = $config->get('country_language_mappings') ?: [];
    foreach ($mappings as $mapping) {
      if (in_array($country_code, $mapping['countries'])) {
        return $mapping['language'];
      }
    }

    // Return default if no mapping found.
    return $default_language;
  }

  /**
   * Check if a country code requires special handling (e.g., popup).
   *
   * @param string|null $country_code
   *   The country code. If NULL, will attempt to get from request.
   *
   * @return bool
   *   TRUE if special handling is required.
   */
  public function requiresRegionSelection($country_code = NULL): bool {
    if ($country_code === NULL) {
      $country_code = $this->getCountryCode();
    }

    if (empty($country_code)) {
      return FALSE;
    }

    // Normalize country code to uppercase.
    $country_code = strtoupper($country_code);

    $config = $this->configFactory->get('fwccms_geoip.settings');
    $mappings = $config->get('country_language_mappings') ?: [];

    // Check if country is in any non-default mapping.
    foreach ($mappings as $mapping) {
      if (in_array($country_code, $mapping['countries'])) {
        return TRUE;
      }
    }

    return FALSE;
  }

}
