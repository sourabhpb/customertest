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
    // Generate a request object using the access token.
    $request = $provider->getAuthenticatedRequest(
      'POST',
      'https://cloud.acquia.com/api/environments/' . $environmentId . '/logs/'. $logType,
      $accessToken,
    );

    // Send the request.
    $client = new Client();
    $response = $client->send($request);
    $responseBody = $response->getbody();

    echo $responseBody;
  }

} catch (IdentityProviderException $e) {
  // Failed to get the access token.
  exit($e->getMessage());
}
