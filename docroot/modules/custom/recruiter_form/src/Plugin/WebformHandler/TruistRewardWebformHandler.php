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
 *   id = "truist_reward_calculation",
 *   label = @Translation("Truist Reward Calculation"),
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
final class TruistRewardWebformHandler extends WebformHandlerBase {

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
  public function defaultConfiguration(): array {
    return [];
  }

  /**
   * {@inheritdoc}
   */
  public function postSave(WebformSubmissionInterface $webform_submission, $update = TRUE) {
    // Get an array of the values from the submission.
    $values = $webform_submission->getData();
    $hidePension = "";
    $hideHSA = "";
    $pensionNotesTwo = "";
    $pensionNotesThree = "";
    $str_search = ["$", ",", "", '%'];
    // Webform Submitted & Hidden Values start
    // Page 1 Data Start.
    $firstName = $values['first_name'];
    $lastName = $values['last_name'];
    $yearOfBirth = $values['year_of_birth'];
    $currentYear = date('Y');
    $age = $currentYear - $yearOfBirth;
    // Page 1 Data End
    // Page 2 Data Start.
    $basePayRaw = $values['base_pay'];
    $basePay = str_replace($str_search, "", $basePayRaw);
    $bonusPercentageRaw = $values['bonus_percentage'];
    $bonusPercentage = str_replace($str_search, "", $bonusPercentageRaw);
    // Pay Results Set Start.
    $bonusPercentDecimal = $bonusPercentage / 100;
    $bonusValue = round($basePay * $bonusPercentDecimal);
    $totalPay = $basePay + $bonusValue;
    // Page 2 Data End.
    // Page 3 Data Start.
    $annual401ContributionRateRaw = $values['annual_401k_contribution_rate'] == '' ? 0 : $values['annual_401k_contribution_rate'];
    $annualCatchupElectionRaw = $values['annual_catch_up_election'] == '' ? 0 : $values['annual_catch_up_election'];
    $annualNQDCContributionRateRaw = $values['annual_nqdc_contribution_rate_if_applicable_'] == '' ? 0 : $values['annual_nqdc_contribution_rate_if_applicable_'];
    $annual401ContributionRate = str_replace($str_search, "", $annual401ContributionRateRaw);
    $annualCatchupElection = str_replace($str_search, "", $annualCatchupElectionRaw);
    $annualNQDCContributionRate = str_replace($str_search, "", $annualNQDCContributionRateRaw);
    // Check if catch-up is eligible or not.
    if ($age >= 50) {
      $catchupEligibility = TRUE;
    }
    else {
      $catchupEligibility = FALSE;
    }

    if ($age >= 60 && $age <= 63) {
      $superCatchupEligibility = TRUE;
    }
    else {
      $superCatchupEligibility = FALSE;
    }

    $elig401kMatchTotal = $this->getElig401kMatchTotal($totalPay, $currentYear);
    $retirementEmployeeContribution = $this->get401kEmployeeContribution($elig401kMatchTotal, $annualCatchupElection, $annual401ContributionRate, $catchupEligibility, $currentYear, $superCatchupEligibility);

    $retirementEmployerContribution = $elig401kMatchTotal * min(0.04, ($annual401ContributionRate / 100));
    $totalCompNqdc = $totalPay;
    $unlimitedDeferrals = $totalCompNqdc * ($annualNQDCContributionRate / 100);
    if ($totalCompNqdc <= $elig401kMatchTotal || $unlimitedDeferrals == 0) {
      $nqdcEmployeeContribution = 0;
    }
    else {
      $nqdcEmployeeContribution = $unlimitedDeferrals - $retirementEmployeeContribution;
    }

    // Final Retirement Output.
    $totalEmployeeRetirement = $retirementEmployeeContribution + $nqdcEmployeeContribution;
    $totalEmployerRetirement = $retirementEmployerContribution;
    if ($totalEmployerRetirement > 0) {
      $chartsEmployerHealthContribution = $totalEmployerRetirement;
    }
    else {
      $chartsEmployerHealthContribution = 'N/A';
    }

    // Page 3 Data End
    // Page 4 Data Start.
    $payCode = $this->getPayCode($basePay);
    $medicalPlan = $values['medical_plan'];
    $medicalCoverage = $values['medical_coverage'];
    // Final medical output.
    $medicalCoverageValue = $this->getMedicalCoverageValue($medicalPlan, $payCode, $medicalCoverage);
    $medicalEmployeeCost = round($medicalCoverageValue * 24);
    $employerMedicalCoverage = $this->getMedicalEmployerCoverage($medicalCoverage);
    $medicalEmployerCost = round($employerMedicalCoverage * 12);
    $dentalPlan = $values['dental_plan'];
    $dentalCoverage = $values['dental_coverage'];

    // Final Dental Output.
    $dentalCoverageValue = $this->getEmployeeCoverage($dentalPlan, $dentalCoverage);
    $dentalEmployeeCost = round($dentalCoverageValue * 24);
    $visionPlan = $values['vision_plan'];
    $visionCoverage = $values['vision_coverage'];
    $visionCoverageValue = $this->getEmployeeCoverage($visionPlan, $visionCoverage);

    // Final Vision Output.
    $visionEmployeeCost = round($visionCoverageValue * 24);

    // Supplemental Life Insurance.
    $supplementalLifeInput = $values['supplemental_life_insurance'];
    $supplementalValue = $this->getSupplementalValue($supplementalLifeInput);
    $addLifeInsuranceAmount = $basePay * $supplementalValue;
    $addlifeInsuranceRate = $this->getLifeInsuranceRate($age);

    // Final Supplemental Output.
    $supplementalLifeInsurance = ($addLifeInsuranceAmount / 1000) * $addlifeInsuranceRate;

    // HSA output.
    $hsaEmployeeContributionRaw = $values['hsa_annual_contribution'];
    if (!$hsaEmployeeContributionRaw) {
      $hsaEmployeeContributionRaw = 0;
    }
    $checkHSA = $this->checkHsaContribution($medicalPlan);
    $showHSA = $checkHSA['showHSA'];
    if ($showHSA) {
      $hsaEmployeeContribution = str_replace($str_search, "", $hsaEmployeeContributionRaw);
    }
    else {
      $hideHSA = $this->hideData();
    }
    $eligibleHSA = $checkHSA['eligibleHSA'];
    if ($eligibleHSA) {
      $employerHSACoverage = $this->getHsaEmployerContribution($medicalCoverage);
      $hsaEmployerContribution = $employerHSACoverage;
    }
    else {
      $hideHSA = $this->hideData();
      $hsaEmployerContribution = 0;
    }

    if (!isset($hsaEmployeeContribution)) {
      $hsaEmployeeContribution = 0;
    }

    // Health & Insurance total pay.
    $totalHealthEmployeeCost = $medicalEmployeeCost + $dentalEmployeeCost + $visionEmployeeCost + floatval($hsaEmployeeContribution) + $supplementalLifeInsurance;
    $totalHealthEmployerCost = $medicalEmployerCost + floatval($hsaEmployerContribution);
    if ($totalHealthEmployerCost > 0) {
      $chartstotalHealthEmployerCost = $totalHealthEmployerCost;
    }
    else {
      $chartstotalHealthEmployerCost = 'N/A';
    }

    // Pension.
    $jobCode = $values['job_code'];
    $pensionAmountFactor = 0.01;
    $pensionAgeConstant = 35;
    $pensionAgeFactor = 0.005;
    $owbAgeFactor = ["55" => 0.50, "60" => 0.86];
    // Over 60.
    $pensionAgeOver60 = $age >= 60 ? $age + 5 : "";
    $startYear = 2026;
    $endYear = $yearOfBirth + 300;
    $initialValue = 360000;
    // 2% increment
    $incrementRate = 0.02;
    $ages = [55, 60, 65];
    $pensionAmounts = [];
    $getEligibleComp = $this->getEligibleComp($startYear, $endYear, $initialValue, $incrementRate);

    $eligibleComp = $getEligibleComp[$currentYear];

    // Hide pension table conditionally on age.
    $hiddenData = $this->hideData();
    $pensionHide60 = $age >= 60 ? "" : $hiddenData;
    $pensionHideBelow60 = $age >= 60 ? $hiddenData : "";

    switch ($jobCode) {
      case 1:
        $pensionNotesThree = $this->hideData();
        $pensionNotesTwo = $this->hideData();
        $hidePension = $this->hideData();
        $eligibleTotalComp = 0;
        break;

      case 2:
        $pensionNotesThree = $this->hideData();
        $eligibleTotalComp = min($eligibleComp, $totalPay);
        break;

      case 3:
        $pensionNotesTwo = $this->hideData();
        $eligibleTotalComp = $totalPay;
        break;

      default:
        // Handle other cases or throw an error.
        break;
    }

    $nraYear = $this->getNraYear($yearOfBirth);
    if ($age < 60) {
      foreach ($ages as $retirementAge) {
        $retirementYear = ($retirementAge - $age) + $currentYear;
        if ($retirementYear > $currentYear) {
          $getCompAverage = $this->getCompAverage($currentYear, $jobCode, $getEligibleComp, $eligibleTotalComp);
          $compAverage = $getCompAverage[$retirementYear];
          $staticWageBase = $this->getStaticWageBase($retirementYear, $endYear, $retirementAge);
          $nraAverage = $this->getNraAverage($staticWageBase, $pensionAgeConstant, $nraYear);
          $overWage = max(0, $compAverage - $nraAverage);
          if ($retirementAge != 65) {
            $ageFactor = $owbAgeFactor[$retirementAge];
          }

          if ($retirementAge == 65) {
            $pensionAmounts[$retirementAge] = round((($pensionAmountFactor * (min($pensionAgeConstant, ($retirementAge - $age))) * $compAverage) + ($pensionAgeFactor * (min($pensionAgeConstant, ($retirementAge - $age))) * $overWage)), 2);
          }
          else {
            $pensionAmounts[$retirementAge] = round((($pensionAmountFactor * (min($pensionAgeConstant, ($retirementAge - $age))) * $compAverage) * $ageFactor + ($pensionAgeFactor * (min($pensionAgeConstant, ($retirementAge - $age))) * $overWage * $ageFactor)), 2);
          }
        }
        else {
          $pensionAmounts[$retirementAge] = 0;
        }
      }
    }
    else {
      $retirementYear = ($pensionAgeOver60 - $age) + $currentYear;
      $retirementAge = $pensionAgeOver60;
      $getCompAverage = $this->getCompAverage($currentYear, $jobCode, $getEligibleComp, $eligibleTotalComp);
      $compAverage = $getCompAverage[$retirementYear];
      $retirementYear65 = (65 - $age) + $currentYear;
      $staticWageBase = $this->getStaticWageBase($retirementYear65, $endYear, $retirementAge);
      $nraAverage = $this->getNraAverage($staticWageBase, $pensionAgeConstant, $nraYear);
      $overWage = max(0, $compAverage - $nraAverage);
      $pensionAmounts[$retirementAge] = round((($pensionAmountFactor * (min($pensionAgeConstant, ($retirementAge - $age))) * $compAverage) + ($pensionAgeFactor * (min($pensionAgeConstant, ($retirementAge - $age))) * $overWage)), 2);
    }

    // Total Rewards.
    $totalRewards = $totalPay + $totalEmployerRetirement + $totalHealthEmployerCost;

    try {
      // Set new data.
      $this->tempStoreFactory->get('reward_calculation_results')?->set('resultSet-' . $webform_submission->uuid(), [
        "firstName" => $firstName,
        "lastName" => $lastName,
        "basePay" => "$" . number_format($basePay, 0, '.', ','),
        "bonusValue" => $bonusValue == 0 ? "N/A" : "$" . number_format($bonusValue, 0, '.', ','),
        "totalPay" => "$" . number_format($totalPay, 0, '.', ','),
        "medicalEmployeeCost" => $medicalEmployeeCost == 0 ? "N/A" : "$" . number_format($medicalEmployeeCost, 0, '.', ','),
        "medicalEmployerCost" => $medicalEmployerCost == 0 ? "N/A" : "$" . number_format($medicalEmployerCost, 0, '.', ','),
        "dentalEmployeeCost" => $dentalEmployeeCost == 0 ? "N/A" : "$" . number_format($dentalEmployeeCost, 0, '.', ','),
        "visionEmployeeCost" => $visionEmployeeCost == 0 ? "N/A" : "$" . number_format($visionEmployeeCost, 0, '.', ','),
        "hsaEmployeeCost" => $hsaEmployeeContribution == 0 ? "N/A" : "$" . number_format($hsaEmployeeContribution, 0, '.', ','),
        "hsaEmployerCost" => $hsaEmployerContribution == 0 ? "N/A" : "$" . number_format($hsaEmployerContribution, 0, '.', ','),
        "employeeHealthContribution" => $totalHealthEmployeeCost == 0 ? "N/A" : "$" . number_format($totalHealthEmployeeCost, 0, '.', ','),
        "employerHealthContribution" => $totalHealthEmployerCost == 0 ? "N/A" : "$" . number_format($totalHealthEmployerCost, 0, '.', ','),
        "chartstotalHealthEmployerCost" => $chartstotalHealthEmployerCost,
        "supplementalLifeInsurance" => $supplementalLifeInsurance == 0 ? "N/A" : "$" . number_format($supplementalLifeInsurance, 0, '.', ','),
        "retirementEmployeeContribution" => $retirementEmployeeContribution == 0 ? "N/A" : "$" . number_format($retirementEmployeeContribution, 0, '.', ','),
        "retirementEmployerContribution" => $retirementEmployerContribution == 0 ? "N/A" : "$" . number_format($retirementEmployerContribution, 0, '.', ','),
        "nqdcEmployeeContribution" => $nqdcEmployeeContribution == 0 ? "N/A" : "$" . number_format($nqdcEmployeeContribution, 0, '.', ','),
        "employee401k" => $totalEmployeeRetirement == 0 ? "N/A" : "$" . number_format($totalEmployeeRetirement, 0, '.', ','),
        "employer401k" => $totalEmployerRetirement == 0 ? "N/A" : "$" . number_format($totalEmployerRetirement, 0, '.', ','),
        "chartsEmployerHealthContribution" => $chartsEmployerHealthContribution,
        "totalPension55" => array_key_exists(55, $pensionAmounts) && $pensionAmounts[55] != 0 ? "$" . number_format($pensionAmounts[55], 0, '.', ',') : "N/A",
        "totalPension60" => array_key_exists(60, $pensionAmounts) && $pensionAmounts[60] != 0 ? "$" . number_format($pensionAmounts[60], 0, '.', ',') : "N/A",
        "totalPension65" => array_key_exists(65, $pensionAmounts) && $pensionAmounts[65] != 0 ? "$" . number_format($pensionAmounts[65], 0, '.', ',') : "N/A",
        "totalPensionOver60" => array_key_exists($pensionAgeOver60, $pensionAmounts) && $pensionAmounts[$pensionAgeOver60] == 0 ? "N/A" : "$" . number_format($pensionAmounts[$pensionAgeOver60], 0, '.', ','),
        "totalRewards" => $totalRewards == 0 ? "N/A" : "$" . number_format($totalRewards, 0, '.', ','),
        "hidePension" => $hidePension,
        "hideHSA" => $hideHSA,
        "pensionNotesHide3" => $pensionNotesThree,
        "pensionNotesHide2" => $pensionNotesTwo,
        "pensionOver60" => $pensionAgeOver60,
        "pensionHideBelow60" => $pensionHideBelow60,
        "pensionHide60" => $pensionHide60,
      ]);
    }
    catch (TempStoreException $e) {
    }
  }

