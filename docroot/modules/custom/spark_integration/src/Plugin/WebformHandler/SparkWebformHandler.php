<?php

namespace Drupal\spark_integration\Plugin\WebformHandler;

use Drupal\anonymous_token\Access\AnonymousCsrfTokenGenerator;
use Drupal\Component\Utility\Xss;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\Core\TempStore\TempStoreException;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Webform submission settings handler.
 *
 * @WebformHandler(
 *   id = "spark_integration_match_api_keys",
 *   label = @Translation("Spark integration api keys match"),
 *   category = @Translation("Custom"),
 *   description = @Translation("Allows Webform to match endpoint api keys."),
 *   cardinality = \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_UNLIMITED,
 *   results = \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 *   submission = \Drupal\webform\Plugin\WebformHandlerInterface::SUBMISSION_OPTIONAL,
 * )
 */
class SparkWebformHandler extends WebformHandlerBase {
  /**
   * The user account service.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected AccountInterface $currentUser;

  /**
   * The Logger service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactory
   */
  protected $loggerFactory;

  /**
   * The token manager.
   *
   * @var \Drupal\webform\WebformTokenManagerInterface
   */
  protected $tokenManager;

  /**
   * The config factory interface.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The tempstore factory.
   *
   * @var \Drupal\Core\TempStore\PrivateTempStoreFactory
   */
  protected PrivateTempStoreFactory $tempStoreFactory;

  /**
   * The render cache.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cacheRender;

  /**
   * Coherent Spark Service.
   *
   * @var \Drupal\spark_integration\Service\CoherentSparkService
   */
  protected $coherentSparkService;

  /**
   * Typical elements fields type.
   *
   * Used for allow list of fields.
   *
   * @var array
   */
  protected $allowElementTypes;

  /**
   * Predefined elements fields.
   *
   * Used for predefined elements field.
   *
   * @var array
   */
  protected $sparkPredefinedKeyValues;

  /**
   * Keys elements without percentage.
   *
   * Used for keys elements without percentage..
   *
   * @var array
   */
  protected $sparkKeysWithoutPercentage;

  /**
   * Immutable configuration object.
   *
   * A configuration object.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  protected $config;

  /**
   * The anonymous token service.
   *
   * @var Drupal\anonymous_token\Access\AnonymousCsrfTokenGenerator
   */
  protected AnonymousCsrfTokenGenerator $anonymousTokenService;

  /**
   * A request stack symfony instance.
   *
   * @var \Symfony\Component\HttpFoundation\Request
   */
  protected $request;

