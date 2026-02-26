<?php

namespace Drupal\api\Controller;

use Drupal\Core\Controller\ControllerBase;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

/**
 * Class DataController. THis class provides methods for DataController.
 */
class DataController extends ControllerBase {

  /**
   * {@inheritdoc}
   */
  public function getData() {

    $client = new Client(['verify' => FALSE]);
    $apiUrl = 'https://totalrewards-api-int.fmr.com/trs-services';
    $eeId = 1;

    try {
      $response = $client->get($apiUrl . "/employees/" . $eeId);
      $data = (string) $response->getBody();
      if (empty($data)) {
        ['status' => TRUE, 'data' => 'empty response'];
      }
      return ['status' => TRUE, 'data' => $data];
    }
    catch (RequestException $e) {
      // var_dump($e->getMessage());
      return ['status' => FALSE, 'data' => $e->getMessage()];
    }

  }

}
