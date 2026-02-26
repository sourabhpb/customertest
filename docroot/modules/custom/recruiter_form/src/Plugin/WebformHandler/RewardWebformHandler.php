<?php

namespace Drupal\recruiter_form\Plugin\WebformHandler;

use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\Core\TempStore\TempStoreException;
use Drupal\taxonomy\Entity\Term;
use Drupal\webform\Plugin\WebformHandlerBase;
use Drupal\webform\WebformSubmissionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Webform submission reward handler.
 *
 * @WebformHandler(
 *   id = "reward_calculation",
 *   label = @Translation("Reward Calculation"),
 *   category = @Translation("Reward Calculation"),
 *   description = @Translation("Trigger an reward on a submission."),
 *   cardinality =
 *   \Drupal\webform\Plugin\WebformHandlerInterface::CARDINALITY_UNLIMITED,
 *   results =
 *   \Drupal\webform\Plugin\WebformHandlerInterface::RESULTS_PROCESSED,
 *   submission =
 *   \Drupal\webform\Plugin\WebformHandlerInterface::SUBMISSION_OPTIONAL,
 * )
 */
final class RewardWebformHandler extends WebformHandlerBase {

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
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration()
  : array {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(WebformSubmissionInterface $webform_submission, $update = TRUE) {
    // Get an array of the values from the submission.
    $values = $webform_submission->getData();
    $str_search = ["$", "," , "", '%'];
    // Webform Submitted & Hidden Values start
    // Page 1 Data Start.
    $firstName = $values['first_name'];
    $lastName = $values['last_name'];
    $areYouMarried = $values['are_you_married'];
    // Page 1 Data End
    // Page 2 Data Start.
    $basePayRaw = $values['base_pay'];
    $basePay = str_replace($str_search, "", $basePayRaw);
    $incentivePayRaw = $values['incentive_pay'];
    $incentivePay = str_replace($str_search, "", $incentivePayRaw);
    $bonusPercentageRaw = $values['bonus_percentage'];
    $bonusPercentage = str_replace($str_search, "", $bonusPercentageRaw);
    $workLifeNid = $values['worklife_nid'];
    // Page 2 Data End
    // Page 3 Data Start.
    $preTaxRaw = $values['pre_tax'];
    $preTaxRaw = str_replace($str_search, "", $preTaxRaw);
    $rothDeferralRaw = $values['roth_deferral'];
    $rothDeferral = str_replace($str_search, "", $rothDeferralRaw);
    $afterTaxDeferralRaw = $values['after_tax_deferral'];
    $afterTaxDeferral = str_replace($str_search, "", $afterTaxDeferralRaw);
    $areYouOver50 = $values['are_you_over_50'];
    $esppPercentage = $values['espp_percentage'];
    $retirementNid = $values['reitement_nid'];
    // Page 3 Data End
    // Page 4 Data Start.
    $medicalPlan = $values['medical_plan'];
    $medicalCoverage = $values['medical_coverage'];
    $dentalPlan = $values['dental_plan'];
    $dentalCoverage = $values['dental_coverage'];
    $visionPlan = $values['vision_plan'];
    $visionCoverage = $values['vision_coverage'];
    $enrollSupplementalLifeInsurance = $values['enroll_in_supplemental_life_insurance_'];
    // Page 4 Data End
    // Webform Submitted & Hidden Values End
    // Pay Results Set Start.
    $bonusPercentDecimal = $bonusPercentage / 100;
    $bonusValue = round($basePay * $bonusPercentDecimal);
    $totalPay = $basePay + $incentivePay + $bonusValue;
    // Pay Results Set End
    // Retirement Results Set Start.
    $employer401Tax = $preTax + $rothDeferral;
    $totalTax = round(($preTax + $rothDeferral + $afterTaxDeferral) * $basePay / 100);
    $esppPercentDecimal = $esppPercentage / 100;
    $esppValue = round($basePay * $esppPercentDecimal);
    $retirementNode = $this->entityTypeManager->getStorage('node')->load($retirementNid);
    $retirementEntities = $retirementNode->get('field_retirement_coverage_detail')->referencedEntities();
    $catchUpLimit = $this->getEmployerWorkLifePriceDetails($retirementEntities, 'field_retirement_coverage', '349', $basePay);
    $deferralLimit = $this->getEmployerWorkLifePriceDetails($retirementEntities, 'field_retirement_coverage', '348', $basePay);
    $payCapLimit = $this->getEmployerWorkLifePriceDetails($retirementEntities, 'field_retirement_coverage', '350', $basePay);
    $matchPercentage = $this->getEmployerRetirementMatchDetails($retirementEntities, 'field_retirement_coverage', '351');
    $employee401k = $areYouOver50 == "Yes" ? min($totalTax, $catchUpLimit) : min($totalTax, $deferralLimit);
    $employer401k = $basePay > $payCapLimit ? ($employer401Tax < $matchPercentage ? round(($employer401Tax * $payCapLimit) / 100) : round(($matchPercentage * $payCapLimit) / 100)) : round(($matchPercentage * $basePay) / 100);
    $employeeRetirementContribution = $employee401k + $esppValue;
    // Retirement Results Set End
    // Medical Results Set Start.
    if ($medicalPlan == '353') {
      $employeeMedicalPlan = 0;
      $employerMedicalPlan = 0;
    }
    else {
      $employeeMedicalPlan = $this->getPlanDetails($medicalPlan, 'field_coverage_details', $medicalCoverage, $basePay);
      $employerMedicalPlan = $this->getEmployerDetails($medicalPlan, 'field_medical_plans', $medicalCoverage, $basePay);
    }
    if ($dentalPlan == '352') {
      $employeeDentalPlan = 0;
      $employerDentalPlan = 0;
    }
    else {
      $employeeDentalPlan = $this->getPlanDetails($dentalPlan, 'field_coverage_details', $dentalCoverage, $basePay);
      $employerDentalPlan = $this->getEmployerDetails($dentalPlan, 'field_dental_plans', $dentalCoverage, $basePay);
    }
    if ($visionPlan == '354') {
      $employeeVisionPlan = 0;
      $employerVisionPlan = 0;
    }
    else {
      $employeeVisionPlan = $this->getPlanDetails($visionPlan, 'field_coverage_details', $visionCoverage, $basePay);
      $employerVisionPlan = $this->getEmployerDetails($visionPlan, 'field_vision_plans', $visionCoverage, $basePay);
    }
    $employeeHealthContribution = $employeeMedicalPlan + $employeeDentalPlan + $employeeVisionPlan;
    $employerHealthContribution = $employerMedicalPlan + $employerDentalPlan + $employerVisionPlan;

    // Medical Results Set End
    // WorkLife Results Set Start.
    $node = $this->entityTypeManager->getStorage('node')->load($workLifeNid);
    $entities = $node->get('field_work_life_coverage')->referencedEntities();
    $lifeInsurance = $this->getEmployerWorkLifePriceDetails($entities, 'field_work_life_coverage', '321', $totalPay);
    $longTermDisability = $this->getEmployerWorkLifePriceDetails($entities, 'field_work_life_coverage', '336', $totalPay);
    $shortTermDisability = $this->getEmployerWorkLifePriceDetails($entities, 'field_work_life_coverage', '331', $totalPay);
    $employeeAssistanceProgram = $this->getEmployerWorkLifePriceDetails($entities, 'field_work_life_coverage', '341', $totalPay);
    $suppPercentage = $this->getEmployerRetirementMatchDetails($entities, 'field_work_life_coverage', '347');
    $supplementalLifeInsurance = $enrollSupplementalLifeInsurance == "Yes" ? round(($suppPercentage * $totalPay) / 100) : 0;
    $workLifeEmployerContribution = $lifeInsurance + $longTermDisability + $shortTermDisability + $employeeAssistanceProgram;
    // WorkLife Results Set End.
    try {
      $this->tempStoreFactory->get('reward_calculation_results')?->set('resultSet-' . $webform_submission->uuid(), [
        "firstName"                       => $firstName,
        "lastName"                        => $lastName,
        "areYouMarried"                   => $areYouMarried,
        "basePay"                         => "$" . number_format($basePay, 0, '.', ','),
        "bonusValue"                      => "$" . number_format($bonusValue, 0, '.', ','),
        "incentivePay"                    => "$" . number_format($incentivePay, 0, '.', ','),
        "totalPay"                        => "$" . number_format($totalPay, 0, '.', ','),
        "preTax"                          => "$" . number_format($preTax, 0, '.', ','),
        "rothDeferral"                    => "$" . number_format($rothDeferral, 0, '.', ','),
        "afterTaxDeferral"                => "$" . number_format($afterTaxDeferral, 0, '.', ','),
        "areYouOver50"                    => $areYouOver50,
        "esppValue"                       => "$" . number_format($esppValue, 0, '.', ','),
        "employer401k"                    => "$" . number_format($employer401k, 0, '.', ','),
        "employee401k"                    => "$" . number_format($employee401k, 0, '.', ','),
        "employeeRetirementContribution"  => "$" . number_format($employeeRetirementContribution, 0, '.', ','),
        "employeeMedicalPlan"             => $employeeMedicalPlan == 0 ? 'N/A' : "$" . number_format($employeeMedicalPlan, 0, '.', ','),
        "employeeDentalPlan"              => $employeeDentalPlan == 0 ? 'N/A' : "$" . number_format($employeeDentalPlan, 0, '.', ','),
        "employeeVisionPlan"              => $employeeVisionPlan == 0 ? 'N/A' : "$" . number_format($employeeVisionPlan, 0, '.', ','),
        "employeeHealthContribution"      => $employeeHealthContribution == 0 ? 'N/A' : "$" . number_format($employeeHealthContribution, 0, '.', ','),
        "employerMedicalPlan"             => $employerMedicalPlan == 0 ? 'N/A' : "$" . number_format($employerMedicalPlan, 0, '.', ','),
        "employerDentalPlan"              => $employerDentalPlan == 0 ? 'N/A' : "$" . number_format($employerDentalPlan, 0, '.', ','),
        "employerVisionPlan"              => $employerVisionPlan == 0 ? 'N/A' : "$" . number_format($employerVisionPlan, 0, '.', ','),
        "employerHealthContribution"      => $employerHealthContribution == 0 ? 'N/A' : "$" . number_format($employerHealthContribution, 0, '.', ','),
        "enrollSupplementalLifeInsurance" => $enrollSupplementalLifeInsurance,
        "lifeInsurance"                   => "$" . number_format($lifeInsurance, 0, '.', ','),
        "longTermDisability"              => "$" . number_format($longTermDisability, 0, '.', ','),
        "shortTermDisability"             => "$" . number_format($longTermDisability, 0, '.', ','),
        "supplementalLifeInsurance"       => "$" . number_format($supplementalLifeInsurance, 0, '.', ','),
        "employeeAssistanceProgram"       => "$" . number_format($employeeAssistanceProgram, 0, '.', ','),
        "workLifeEmployerContribution"    => "$" . number_format($workLifeEmployerContribution, 0, '.', ','),
      ]);
    }
    catch (TempStoreException $e) {
    }
  }

  /**
   * Calculate Work Life details.
   */
  public function getEmployerWorkLifePriceDetails($entities, $field_info, $plan_tid, $paySet): float|int|array {

    $results = [];
    $i = 0;
    foreach ($entities as $entity) {
      if ($entity->get($field_info)->target_id && $plan_tid == $entity->get($field_info)->target_id) {
        $results[$i]['field_coverage'] = $entity->get($field_info)->target_id;
        $results[$i]['field_coverage_name'] = Term::load($entity->get($field_info)->target_id)
          ->get('name')->value;
        $results[$i]['field_value'] = $entity->get('field_value')
          ->getValue()[0]['value'];
        $results[$i]['field_value_type'] = $entity->get('field_value_type')->target_id;
        $results[$i]['field_value_type_name'] = Term::load($entity->get('field_value_type')->target_id)
          ->get('name')->value;
      }
      $i++;
    }
    return $this->getValues($results, $paySet);
  }

  /**
   * Calculate retirement details.
   */
  public function getEmployerRetirementMatchDetails($entities, $field_info, $plan_tid) {

    $results = '';
    $i = 0;
    foreach ($entities as $entity) {
      if ($entity->get($field_info)->target_id && $plan_tid == $entity->get($field_info)->target_id) {
        $results = $entity->get('field_value')->getValue()[0]['value'];
      }
      $i++;
    }
    return $results;
  }

  /**
   * Calculate Plan details.
   */
  public function getPlanDetails($tid, $field_name, $plan_tid, $paySet): float|array|int {

    $term = $this->entityTypeManager->getStorage('taxonomy_term')
      ->load($tid);
    $dams = $term
      ->get($field_name)
      ->referencedEntities();
    return $this->getPriceDetails($dams, $plan_tid, $paySet);
  }

  /**
   * Calculate get Employer Details.
   */
  public function getEmployerDetails($tid, $field_name, $plan_tid, $paySet): float|array|int {

    $nodes = $this->entityTypeManager
      ->getStorage('node')
      ->loadByProperties([$field_name => $tid]);

    foreach ($nodes as $node) {
      $entities = $node->get('field_cov')->referencedEntities();
    }

    return $this->getPriceDetails($entities, $plan_tid, $paySet);
  }

  /**
   * Calculate get Price Details.
   */
  public function getPriceDetails($entities, $plan_tid, $paySet): float|int|array {

    $results = [];
    $i = 0;
    foreach ($entities as $entity) {
      if ($entity->get('field_coverage')->target_id && $plan_tid == $entity->get('field_coverage')->target_id) {

        $results[$i]['field_coverage'] = $entity->get('field_coverage')->target_id;

        $results[$i]['field_coverage_name'] = Term::load($entity->get('field_coverage')->target_id)
          ->get('name')->value;

        $results[$i]['field_value'] = $entity->get('field_value')
          ->getValue()[0]['value'];

        $results[$i]['field_value_type'] = $entity->get('field_value_type')->target_id;
        $results[$i]['field_value_type_name'] = Term::load($entity->get('field_value_type')->target_id)
          ->get('name')->value;
      }
      $i++;
    }
    return $this->getValues($results, $paySet);
  }

  /**
   * Get values Details.
   */
  public function getValues($results, $paySet): float|array|int {
    $resultDataSet = [];
    foreach ($results as $result) {
      if ($result['field_value_type_name'] == "Dollar") {
        $resultDataSet = $result['field_value'];
      }
      else {
        $workLifeDecimal = $result['field_value'] / 100;
        $resultDataSet = $paySet * $workLifeDecimal;
      }
    }
    return $resultDataSet;
  }

}
