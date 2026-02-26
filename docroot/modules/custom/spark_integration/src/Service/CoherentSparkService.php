<?php

namespace Drupal\spark_integration\Service;

use Drupal\Component\Utility\Xss;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Utility\Token;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;

/**
 * Coherent Spark Service.
 */
class CoherentSparkService {
  const SPARKCACHEID = 'spark:cached:user:';
  /**
   * The Guzzle HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The Config Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Spark host.
   *
   * @var string|array|mixed|null
   */
  protected String $host;

  /**
   * Spark endpoint.
   *
   * @var string|array|mixed|null
   */
  protected String $endpoint;

  /**
   * Spark tenant.
   *
   * @var string|array|mixed|null
   */
  protected String $tenant;

  /**
   * Spark synthetic key.
   *
   * @var string|array|mixed|null
   */
  protected String $syntheticKey;

  /**
   * Spark formatted currency variable keys.
   *
   * @var string|array|mixed|null
   */
  protected String $sparkFormattedCurrencyVariableKeys;

  /**
   * Spark formatted date variable keys.
   *
   * @var string|array|mixed|null
   */
  protected String $sparkFormattedDateVariableKeys;

  /**
   * Spark formatted percentage variable keys.
   *
   * @var string|array|mixed|null
   */
  protected String $sparkFormattedPercentageVariableKeys;

  /**
   * Spark formatted date variable keys.
   *
   * @var string|array|mixed|null
   */
  protected String $sparkFormattedDate;

  /**
   * Spark Table Keys with dollar values.
   *
   * @var string|array|mixed|null
   */
  protected String $sparkTableKeysWithDollarValues;

  /**
   * Spark debug for log data.
   *
   * @var bool|false
   */
  protected $sparkDebug;

  /**
   * A logger instance.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerChannel;

  /**
   * The cache.default cache backend.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cacheBackend;

  /**
   * Entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $token;

  /**
   * The renderer service.
   *
   * @var Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * Coherent Spark Service Constructor.
   *
   * @param \GuzzleHttp\ClientInterface $http_client
   *   The Guzzle HTTP client.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The factory for configuration objects.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerChannel
   *   The logger.
   * @param \Drupal\Core\Cache\CacheBackendInterface $cacheBackend
   *   The logger.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   Entity type manager service.
   * @param \Drupal\Core\Utility\Token $token
   *   Token manager.
   * @param \Drupal\Core\Render\RendererInterface $renderer
   *   The renderer.
   */
  public function __construct(ClientInterface $http_client, ConfigFactoryInterface $configFactory, LoggerChannelFactoryInterface $loggerChannel, CacheBackendInterface $cacheBackend, EntityTypeManagerInterface $entity_type_manager, Token $token, RendererInterface $renderer) {
    $this->httpClient = $http_client;
    $this->configFactory = $configFactory;
    $this->loggerChannel = $loggerChannel->get('spark_integration_service');
    $this->cacheBackend = $cacheBackend;
    $this->entityTypeManager = $entity_type_manager;
    $this->token = $token;
    $this->renderer = $renderer;

    $config = $this->configFactory->get('spark_integration.settings');
    $this->host = $config->get('spark_api_host');
    $this->endpoint = $config->get('spark_api_endpoint');
    $this->tenant = $config->get('spark_tenant_name');
    $this->syntheticKey = $config->get('spark_synthetic_key');
    $this->sparkFormattedCurrencyVariableKeys = !empty($config->get('spark_formatted_currency_variable_keys')) ? $config->get('spark_formatted_currency_variable_keys') : "";
    $this->sparkFormattedDateVariableKeys = !empty($config->get('spark_formatted_date_variable_keys')) ? $config->get('spark_formatted_date_variable_keys') : "";
    $this->sparkFormattedPercentageVariableKeys = !empty($config->get('spark_table_keys_with_percentage_values')) ? $config->get('spark_table_keys_with_percentage_values') : "";
    $this->sparkFormattedDate = !empty($config->get('spark_date_format')) ? $config->get('spark_date_format') : "";
    $this->sparkTableKeysWithDollarValues = !empty($config->get('spark_table_keys_with_dollar_values')) ? $config->get('spark_table_keys_with_dollar_values') : "";
    $this->sparkDebug = !empty($config->get('spark_debug')) ? $config->get('spark_debug') : FALSE;
  }