  /**
   * Hide Data.
   */
  public function hideData() {
    return "coh-style-hide-data";
  }

  /**
   * Get NRA Year.
   */
  public function getNraYear($yearOfBirth) {
    $ssaNormalRetirement = [
      "1940" => 65,
      "1941" => 65.66,
      "1942" => 65.83,
      "1954" => 66,
      "1955" => 66.16,
      "1956" => 66.33,
      "1957" => 66.5,
      "1958" => 65.66,
      "1959" => 66.83,
      "1960" => 67,
    ];

    // Default value.
    $retirementAge = end($ssaNormalRetirement);
    $previousYear = key($ssaNormalRetirement);

    foreach ($ssaNormalRetirement as $year => $age) {
      if ($yearOfBirth == intval($year)) {
        $retirementAge = $age;
        break;
      }
      elseif ($yearOfBirth < intval($year)) {
        $retirementAge = $ssaNormalRetirement[$previousYear];
        break;
      }
      $previousYear = $year;
    }

    $retirementYear = $yearOfBirth + $retirementAge;

    return floor($retirementYear);
  }

  /**
   * Get Eligible Comp.
   */
  public function getEligibleComp($startYear, $endYear, $initialValue, $incrementRate) {
    $values = [];
    $currentValue = $initialValue;

    for ($year = $startYear; $year <= $endYear; $year++) {
      $values[$year] = $currentValue;
      $currentValue += $currentValue * $incrementRate;
    }

    return $values;
  }