  /**
   * Token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $token;

  /**
   * Creates an instance of the plugin.
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The container to pull out services used in the plugin.
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->loggerFactory = $container->get('logger.factory');
    $instance->configFactory = $container->get('config.factory');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    $instance->tempStoreFactory = $container->get('tempstore.private');
    $instance->cacheRender = $container->get('cache.render');
    $instance->coherentSparkService = $container->get('spark_integration.coherent_spark_service');
    $config = $instance->configFactory->get('spark_integration.settings');
    $instance->config = $config;
    $instance->allowElementTypes = $config->get('allowed_webform_element_types') ? explode(",", $config->get('allowed_webform_element_types')) : [];
    $instance->sparkPredefinedKeyValues = $config->get('spark_predefined_key_values') ? explode(",", $config->get('spark_predefined_key_values')) : [];
    $instance->sparkKeysWithoutPercentage = $config->get('spark_keys_without_percentage') ? explode(",", $config->get('spark_keys_without_percentage')) : [];
    $instance->anonymousTokenService = $container->get('anonymous_token.csrf_token');
    $instance->request = $container->get('request_stack')->getCurrentRequest();
    $instance->currentUser = $container->get('current_user');
    $instance->token = $container->get('token');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $config = $this->configuration;

    $form['#tree'] = TRUE;

    $mapSources = [];
    $elements = $this->webform->getElementsInitializedAndFlattened();
    foreach ($elements as $key => $element) {
      if ((!empty($element['#type']) && in_array($element['#type'], $this->allowElementTypes))) {
        $mapSources[$key] = $element['#title'];
      }
    }

    $form['send_spark_call_on_webform_load'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send a spark call on webform load'),
      '#default_value' => $config['send_spark_call_on_webform_load'] ?? "",
      '#description' => $this->t('When selected, sends spark call in webform load'),
    ];
    $form['attach_spark_reference_fields_to_webform'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Attach spark reference fields to the webform request'),
      '#default_value' => $config['attach_spark_reference_fields_to_webform'] ?? "",
      '#description' => $this->t('When selected, attaches reference field data defined in token settings to the webform spark call input data'),
    ];

    $form['spark_mapping'] = [
      '#type' => 'webform_mapping',
      '#title' => $this->t('Webform to Spark mapping'),
      '#description' => $this->t('Maps spark fields keys.'),
      '#source__title' => $this->t('Webform Submitted Data'),
      '#destination__title' => $this->t('Spark Field keys'),
      '#source' => $mapSources,
      '#destination__type' => 'textfield',
      '#default_value' => $config['spark_mapping'],
    ];

    $sparkPredefinedKeyValue = [];
    foreach ($this->sparkPredefinedKeyValues as $key => $value) {
      $sparkPredefinedKeyValue[$value] = $value;
    }

    $form['spark_predefined_key_value'] = [
      '#type' => 'webform_mapping',
      '#title' => $this->t('Predefined spark mapping'),
      '#description' => $this->t('Predefined spark mapping.'),
      '#source__title' => $this->t('Spark API Key'),
      '#destination__title' => $this->t('Predefined value'),
      '#source' => $sparkPredefinedKeyValue,
      '#destination__type' => 'textfield',
      '#destination__required' => TRUE,
      '#default_value' => $config['spark_predefined_key_value'],
    ];
    return $this->setSettingsParents($form);
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::submitConfigurationForm($form, $form_state);
    $this->configuration['spark_mapping'] = $form_state->getValue('spark_mapping');
    $this->configuration['spark_predefined_key_value'] = $form_state->getValue('spark_predefined_key_value');
    $this->configuration['attach_spark_reference_fields_to_webform'] = $form_state->getValue('attach_spark_reference_fields_to_webform');
    $this->configuration['send_spark_call_on_webform_load'] = $form_state->getValue('send_spark_call_on_webform_load');
  }

  /**
   * {@inheritdoc}
   */
  public function alterForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    $pages = $webform_submission->getWebform()->getPages('edit', $webform_submission);

    $pagesSteps = [];
    if (!empty($pages) && count($pages) > 0) {
      $step = 1;
      foreach ($pages as $key => $value) {
        $pagesSteps[$key] = $step;
        $step += 1;
      }
    }

    $client = $this->config->get('client_name');
    if (!empty($client)) {
      $client = strtolower(trim($client));
      $token = $this->anonymousTokenService->get('spark/request');
      $form['#attached']['drupalSettings']['spark_integration']['csrfToken'] = $token;
      $form['#attached']['library'][] = 'spark_integration/' . $client;
    }

    $form['#cache'] = [
      'max-age' => 0,
      'contexts' => ['session'],
    ];