  /**
   * Fetch the data from spark and store in cache.
   *
   * @param string $currentUserId
   *   Current drupal user id.
   * @param array $inputKeysValues
   *   Input keys and values pair for spark.
   * @param string $type
   *   Token type from configuration.
   *
   * @return array|mixed|string|bool
   *   Returns String.
   */
  public function fetchSparkValuesGlobalUse($currentUserId, $inputKeysValues, $type) {
    $cacheId = static::SPARKCACHEID . $currentUserId;
    if (!$this->isCacheDataExists($cacheId)) {
      $cacheTags = [];
      $inputParsedKeysValues = [];
      if ($type == 'reference') {
        if ($currentUserId > 0) {
          // TO Do: Load user object with it's field and parse to spark
          // Prepare input for spark.
          $cacheTags = ['user:' . $currentUserId];
          // Custom type mapping fields and data.
          $inputParsedKeysValues = $inputKeysValues;
          $config = $this->configFactory->get('spark_integration.token_settings');
          $inputParsedKeysValues[$config->get('reference_spark_input_key')] = $this->contructSparkReferenceData($currentUserId);
        }
        else {
          return FALSE;
        }
      }
      else {
        $inputParsedKeysValues = $inputKeysValues;
      }
      foreach ($inputParsedKeysValues as $key => $val) {
        $parsedTokenValue = !empty($val['spark_predefined_mapping']) ? $this->token->replace($val['spark_predefined_mapping']) : "";
        if (!empty($parsedTokenValue)) {
          $sparkData[$val['spark_predefined_keys']] = Xss::filter(str_replace('$', '', str_replace(',', '', str_replace('%', '', $parsedTokenValue))));
        }
        else {
          if (is_array($val)) {
            // json_encode($val);
            $sparkData[$key] = $val;
          }
          else {
            $sparkData[$val['spark_predefined_keys']] = $val['spark_predefined_mapping'];
          }
        }
      }
      foreach ($sparkData as $key => $val) {
        if (!is_array($val)) {
          if ($val == "null") {
            $sparkData[$key] = NULL;
          }
          else {
            $sparkData[$key] = $val;
          }
        }
      }

      if (isset($sparkData)) {
        // Use Coherent Spark Service to perform calculations.
        $sparkResponse = $this->requestCalculations($this->constructRequestData($sparkData));
        $sparkResponseArray = [];
        $url_string = http_build_query($sparkData);
        $sparkResponseArray['requestedDataSpark'] = $url_string;
        if (is_array($sparkResponse)) {
          foreach ($sparkResponse as $key => $item) {
            if (is_array($item)) {
              $sparkResponseArray[$key] = $this->convertToHtmlMarkup($item);
            }
            else {
              $sparkResponseArray[$key] = $item;
            }
          }
          $this->setCacheData($cacheId, $sparkResponseArray, $cacheTags);
        }
      }
    }
  }

  /**
   * Convert array to HTML markup table.
   *
   * @param array $htmlItems
   *   Current login drupal user id.
   *
   * @return string
   *   Returns String.
   */
  public function convertToHtmlMarkup($htmlItems) {

    $output = "";
    if (!empty($htmlItems)) {
      $wordFind = "Suppress";
      $header = [];
      $rows = [];
      foreach ($htmlItems as $headeritem => $innerHtmlItems) {
        $innerHtmlItemsArr = !empty($innerHtmlItems) ? (array) $innerHtmlItems : "";
        $row = [];
        if (is_array($innerHtmlItemsArr)) {
          $firstKey = array_key_first($innerHtmlItemsArr);
          foreach ($innerHtmlItemsArr as $headeritem => $innerHtmlItem) {
            // Not found , remove this line.
            if (!(strpos($innerHtmlItemsArr[$firstKey], $wordFind) !== FALSE)) {
              $header[$headeritem] = $headeritem;
              $row[] = $this->tableDataFormatted($headeritem, $innerHtmlItem);
            }
          }
          if (!empty($row)) {
            $rows[] = $row;
          }
        }
      }
    }

    if (!empty($rows) && !empty($header)) {
      $build = [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
      ];
      $output = $this->renderer->renderRoot($build);
    }
    return $output;
  }

  /**
   * Construct the response to suppress columns.
   *
   * @param array $response
   *   Array of Spark Response.
   * @param string $column
   *   The name of the spark key for suppression.
   *
   * @return array
   *   Returns Array.
   */
  public function prepareSupressedResponse($response, $column) {

    $data_sum = [];
    foreach ($response[$column] as $item) {
      foreach ($item as $keys => $value) {
        if (is_numeric($value)) {
          $data_sum[$keys] += $value;
        }
        // Check if the value is N/A for the key value.
        if ($value == 'N/A') {
          $value = 0;
          $data_sum[$keys] += $value;
        }
      }
    }

    foreach ($response[$column] as $item) {
      foreach ($item as $keys => $value) {
        // If the SUM = 0 for the column remove from the ResponseSet.
        if (isset($data_sum[$keys]) && $data_sum[$keys] === 0) {
          unset($item->{$keys});
        }
      }
    }
    return $response;
  }