  /**
   * Get Comp Average.
   */
  public function getCompAverage($baseYear, $jobCode, $getEligibleComp, $eligibleTotalComp) {
    $averageCompResult = [];
    $compResult = [];
    // 68 years
    $endYear = $baseYear + 150;
    $previousYearComp = $eligibleTotalComp;
    $averageCompResult[$baseYear] = $eligibleTotalComp;
    $compResult[$baseYear] = $eligibleTotalComp;

    for ($year = $baseYear + 1; $year <= $endYear; $year++) {
      $eligibleComp = $getEligibleComp[$year];
      if ($jobCode == 2) {
        $thisYearComp = min($previousYearComp * 1.02, $eligibleComp);
      }
      else {
        $thisYearComp = $previousYearComp * 1.02;
      }
      // Add this year's compensation to the array.
      $compResult[$year] = $thisYearComp;
      $splitKey = $year;
      // Find the index of the key.
      $yearKeys = array_keys($compResult);
      $splitIndex = array_search($splitKey, $yearKeys);
      // Split the array into two at the index.
      $compSplitValues = array_slice($compResult, 0, $splitIndex + 1, TRUE);
      $count = count($compSplitValues);
      if ($count < 5) {
        $averageComp = array_sum($compSplitValues) / $count;
      }
      else {
        $compSplitValues = array_slice($compSplitValues, -5);
        $averageComp = array_sum($compSplitValues) / 5;
      }
      $averageCompResult[$year] = $averageComp;
      $previousYearComp = $thisYearComp;
    }
    return $averageCompResult;
  }

