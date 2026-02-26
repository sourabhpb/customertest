<?php

namespace Drupal\fwccms_geoip\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines a configuration form for FWCCMS GeoIP settings.
 */
class FwccmsGeoipConfigForm extends ConfigFormBase {

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * Constructs a FwccmsGeoipConfigForm object.
   *
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   */
  public function __construct(LanguageManagerInterface $language_manager) {
    $this->languageManager = $language_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('language_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['fwccms_geoip.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'fwccms_geoip_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('fwccms_geoip.settings');

    // Get available languages.
    $languages = $this->languageManager->getLanguages();
    $language_options = [];
    foreach ($languages as $langcode => $language) {
      $language_options[$langcode] = $language->getName() . ' (' . $langcode . ')';
    }

    $form['geoip_header'] = [
      '#type' => 'textfield',
      '#title' => $this->t('GeoIP Header'),
      '#description' => $this->t('The request header with the country information (e.g., X-Geo-Country).'),
      '#default_value' => $config->get('geoip_header') ?: 'X-Geo-Country',
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['default_language'] = [
      '#type' => 'select',
      '#title' => $this->t('Default Language'),
      '#description' => $this->t('The default language to use when no country mapping matches.'),
      '#options' => $language_options,
      '#default_value' => $config->get('default_language') ?: 'en',
      '#required' => TRUE,
    ];

    $form['debug_mode'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Debug Mode'),
      '#description' => $this->t('Display a message on every page showing the detected country code, resolved language, and current language. <strong>Warning:</strong> This should only be enabled in development environments.'),
      '#default_value' => $config->get('debug_mode') ?: FALSE,
    ];

    // Country to language mappings.
    $form['mappings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Country to Language Mappings'),
      '#description' => $this->t('Define mappings between country codes and languages. Use ISO 3166-1 alpha-2 country codes (e.g., GB, US, DE).'),
      '#tree' => TRUE,
      '#prefix' => '<div id="mappings-wrapper">',
      '#suffix' => '</div>',
    ];

    // Get existing mappings or set default.
    $mappings = $config->get('country_language_mappings') ?: [];

    // Get number of mappings from form state or existing config.
    $num_mappings = $form_state->get('num_mappings');
    if ($num_mappings === NULL) {
      $num_mappings = count($mappings) > 0 ? count($mappings) : 1;
      $form_state->set('num_mappings', $num_mappings);
    }

    // Build mapping rows.
    for ($i = 0; $i < $num_mappings; $i++) {
      $form['mappings'][$i] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['container-inline']],
      ];

      $form['mappings'][$i]['countries'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Country Codes'),
        '#description' => $this->t('Comma-separated list of country codes (e.g., GB,IE or DE,FR,ES).'),
        '#default_value' => isset($mappings[$i]['countries']) ? implode(',', $mappings[$i]['countries']) : '',
        '#size' => 30,
        '#maxlength' => 255,
      ];

      $form['mappings'][$i]['language'] = [
        '#type' => 'select',
        '#title' => $this->t('Language'),
        '#options' => $language_options,
        '#default_value' => $mappings[$i]['language'] ?? 'en',
        '#required' => FALSE,
      ];

      $form['mappings'][$i]['remove'] = [
        '#type' => 'submit',
        '#value' => $this->t('Remove'),
        '#name' => 'remove_mapping_' . $i,
        '#submit' => ['::removeMapping'],
        '#ajax' => [
          'callback' => '::ajaxCallback',
          'wrapper' => 'mappings-wrapper',
        ],
        '#limit_validation_errors' => [],
        '#mapping_index' => $i,
      ];
    }

    $form['mappings']['add_more'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add Another Mapping'),
      '#submit' => ['::addMoreMapping'],
      '#ajax' => [
        'callback' => '::ajaxCallback',
        'wrapper' => 'mappings-wrapper',
      ],
      '#limit_validation_errors' => [],
    ];

    // Example mappings help text.
    $form['examples'] = [
      '#type' => 'details',
      '#title' => $this->t('Example Configurations'),
      '#open' => FALSE,
    ];

    $form['examples']['help'] = [
      '#markup' => $this->t('
        <strong>Example 1: UK and EU countries to EU-EN</strong><br>
        Countries: GB,AT,BE,BG,HR,CY,CZ,DK,EE,FI,FR,DE,GR,HU,IE,IT,LV,LT,LU,MT,NL,PL,PT,RO,SK,SI,ES,SE<br>
        Language: eu-en<br><br>

        <strong>Example 2: US and Canada to US English</strong><br>
        Countries: US,CA<br>
        Language: en<br><br>

        <strong>All EU Country Codes:</strong><br>
        AT,BE,BG,HR,CY,CZ,DK,EE,FI,FR,DE,GR,HU,IE,IT,LV,LT,LU,MT,NL,PL,PT,RO,SK,SI,ES,SE
      '),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * AJAX callback for adding/removing mappings.
   */
  public function ajaxCallback(array &$form, FormStateInterface $form_state) {
    return $form['mappings'];
  }

  /**
   * Submit handler for adding more mappings.
   */
  public function addMoreMapping(array &$form, FormStateInterface $form_state) {
    $num_mappings = $form_state->get('num_mappings');
    $form_state->set('num_mappings', $num_mappings + 1);
    $form_state->setRebuild();
  }

  /**
   * Submit handler for removing a mapping.
   */
  public function removeMapping(array &$form, FormStateInterface $form_state) {
    $triggering_element = $form_state->getTriggeringElement();
    $index = $triggering_element['#mapping_index'];

    $num_mappings = $form_state->get('num_mappings');
    if ($num_mappings > 1) {
      $form_state->set('num_mappings', $num_mappings - 1);
      $form_state->set('remove_index', $index);
    }

    $form_state->setRebuild();
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    $mappings = $form_state->getValue('mappings');
    if (!empty($mappings)) {
      foreach ($mappings as $key => $mapping) {
        if ($key === 'add_more') {
          continue;
        }

        $countries = $mapping['countries'] ?? '';
        if (!empty($countries)) {
          // Validate country codes format.
          $country_list = array_map('trim', explode(',', $countries));
          foreach ($country_list as $country_code) {
            if (!preg_match('/^[A-Z]{2}$/i', $country_code)) {
              $form_state->setErrorByName(
                "mappings][$key][countries",
                $this->t('Invalid country code format: @code. Use 2-letter ISO codes (e.g., GB, US).', ['@code' => $country_code])
              );
            }
          }
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $mappings = $form_state->getValue('mappings');
    $remove_index = $form_state->get('remove_index');

    // Process and clean mappings.
    $processed_mappings = [];
    foreach ($mappings as $key => $mapping) {
      if ($key === 'add_more' || $key === $remove_index) {
        continue;
      }

      $countries = $mapping['countries'] ?? '';
      if (!empty($countries) && !empty($mapping['language'])) {
        // Split and clean country codes.
        $country_list = array_map(function ($code) {
          return strtoupper(trim($code));
        }, explode(',', $countries));

        $processed_mappings[] = [
          'countries' => array_values(array_filter($country_list)),
          'language' => $mapping['language'],
        ];
      }
    }

    $this->config('fwccms_geoip.settings')
      ->set('geoip_header', $form_state->getValue('geoip_header'))
      ->set('default_language', $form_state->getValue('default_language'))
      ->set('debug_mode', $form_state->getValue('debug_mode'))
      ->set('country_language_mappings', $processed_mappings)
      ->save();

    // Clear form state values.
    $form_state->set('remove_index', NULL);

    parent::submitForm($form, $form_state);
  }

}
