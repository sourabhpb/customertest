<?php

// sleep timer (seconds)
$sleep = 600;

// set URLs here that need validation
$urls = [

  // covid
  'https://coronavirusguide.netbenefits.fidelity.com',
  'https://united.coronavirusguide.netbenefits.fidelity.com',

  // benefits
  'https://www.unileverrealbenefits.com',

  // plan change
  'https://www.401kplanchanges.com',
  'https://pepsico.mybenefitschanges.com/access-denied',
  'http://equinoxplanchange.fwccms.acsitefactory.com/access-denied',

  // total rewards
  'https://etrn.viewmytotalrewards.com/access-denied',
  'https://maximus.viewmytotalrewards.com/access-denied',
  'http://trssnapshot.fwccms.acsitefactory.com',

  // financial wellness
  'https://eng.fidelityglobalfinancialwellness.com',
  'https://cn.fidelityglobalfinancialwellness.com',
  'https://aptiv.fidelityglobalfinancialwellness.com',

  // headless
  'http://jnjelection.fwccms.acsitefactory.com',

  // sso
  'https://netbenefits-sso.fidelitymicrosite.com',
  'https://trs-sso.fidelitymicrosite.com',

  // sps
  'https://www.fidelitystockplansummit.com',

];

// start endless loop
while (true) {

  // check urls
  foreach ($urls as $url) {
    check_url($url);
  }

  // run every x seconds
  sleep($sleep);
}

function check_url($url)
{

  $timestamp = date('Y-m-d H:i:s');

  $curl = curl_init();

  curl_setopt_array($curl, array(
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 0,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'GET',
    CURLOPT_HTTPHEADER => array(),
  ));

  $response = curl_exec($curl);
  $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
  curl_close($curl);

  // cohesion check
  $cohesion_check = strstr($response, '<cohesion-placeholder>') ? 'COHESION_ERROR' : '';

  // status
  if ($http_code === 200) {
    if (!$cohesion_check) {
      $status = 'SUCCESS';
    } else {
      $status = 'ERROR_COHESION';
    }
  } else if (strstr($url, 'trs-sso') && $http_code === 400) {
    $status = 'SUCCESS';
  } else {
    $status = 'ERROR';
  }

  echo $timestamp . ' | ' . $url . ' | ' . $http_code . ' | ' . $status . "\n";
}