  /**
   * Get NRA Average.
   */
  public function getNraAverage($staticWageBase, $pensionAgeConstant, $nraYear) {
    $total = 0;
    $count = 0;

    // Calculate the start year based on the pension age constant.
    $startYear = $nraYear - $pensionAgeConstant;

    // Iterate over the static wage base array.
    foreach ($staticWageBase as $year => $wage) {
      // If the year is within the range of interest.
      if ($year > $startYear && $year <= $nraYear) {
        // Add the wage to the total.
        $total += $wage;
        // Increment the count.
        $count++;
      }
    }

    // Calculate the average.
    $average = $total / $count;

    // Return the average.
    return $average;
  }

  /**
   * Get Static Wage Bases.
   */
  public function getStaticWageBase($retirementYear, $endYear, $retirementAge) {
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree('wage_base');
    $data = [];
    foreach ($terms as $term) {
      $term = Term::load($term->tid);
      $field_wage_value = $term->get('field_wage_value')->getValue();
      $data[$term->getName()] = $field_wage_value[0]['value'];
    }
    $staticData = $data;
    $baseYear = array_key_last($staticData);
    $baseWage = $staticData[$baseYear];
    if ($retirementAge == 55) {
      for ($year = $baseYear + 1; $year <= $endYear; $year++) {
        if ($retirementYear >= $year) {
          // Update the base wage value.
          $baseWage *= 1.04;
        }
        $staticData[$year] = round($baseWage);
      }
    }
    else {
      for ($year = $baseYear + 1; $year <= $endYear; $year++) {
        if ($retirementYear > $year) {
          // Update the base wage value.
          $baseWage *= 1.04;
        }
        $staticData[$year] = round($baseWage);
      }
    }
    return $staticData;
  }