  /**
   * Contruct Spark input from configured.
   *
   * @param string $currentUserId
   *   Current login drupal user id.
   *
   * @return array
   *   Returns Array.
   */
  public function contructSparkReferenceData($currentUserId) {
    $output = [];
    $results = [];
    $configTokenSettings = $this->configFactory->get('spark_integration.token_settings');
    $reference_user_entity_field = !empty($configTokenSettings->get('reference_user_entity_field')) ? $configTokenSettings->get('reference_user_entity_field') : "";
    if (!empty($reference_user_entity_field)) {
      $currentUserObject = $this->entityTypeManager->getStorage('user')->load($currentUserId);
      $dynamicReferenceUserEntityFieldData = $currentUserObject->{$reference_user_entity_field}->value;
      if (!empty($dynamicReferenceUserEntityFieldData)) {
        $dynamicReferenceContentType = $configTokenSettings->get('reference_content_type');
        $dynamicReferenceContentTypeField = $configTokenSettings->get('reference_node_entity_field');
        if (!empty($dynamicReferenceContentType)) {
          $nodes = $this->entityTypeManager
            ->getStorage('node')
            ->loadByProperties([
              'type' => [$dynamicReferenceContentType],
              $dynamicReferenceContentTypeField => $dynamicReferenceUserEntityFieldData,
            ]);

          if (!empty($nodes)) {
            $dynamicReferenceSparkApiFields = $configTokenSettings->get('reference_spark_api_mapping') ? $configTokenSettings->get('reference_spark_api_mapping') : [];
            if (!empty($dynamicReferenceSparkApiFields)) {
              foreach ($nodes as $node) {
                foreach ($dynamicReferenceSparkApiFields as $dynamicReferenceSparkApiField) {
                  $dynamicReferenceSparkApiMappingField = $dynamicReferenceSparkApiField['spark_predefined_mapping'];
                  $val = !empty($node->get($dynamicReferenceSparkApiMappingField)->getValue()[0]['value']) ? $node->get($dynamicReferenceSparkApiMappingField)->getValue()[0]['value'] : "";
                  if ($val == "null") {
                    $results[$node->id()][$dynamicReferenceSparkApiField['spark_predefined_keys']] = NULL;
                  }
                  else {
                    $results[$node->id()][$dynamicReferenceSparkApiField['spark_predefined_keys']] = $val;
                  }
                }
              }
            }
          }
        }
      }
    }

    if (!empty($results)) {
      foreach ($results as $result) {
        $output[] = (object) $result;
      }
    }

    return $output;
  }

  /**
   * Store data in cache of spark response.
   *
   * @param string $cacheId
   *   Cache id to be store in cache.
   *
   * @return array|mixed|string
   *   Returns String.
   */
  public function getCacheData($cacheId) {
    if ($cache = $this->cacheBackend->get($cacheId)) {
      return $cache->data;
    }
  }

  /**
   * Store data in cache of spark response.
   *
   * @param string $cacheId
   *   Cache id to be store in cache.
   *
   * @return array|mixed|string|bool
   *   Returns Boolean.
   */
  public function isCacheDataExists($cacheId) {
    if ($this->cacheBackend->get($cacheId)) {
      return TRUE;
    }
    return FALSE;
  }

  /**
   * Store data in cache of spark response.
   *
   * @param string $cacheId
   *   Cache id to be store in cache.
   * @param string $data
   *   Data to be store in cache.
   * @param string $cacheTags
   *   Manage cache tags.
   */
  public function setCacheData($cacheId, $data, $cacheTags = []) {
    $this->cacheBackend->set($cacheId, $data, time() + 86400, $cacheTags);
  }

