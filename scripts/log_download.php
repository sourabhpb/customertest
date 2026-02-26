<?php

if (isset($_ENV['AH_SITE_NAME']) && isset($_ENV['AH_SITE_ENVIRONMENT'])) {
  require '/var/www/html/'. $_ENV['AH_SITE_GROUP'] . $_ENV['AH_SITE_ENVIRONMENT'] . '/vendor/autoload.php';
  $config = require '/mnt/gfs/'. $_ENV['AH_SITE_GROUP'] . $_ENV['AH_SITE_ENVIRONMENT'] . '/nobackup/acquia_config.php';
} else {
  require '../vendor/autoload.php';
  $config = require './acquia_config.php';
}

use League\OAuth2\Client\Provider\GenericProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use GuzzleHttp\Client;

// See https://docs.acquia.com/cloud-platform/develop/api/auth/
// for how to generate a client ID and Secret.
$clientId = $config['clientId'];
$clientSecret = $config['clientSecret'];
$environmentId = $config['environment'];

$provider = new GenericProvider([
  'clientId'                => $clientId,
  'clientSecret'            => $clientSecret,
  'urlAuthorize'            => '',
  'urlAccessToken'          => 'https://accounts.acquia.com/api/auth/oauth/token',
  'urlResourceOwnerDetails' => '',
]);

try {
  // Try to get an access token using the client credentials grant.
  $accessToken = $provider->getAccessToken('client_credentials');

  $logTypes = array("apache-access", "apache-error", "drupal-request", "drupal-watchdog", "php-error");

  foreach ($logTypes as $logType) {
    $request = $provider->getAuthenticatedRequest(
      'GET',
      'https://cloud.acquia.com/api/environments/' . $environmentId . '/logs/' . $logType,
      $accessToken,
      [
        'headers' => ['Accept' => 'application/json'],
      ]
    );

    $client = new Client();
    $response2 = $client->send($request);
    $responseBody = $response2->getBody();
    echo $responseBody;
    $data = json_decode($responseBody, true);
    $log_url = $data['url'];
    echo $log_url;

    $yesterday = date("Ymd", strtotime("-1 day"));

    $ch = curl_init();
    // Set the URL
    curl_setopt($ch, CURLOPT_URL, $log_url);
    // Set the destination for the downloaded file
    $fp = fopen('/mnt/gfs/'. $_ENV['AH_SITE_GROUP'] . $_ENV['AH_SITE_ENVIRONMENT'] . '/nobackup/yesterday_logs/' . $logType . '-' . $yesterday . '.gz', 'w');
    // Set the file as the output of the cURL request
    curl_setopt($ch, CURLOPT_FILE, $fp);
    // Execute the cURL request
    curl_exec($ch);
    // Close the cURL resource, and free system resources
    curl_close($ch);
    fclose($fp);
  }
} catch (IdentityProviderException $e) {
  // Failed to get the access token.
  exit($e->getMessage());
}