  /**
   * Eligible 401k Match Total.
   */
  public function getElig401kMatchTotal($totalPay, $currentYear) {
    $query = \Drupal::entityQuery('taxonomy_term');
    $query->condition('vid', "limits")
      ->accessCheck(TRUE);
    $tids = $query->execute();
    if (!empty($tids)) {
      $terms = Term::loadMultiple($tids);
      foreach ($terms as $term) {
        $year = $term->label();
        if ($year == $currentYear) {
          $field_limits = $term->get('field_limits');
          if ($field_limits) {
            foreach ($field_limits as $item) {
              $paragraph = $item->entity;
              if ($paragraph) {
                $limit = $paragraph->get('field_category')->value;
                if ($limit == '401(a)(17)') {
                  $salaryLimit = $paragraph->get('field_salary_limit')->value;
                }
              }
            }
          }
        }
      }
    }
    return min($salaryLimit, $totalPay);
  }

  /**
   * Retirement Employee Contribution.
   */
  public function get401kEmployeeContribution($elig401kMatchTotal, $annualCatchupElection, $annual401ContributionRate, $catchupEligibility, $currentYear, $superCatchupEligibility) {
    $query = \Drupal::entityQuery('taxonomy_term');
    $query->condition('vid', "limits")
      ->accessCheck(TRUE);
    $tids = $query->execute();
    if (!empty($tids)) {
      $terms = Term::loadMultiple($tids);
      foreach ($terms as $term) {
        $year = $term->label();
        if ($year == $currentYear) {
          $field_limits = $term->get('field_limits');
          if ($field_limits) {
            foreach ($field_limits as $item) {
              $paragraph = $item->entity;
              if ($paragraph) {
                $limit = $paragraph->get('field_category')->value;
                if ($limit == '402(g)') {
                  $maxDeferral = $paragraph->get('field_salary_limit')->value;
                }
                if ($limit == '414(v)') {
                  $maxCatchup = $paragraph->get('field_salary_limit')->value;
                }
                if ($limit == '414_v_1') {
                  $maxSuperCatchup = $paragraph->get('field_salary_limit')->value;
                }
              }
            }
          }
        }
      }
    }
    if (!$superCatchupEligibility) {
      if ($catchupEligibility) {
        $retirementEmployeeContribution = min((($elig401kMatchTotal * ($annual401ContributionRate / 100)) + $annualCatchupElection), ($maxDeferral + $maxCatchup));
      }
      else {
        $retirementEmployeeContribution = min(($elig401kMatchTotal * ($annual401ContributionRate / 100)), $maxDeferral);
      }
    }
    elseif ($catchupEligibility) {
      $retirementEmployeeContribution = min((($elig401kMatchTotal * ($annual401ContributionRate / 100)) + $annualCatchupElection), ($maxDeferral + $maxSuperCatchup));
    }
    else {
      $retirementEmployeeContribution = min(($elig401kMatchTotal * ($annual401ContributionRate / 100)), $maxDeferral);
    }
    return $retirementEmployeeContribution;
  }

