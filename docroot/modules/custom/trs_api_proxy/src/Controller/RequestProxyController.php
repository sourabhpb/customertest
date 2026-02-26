<?php

namespace Drupal\trs_api_proxy\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\trs_api_proxy\TrsApiProxyConnection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Provides controller methods for the TRS Api Proxy integration.
 */
class RequestProxyController extends ControllerBase {

  /**
   * Call Api function.
   */
  public function callApi(Request $request) {

    // Get http method.
    $method = $request->getMethod();

    // Get request URI via query param.
    $uri = $request->getRequestUri();

    // Get all request headers.
    $headers = $request->headers->all();

    // Get the request body.
    $body = $request->getContent();

    // Make the api call.
    $api_connection = new TrsApiProxyConnection();
    if ($api_connection->isUrlinWhitelist($uri)) {
      $results = $api_connection->makeRequest($method, $uri, $headers, $body);
      if ($results) {
        // Response headers.
        $response_headers = [];

        // List out headers we need to remove from the response.
        $remove_response_headers = [
          'transfer-encoding',
        ];

        // Loop through headers and set appropriately.
        foreach ($results->getHeaders() as $name => $values) {
          if (!in_array(strtolower($name), array_map('strtolower', $remove_response_headers))) {
            $response_headers[$name] = implode(', ', $values);
          }
        }

        // Return response.
        return new Response($results->getBody()->getContents(), $results->getStatusCode(), $response_headers);

      }
      return new Response(json_encode(['error' => 'Server Error']), 500, ['content-type' => 'application/json']);
    }
    else {
      return new Response(json_encode(['error' => 'Bad Request']), 400, ['content-type' => 'application/json']);
    }
  }

}
