<?php

/**
 * @file
 * ACSF pre-settings-php hook.
 *
 * @see https://docs.acquia.com/site-factory/tiers/paas/workflow/hooks
 *
 * phpcs:disable DrupalPractice.CodeAnalysis.VariableAnalysis
 */

// Cohesion disabled sites listing.
// Add sites to array if they have Cohesion disabled.
$cohesion_disabled_sites = [
  // TRS SSO endpoints
  'trs-sso.fidelitymicrosite.com',
  'trs-sso-test.fidelitymicrosite.com',

  // NB SSO endpoints
  'netbenefits-sso.fidelitymicrosite.com',
  'netbenefits-sso-test.fidelitymicrosite.com',

  // Headless sites
  'jnjelection.fwccms.acsitefactory.com',
  'jnjelection.test-fwccms.acsitefactory.com',
  'jnjelection.dev-fwccms.acsitefactory.com',
  'jnjelection-headless-test.fidelitymicrosite.com',
  'jnjelection-headless.fidelitymicrosite.com',
  // PPG
  'ppgelection.fwccms.acsitefactory.com',
  '20210920ppgelection.fwccms.acsitefactory.com',
  'ppgelection.test-fwccms.acsitefactory.com',
  '20210920ppgelection.test-fwccms.acsitefactory.com',
  'ppgelection.dev-fwccms.acsitefactory.com',
  '20210920ppgelection.dev-fwccms.acsitefactory.com',
  'ppgelection-headless.fidelitymicrosite.com',
  'ppgelection-headless-test.fidelitymicrosite.com',
  // Salesforce
  'salesforce-headless.fidelitymicrosite.com',
  'salesforce-headless-test.fidelitymicrosite.com',
  'salesforce.fwccms.acsitefactory.com',
  '20220426salesforce.fwccms.acsitefactory.com',
  'salesforce.test-fwccms.acsitefactory.com',
  '20220426salesforce.test-fwccms.acsitefactory.com',
  'salesforce.dev-fwccms.acsitefactory.com',
  '20220426salesforce.dev-fwccms.acsitefactory.com',
  // KIN HPE
  'kinhpe.fwccms.acsitefactory.com',
  '20220722kinhpe.fwccms.acsitefactory.com',
  'kinhpe.test-fwccms.acsitefactory.com',
  '20220722kinhpe.test-fwccms.acsitefactory.com',
  'kinhpe.dev-fwccms.acsitefactory.com',
  '20220722kinhpe.dev-fwccms.acsitefactory.com',

  // Centralized Headless
  'centralized-headless.fidelitymicrosite.com',
  'centralized-headless-test.fidelitymicrosite.com',
  'centralizedheadless.fwccms.acsitefactory.com',
  '20220722centralizedheadless.fwccms.acsitefactory.com',
  'centralizedheadless.test-fwccms.acsitefactory.com',
  '20220722centralizedheadless.test-fwccms.acsitefactory.com',
  'centralizedheadless.dev-fwccms.acsitefactory.com',
  '20220722centralizedheadless.dev-fwccms.acsitefactory.com',
  'centralizedheadlesspreview.test-fwccms.acsitefactory.com',
  'centralizedbounteous.dev-fwccms.acsitefactory.com',

  // Centralized KIN
  'centralized-kin.fidelitymicrosite.com',
  'centralized-kin-test.fidelitymicrosite.com',
  'centralizedkin.fwccms.acsitefactory.com',
  '20221205centralizedkin.fwccms.acsitefactory.com',
  'centralizedkin.test-fwccms.acsitefactory.com',
  '20221205centralizedkin.test-fwccms.acsitefactory.com',
  'centralizedkin.dev-fwccms.acsitefactory.com',
  '20221205centralizedkin.dev-fwccms.acsitefactory.com',

  // Centralized TRS
  'centralized-trs.fidelitymicrosite.com',
  'centralizedtrs.fwccms.acsitefactory.com',
  '20230201centralizedtrs.fwccms.acsitefactory.com',
  'centralizedtrs.test-fwccms.acsitefactory.com',
  '20230201centralizedtrs.test-fwccms.acsitefactory.com',
  'centralizedtrs.dev-fwccms.acsitefactory.com',
  '20230201centralizedtrs.dev-fwccms.acsitefactory.com',

  // Centralized Global
  'centralized-global.fidelitymicrosite.com',
  'centralizedglobal.fwccms.acsitefactory.com',
  '20230315centralizedglobal.fwccms.acsitefactory.com',
  'centralizedglobal.test-fwccms.acsitefactory.com',
  '20230315centralizedglobal.test-fwccms.acsitefactory.com',
  'centralizedglobal.dev-fwccms.acsitefactory.com',
  '20230315centralizedglobal.dev-fwccms.acsitefactory.com',

  // Centralized Nylon
  'centralized-nylon.fidelitymicrosite.com',
  'centralizednylon.fwccms.acsitefactory.com',
  '20230413centralizednylon.fwccms.acsitefactory.com',
  'centralizednylon.test-fwccms.acsitefactory.com',
  '20230413centralizednylon.test-fwccms.acsitefactory.com',
  'centralizednylon.dev-fwccms.acsitefactory.com',
  '20230413centralizednylon.dev-fwccms.acsitefactory.com',

  // Centralized SS&C
  'centralized-ssc.fidelitymicrosite.com',
  'centralizedssc.fwccms.acsitefactory.com',
  '20230413centralizedssc.fwccms.acsitefactory.com',
  'centralizedssc.test-fwccms.acsitefactory.com',
  '20230413centralizedssc.test-fwccms.acsitefactory.com',
  'centralizedssc.dev-fwccms.acsitefactory.com',
  '20230413centralizedssc.dev-fwccms.acsitefactory.com',

  // Fdas Site remove after deployment
  'fidelitydigitalassets.fwccms.acsitefactory.com',
  '20230531fidelitydigitalassets.fwccms.acsitefactory.com',
  'fidelitydigitalassets.test-fwccms.acsitefactory.com',
  '20230531fidelitydigitalassets.test-fwccms.acsitefactory.com',
  'fidelitydigitalassets.dev-fwccms.acsitefactory.com',
  '20230531fidelitydigitalassets.dev-fwccms.acsitefactory.com',
];

// Assume cohesion enabled, default TRUE.
$cohesion_enabled = TRUE;

// Check request for site match.
foreach ($cohesion_disabled_sites as $site) {
  if (strpos(strtolower($_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']), $site) !== false) {
    $cohesion_enabled = FALSE;
    break;
  }
}

// Move Cohesion templates to the database if Cohesion enabled.
if ($cohesion_enabled) {
  $settings['container_yamls'][] = DRUPAL_ROOT . '/../cohesion/services.yml';
}