  /**
   * Supplemental value.
   */
  public function getSupplementalValue($supplementalLifeInput) {
    $term = Term::load($supplementalLifeInput);
    if ($term) {
      return $term->get('field_supplemental_value')->value;
    }
  }

  /**
   * Get Life Insurance Rate.
   */
  public function getLifeInsuranceRate($age) {
    $query = \Drupal::entityQuery('taxonomy_term');
    $query->condition('vid', "supplemental_insurance_rates")
      ->accessCheck(TRUE);
    $tids = $query->execute();

    if (!empty($tids)) {
      $terms = Term::loadMultiple($tids);
      foreach ($terms as $term) {
        $min = $term->get('field_rate_min')->value;
        $max = $term->get('field_rate_max')->value;
        if ($age >= $min && $age <= $max) {
          return $term->get('field_rate_value')->value;
        }
      }
    }
    return NULL;
  }

  /**
   * Check HSA Eligibility.
   */
  public function checkHsaContribution($medicalPlan) {
    $term = Term::load($medicalPlan);
    $checkHSA = [];
    if ($term) {
      $showHSA = $term->get('field_show_hsa_contribution')->value;
      $eligibleHSA = $term->get('field_hsa_eligible')->value;
      $checkHSA['showHSA'] = $showHSA;
      $checkHSA['eligibleHSA'] = $eligibleHSA;
      return $checkHSA;
    }
  }