    $webformData = [];
    $sparkMapping = $this->configuration['spark_mapping'];
    $defaultWebformValues = $this->configuration['spark_predefined_key_value'];
    // Check if the form is being rebuilt.
    if (!$form_state->isRebuilding() && ($this->configuration['send_spark_call_on_webform_load'] ?? FALSE)) {
      foreach ($webform_submission->getData() as $key => $value) {
        if (array_key_exists($key, $sparkMapping)) {
          $webformData[$sparkMapping[$key]] = $value;
        }
      }
      $this->webformSparkRequest($form, array_merge($defaultWebformValues, $webformData));
    }
  }

  /**
   * Takes the webform values and sends spark request.
   *
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param array $sparkInputValues
   *   The input values for the spark request.
   *
   * @return void
   *   No value is returned.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   */
  public function webformSparkRequest(&$form, $sparkInputValues = []) {
    $referenceKeyValArr = [];
    $sparkData = [];
    $tokenSettings = $this->configFactory->get('spark_integration.token_settings');
    $sparkSettings = $this->configFactory->get('spark_integration.settings');
    $type = $tokenSettings->get('spark_token_type') ? $tokenSettings->get('spark_token_type') : "";
    $fieldsWithoutPercentage = $sparkSettings->get('spark_keys_without_percentage') ? explode(",", $sparkSettings->get('spark_keys_without_percentage')) : [];
    if ($type == 'reference' && ($this->configuration['attach_spark_reference_fields_to_webform'] ?? FALSE)) {
      $referenceKeyValArr[$tokenSettings->get('reference_spark_input_key')] = $this->coherentSparkService->contructSparkReferenceData($this->currentUser->id());
    }

    $sparkInputValues = array_merge($sparkInputValues, $referenceKeyValArr);
    foreach ($sparkInputValues as $key => $val) {

      if (!array_key_exists($key, $sparkData)) {
        if ($val == "null") {
          $sparkData[$key] = NULL;
        }
        elseif (is_array($val)) {
          $sparkData[$key] = $val;
        }
        else {
          $parsedTokenValue = !empty($val) ? $this->token->replace($val) : "";
          if (!empty($parsedTokenValue)) {
            if (strpos($parsedTokenValue, '%') !== FALSE || !in_array($key, $fieldsWithoutPercentage)) {
              $parsedTokenValue = str_replace('%', '', $parsedTokenValue) / 100;
            }
            $sparkData[$key] = Xss::filter(str_replace('$', '', str_replace(',', '', $parsedTokenValue)));
          }
          else {
            $sparkData[$key] = $val;
          }
        }
      }
    }

    // Use Coherent Spark Service to perform calculations.
    $response = $this->coherentSparkService->requestCalculations($this->coherentSparkService->constructRequestData($sparkData));
    $respArray = [];
    $url_string = http_build_query($response);
    $respArray['sparkResponseData'] = $url_string;
    $form['#attached']['drupalSettings']['spark_integration']['sparkResponseData'] = $url_string;

    if (!empty($sparkSettings->get('spark_keys_with_suppression'))) {
      $sparkSuppressColumnsKey = explode(',', $sparkSettings->get('spark_keys_with_suppression'));
      foreach ($response as $key => $item) {
        if (in_array($key, $sparkSuppressColumnsKey)) {
          // Call function to check if there is column for suppression.
          $response = $this->coherentSparkService->prepareSupressedResponse($response, $key);
        }
      }
    }

    if (is_array($response)) {
      foreach ($response as $key => $item) {
        if (is_array($item)) {
          $respArray[$key] = $this->coherentSparkService->convertToHtmlMarkup($item);
        }
        else {
          $respArray[$key] = $item;
        }
      }
    }
    try {
      if (empty($response['error']) && count($respArray) > 0) {
        $this->tempStoreFactory->get('spark_results')?->set('resultSet', $respArray);
      }
    }
    catch (TempStoreException $e) {
      $this->loggerFactory->notice($e->getMessage());
    }
  }

  /**
   * {@inheritdoc}
   *
   * @throws \Random\RandomException
   */
  public function validateForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission): void {
    $values = $form_state->getValues();
    $sparkMapping = $this->configuration['spark_mapping'];
    $sparkData = [];
    $sparkPredefKeyVal = [];
    foreach ($values as $key => $value) {
      if (is_array($value)) {
        foreach ($value as $subKey => $subValue) {
          $newKey = $key . '_' . $subKey;
          if (array_key_exists($newKey, $sparkMapping)) {
            if (!(strpos($sparkMapping, 'spark') !== FALSE || empty($sparkMapping))) {
              $sparkData[$sparkMapping[$newKey]] = Xss::filter($subValue);
            }
          }
        }
        continue;
      }
      if (array_key_exists($key, $sparkMapping)) {
        if (!empty($this->sparkKeysWithoutPercentage) && in_array($sparkMapping[$key], $this->sparkKeysWithoutPercentage)) {
          $withOutPercentage = Xss::filter(str_replace('%', '', $value));
        }
        else {
          $withOutPercentage = $value;
        }

        if (!(strpos($value, 'spark') !== FALSE || empty($value))) {
          $sparkData[$sparkMapping[$key]] = Xss::filter(str_replace('$', '', str_replace(',', '', $withOutPercentage)));
        }

        if ($value == "null") {
          $sparkData[$sparkMapping[$key]] = NULL;
        }
      }
    }

    $sparkPredefineKeyValArr = $this->configuration['spark_predefined_key_value'];

    foreach ($sparkPredefineKeyValArr as $key => $val) {

      if (!array_key_exists($key, $sparkData)) {
        if ($val == "null") {
          $sparkPredefKeyVal[$key] = NULL;
        }
        else {
          $sparkData[$key] = Xss::filter(str_replace('$', '', $val));
        }
      }
    }

    // Get the entries which are predefined and not already in the webform data.
    $predefArray = array_diff_key($sparkPredefKeyVal, $sparkData);
    $sparkRequestData = array_merge($sparkData, $predefArray);

    // Use Coherent Spark Service to perform calculations.
    $response = $this->coherentSparkService->requestCalculations($this->coherentSparkService->constructRequestData($sparkRequestData));
    $respArray = [];
    $url_string = http_build_query($sparkRequestData);

    $respArray['requestedDataSpark'] = $url_string;
    if (is_array($response)) {
      foreach ($response as $key => $item) {
        $respArray[$key] = $item;
      }
    }
    $name = 'validation';
    $session = $this->request->getSession();
    // Secure 32‑char hex token.
    $validation = bin2hex(random_bytes(16));
    $session->set($name, $validation);

    $value = rawurlencode($validation);
    $expires = time() + 1800;
    $domain = $this->request->getHost();
    $secure = FALSE;
    $http_only = TRUE;
    $sameSite = 'Strict';

    setcookie($name, $value, [
      "expires" => $expires,
      "path" => "/",
      "domain" => $domain,
      "secure" => $secure,
      "httponly" => $http_only,
      "samesite" => $sameSite,
    ]);
    try {
      if (empty($response['error']) && count($respArray) > 0) {
        $this->tempStoreFactory->get('spark_results')?->set('resultSet', $respArray);
      }
      else {
        $form_state->setError($form, $response['error']);
      }
    }
    catch (TempStoreException $e) {
      $this->loggerFactory->notice($e->getMessage());
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state, WebformSubmissionInterface $webform_submission) {
    // Cache clear.
    $this->cacheRender->invalidateAll();

    // Boiler plate code We wiil update later based on requirement.
    // $message = "<p>Chart HTML markup</p>";.
    try {
      $resultSet = $this->tempStoreFactory->get('spark_results')?->get('resultSet') ?? [];

      // Pushing chart to the resulSet.
      // $resultSet["chart"] = Markup::create($message);
      $this->tempStoreFactory->get('spark_results')?->set('resultSet', $resultSet);
    }
    catch (TempStoreException $e) {
      $this->loggerFactory->error('Unexpected error: ' . $e->getMessage());
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getParentStack($array, $needle, $parent = NULL) {

    foreach ($array as $key => $value) {

      if (is_array($value) && !(strpos($key, '#') === 0)) {

        if (is_string($key)) {
          $parent .= $key . ";";
        }
        $return = $this->getParentStack($value, $needle, $parent);
        if ($return !== FALSE) {
          return $return;
        }
      }
      elseif ($key === '#webform_key' && $value === $needle) {
        return $parent;
      }
    }
    return FALSE;
  }

}