  /**
   * Send a request to spark to execute calculations.
   *
   * @param string $data
   *   Data to be sent with request.
   *
   * @return array|mixed|string|void
   *   Returns String.
   *
   * @throws \GuzzleHttp\Exception\GuzzleException
   */
  public function requestCalculations($data) {
    try {

      if ($this->sparkDebug) {
        $this->loggerChannel->info('Request : <pre><code>' . print_r($data, TRUE) . '</code></pre>');
      }
      $curl = curl_init();
      curl_setopt_array($curl, [
        CURLOPT_URL => $this->endpoint,
        CURLOPT_RETURNTRANSFER => TRUE,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_HTTPHEADER => [
          "Content-Type: application/json",
          "x-tenant-name: $this->tenant",
          "x-synthetic-key: $this->syntheticKey",
        ],
      ]);

      $response = curl_exec($curl);
      $err = curl_error($curl);
      curl_close($curl);

      if ($err) {
        $this->loggerChannel->error('Request to spark failed with warnings : ' . $err);
        return ['error' => 'Unexpected error: calculations failed.'];
      }
      else {
        $contents = json_decode($response);
        // Since spark is always sending 200 code
        // Even if some inputs validations fail. We need check the warnings.
        if (!empty($contents->response_data->warnings) && is_array($contents->response_data->warnings)) {
          $this->loggerChannel->error('Request to spark failed with warnings : ' . json_encode($contents->response_data->warnings));
          return ['error' => 'Calculations failed with warnings.'];
        }
        elseif (!empty($contents->response_data)) {
          $output = $this->dataFormatted($contents->response_data->outputs);
          if ($this->sparkDebug) {
            $this->loggerChannel->info('Response : <pre><code>' . print_r($output, TRUE) . '</code></pre>');
          }
          return $output;
        }
      }
    }
    catch (RequestException $e) {
      if ($e->hasResponse()) {
        $reason = $e->getResponse()->getReasonPhrase();
        $this->loggerChannel->error($reason . ' - ' . $e->getMessage());
        return ['error' => $reason . ' - ' . $e->getMessage()];
      }
      else {
        $this->loggerChannel->error('Request to spark failed : ' . $e->getMessage());
        return ['error' => 'Request to spark failed : ' . $e->getMessage()];
      }
    }
  }

  /**
   * Test spark connection.
   */
  public function testConnection() {
    try {
      $response = $this->httpClient
        ->request('GET', $this->host, [
          'headers' => [
            'content-type' => 'application/json',
            'x-tenant-name' => $this->tenant,
            'x-synthetic-key' => $this->syntheticKey,
          ],
        ]);

      if ($response->getStatusCode() == 200) {
        return TRUE;
      }
      return FALSE;
    }
    catch (RequestException $e) {
      return FALSE;
    }
  }

  /**
   * Constructs the json that is sent over to spark.
   */
  public function constructRequestData(array $data) {

    $object = [];
    foreach ($data as $key => $val) {
      $object[$key] = $val;
    }
    $input['inputs'] = (object) $object;
    $request_data['request_data'] = (object) $input;

    $requestArray = (object) $request_data;
    return json_encode($requestArray);
  }

  /**
   * Constructs the json that is sent over to spark.
   */
  public function dataFormatted($response) {
    $output = [];
    if (!empty($response)) {
      $currencyVariableKeys = explode(',', $this->sparkFormattedCurrencyVariableKeys);
      foreach ($response as $key => $val) {
        if (in_array($key, $currencyVariableKeys)) {
          if (is_float($val)) {
            $output[$key] = number_format($val, 2, '.', ',');
          }
          else {
            $output[$key] = number_format($val, 0, '.', ',');
          }
        }
        else {
          $output[$key] = $val;
        }
      }
    }
    return $output;
  }

  /**
   * Constructs the json that is sent over to spark.
   */
  public function tableDataFormatted($key, $val) {
    $key = str_replace(' ', '', $key);
    if (isset($val)) {
      $currencyVariableKeys = explode(',', $this->sparkFormattedCurrencyVariableKeys);
      if (in_array($key, $currencyVariableKeys)) {
        if (is_float($val)) {
          $parts = explode('.', $val);
          $val = number_format($parts[0], 0, '.', ',');
          if (isset($parts[1])) {
            $val .= '.' . $parts[1];
          }
        }
        else {
          $val = number_format($val, 0, '.', ',');
        }
      }
      $keysWithDollarValues = explode(',', $this->sparkTableKeysWithDollarValues);
      if (in_array($key, $keysWithDollarValues)) {
        $val = "$" . $val;
      }
      $dateVariableKeys = explode(',', $this->sparkFormattedDateVariableKeys);
      if (!empty($dateVariableKeys) && !empty($this->sparkFormattedDate)) {
        if (in_array($key, $dateVariableKeys)) {
          if (!preg_match('/[a-zA-Z]/', $val)) {
            $newDate = date($this->sparkFormattedDate, strtotime($val));
            $val = $newDate;
          }
        }
      }
      $percentageVariableKeys = explode(',', $this->sparkFormattedPercentageVariableKeys);
      if (!empty($percentageVariableKeys)) {
        if (in_array($key, $percentageVariableKeys)) {
          $newPercentageValue = is_numeric($val) ? $val * 100 . '%' : $val;
          $val = $newPercentageValue;
        }
      }
    }
    return $val;
  }

}