  /**
   * Get HSA Contribution.
   */
  public function getHsaEmployerContribution($medicalCoverage) {
    $term = Term::load($medicalCoverage);
    if ($term) {
      $employerCoverage = $term->get('field_hsa_employer_coverage')->value;
      return floatval($employerCoverage);
    }
  }

  /**
   * Medical Employer Coverage.
   */
  public function getMedicalEmployerCoverage($medicalCoverage) {
    $query = \Drupal::entityQuery('taxonomy_term');
    $query->condition('vid', "medical_employer_cost")
      ->accessCheck(TRUE);
    $tids = $query->execute();
    if (!empty($tids)) {
      $terms = Term::loadMultiple($tids);
      foreach ($terms as $term) {
        // Get the value of 'field_employer_coverage'.
        $employer_coverage = $term->get('field_employer_coverage')->target_id;
        // Check if $medicalCoverage matches 'field_employer_coverage'.
        if ($employer_coverage == $medicalCoverage) {
          return $term->get('field_value')->value;
        }
      }
    }
    return NULL;
  }

  /**
   * Employee dental and vison coverage.
   */
  public function getEmployeeCoverage($plan, $coverage) {
    $term = Term::load($plan);
    if ($term) {
      $field_coverage_details = $term->get('field_coverage_details');
      if ($field_coverage_details) {
        foreach ($field_coverage_details as $item) {
          $paragraph = $item->entity;
          if ($paragraph) {
            $coverage_term = $paragraph->get('field_coverage')->entity;
            if ($coverage_term) {
              $coverage_value = $coverage_term->id();
              if ($coverage_value == $coverage) {
                return $paragraph->get('field_value')->value;
              }
            }
          }
        }
      }
    }
    return NULL;
  }

  /**
   * Pay codes.
   */
  public function getPayCode($basePay) {
    $query = \Drupal::entityQuery('taxonomy_term');
    $query->condition('vid', "pay_code")
      ->accessCheck(TRUE);
    $tids = $query->execute();

    if (!empty($tids)) {
      $terms = Term::loadMultiple($tids);
      foreach ($terms as $term) {
        $min = $term->get('field_min')->value;
        $max = $term->get('field_max')->value;
        if ($basePay >= $min && $basePay <= $max) {
          return $term->label();
        }
      }
      $lastTerm = Term::load(end($tids));
      return $lastTerm->label();
    }
  }

  /**
   * Medical Coverage.
   */
  public function getMedicalCoverageValue($medicalPlan, $payCode, $medicalCoverage) {
    $term = Term::load($medicalPlan);
    if ($term) {
      $field_coverage_details = $term->get('field_coverage_details');
      if ($field_coverage_details) {
        foreach ($field_coverage_details as $item) {
          $paragraph = $item->entity;
          if ($paragraph) {
            $field_salary_band = $paragraph->get('field_salary_band')->value;
            $coverage_term = $paragraph->get('field_coverage')->entity;
            if ($coverage_term) {
              $coverage_value = $coverage_term->id();
              if ($field_salary_band == $payCode && $coverage_value == $medicalCoverage) {
                return $paragraph->get('field_value')->value;
              }
            }
          }
        }
      }
    }
    return NULL;
  }

}
