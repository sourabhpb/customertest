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
 *   id = "merck_reward_webform_handler",
 *   label = @Translation("Merck Reward Calculation"),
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
final class MerckRewardWebformHandler extends WebformHandlerBase {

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
    $str_search = ["$", ",", "", '%'];
    // Webform Submitted & Hidden Values start.
    $firstName = $values['first_name'];
    $lastName = $values['last_name'];
    $basePayRaw = $values['base_pay'];
    $basePay = str_replace($str_search, "", $basePayRaw);
    $annualtargetbonusaward = empty($values['annual_target_bonus_award']) ? 0 : $values['annual_target_bonus_award'];
    $bonusPercentage = str_replace($str_search, "", $annualtargetbonusaward);
    $bonusPercentageValue = ($bonusPercentage > 0) ? ($bonusPercentage / 100) * $basePay : 0;
    $annualtargetequityaward = empty($values['annual_target_equity_award']) ? 0 : $values['annual_target_equity_award'];
    $annualTargetSalesBonusInput = empty($values['annual_target_sales_bonus']) ? 0 : $values['annual_target_sales_bonus'];
    $equityAwardPercentage = str_replace($str_search, "", $annualtargetequityaward);
    $annualTargetSalesBonus = str_replace($str_search, "", $annualTargetSalesBonusInput);
    $totalAnnualCompensation = $basePay + $bonusPercentageValue + $equityAwardPercentage + $annualTargetSalesBonus;
    $signonbonus = empty($values['sign_on_bonus']) ? 0 : $values['sign_on_bonus'];
    $signonbonusPercentageValue = str_replace($str_search, "", $signonbonus);
    $signonbonusPercentage = ($signonbonusPercentageValue * 100) / $basePay;
    $signonequityaward = empty($values['sign_on_equity_award']) ? 0 : $values['sign_on_equity_award'];
    $signonequityawardValue = str_replace($str_search, "", $signonequityaward);
    $totalsignOn = $signonbonusPercentageValue + $signonequityawardValue;

    // Eligible compensation.
    $eligibleCompensation = $basePay * (1 + (($bonusPercentage > 0) ? $bonusPercentage / 100 : 0)) + $annualTargetSalesBonus;

    // Retirement Benefit Employee Contribution.
    $emp401k = 0.06 * $eligibleCompensation;
    $emp401kValue = str_replace($str_search, "", $emp401k);

    // Merks Contribution.
    $merck401k = 0.045 * $eligibleCompensation;
    $merck401kValue = str_replace($str_search, "", $merck401k);
    $merckpension401k = 0.045 * $eligibleCompensation;
    $merckpension401kValue = str_replace($str_search, "", $merckpension401k);
    $merckpension401k_2 = 0.1 * $eligibleCompensation;
    $merckpension401kValue_2 = str_replace($str_search, "", $merckpension401k_2);
    $totalmerck = $merck401kValue + $merckpension401kValue;
    $totalmerck_2 = $merck401kValue + $merckpension401kValue_2;

    $medical_plan_tid = $values['medical_plan_tid'] ?? "106";
    $vision_plan_tid = $values['vision_plan_tid'] ?? "121";
    $dental_plan_tid = $values['dental_plan_tid'] ?? "91";

    $medicalCoverages = $this->getHealthAndInsuranceContributions($medical_plan_tid);
    $dentalCoverages = $this->getHealthAndInsuranceContributions($dental_plan_tid);
    $visionCoverages = $this->getHealthAndInsuranceContributions($vision_plan_tid);

    $totalEmployeeMonthlyMinCost = $this->calculateTotalCoverage($medicalCoverages['ee_monthly_min'], $dentalCoverages['ee_monthly_min'], $visionCoverages['ee_monthly_min']);
    $totalMerckMonthlyMinCost = $this->calculateTotalCoverage($medicalCoverages['er_monthly_min'], $dentalCoverages['er_monthly_min'], $visionCoverages['er_monthly_min']);
    $totalMerckAnnualMinCost = $this->calculateTotalCoverage($medicalCoverages['er_annual_min'], $dentalCoverages['er_annual_min'], $visionCoverages['er_annual_min']);

    $totalEmployeeMonthlyMaxCost = $this->calculateTotalCoverage($medicalCoverages['ee_monthly_max'], $dentalCoverages['ee_monthly_max'], $visionCoverages['ee_monthly_max']);
    $totalMerckMonthlyMaxCost = $this->calculateTotalCoverage($medicalCoverages['er_monthly_max'], $dentalCoverages['er_monthly_max'], $visionCoverages['er_monthly_max']);
    $totalMerckAnnualMaxCost = $this->calculateTotalCoverage($medicalCoverages['er_annual_max'], $dentalCoverages['er_annual_max'], $visionCoverages['er_annual_max']);

    $hideAnnualtargetbonusaward = $bonusPercentage > 0 ? "" : $this->hideData();
    $hideAnnualTargetSalesBonusHeader = $annualTargetSalesBonus > 0 ? "" : $this->hideData();

    try {
      // Set new data.
      $this->tempStoreFactory->get('reward_calculation_results')?->set('resultSet-' . $webform_submission->uuid(), [
        "firstName" => $firstName,
        "lastName" => $lastName,
        "basePay" => "$" . number_format($basePay, 0, '.', ','),
        "bonusPercentage" => trim($bonusPercentage) . "%",
        "bonusPercentageValue" => "$" . number_format($bonusPercentageValue, 0, '.', ','),
        "hideBonusPercentageValue" => $bonusPercentageValue > 0 ? '' : $this->hideData(),
        "equityAwardPercentage" => "$" . number_format($equityAwardPercentage, 0, '.', ','),
        "annualTargetSalesBonus" => "$" . number_format($annualTargetSalesBonus, 0, '.', ','),
        "hideTargetSalesBonus" => $annualTargetSalesBonus > 0 ? '' : $this->hideData(),
        "hideAnnualEquityAward" => $equityAwardPercentage > 0 ? '' : $this->hideData(),
        "signonbonusPercentage" => number_format($signonbonusPercentage, 0, ".", ",") . "%",
        "signonbonusPercentageValue" => "$" . number_format($signonbonusPercentageValue, 0, '.', ','),
        "hideSignonBonusPercentage" => $signonbonusPercentageValue > 0 ? '' : $this->hideData(),
        "totalAnnualCompensation" => "$" . number_format($totalAnnualCompensation, 0, '.', ','),
        "signonequityawardValue" => "$" . number_format($signonequityawardValue, 0, '.', ','),
        "hideSignonEquityAward" => $signonequityawardValue > 0 ? '' : $this->hideData(),
        "totalsignOn" => "$" . number_format($totalsignOn, 0, '.', ','),
        "hideSignonPayments" => $signonbonusPercentageValue > 0 || $signonequityawardValue > 0 ? '' : $this->hideData(),
        "merck401kValue" => "$" . number_format($merck401kValue, 0, '.', ','),
        "emp401kValue" => "$" . number_format($emp401kValue, 0, '.', ','),
        "merckpensionValue" => "$" . number_format($merckpension401kValue, 0, '.', ','),
        "merckpensionValue_2" => "$" . number_format($merckpension401kValue_2, 0, '.', ','),
        "totalmerck" => "$" . number_format($totalmerck, 0, '.', ','),
        "totalmerck_2" => "$" . number_format($totalmerck_2, 0, '.', ','),
        "medicalEmployeeMonthlyCost" => $this->getCoverageValue($medicalCoverages['ee_monthly_min'], $medicalCoverages['ee_monthly_max']),
        "medicalMerckMonthlyCost" => $this->getCoverageValue($medicalCoverages['er_monthly_min'], $medicalCoverages['er_monthly_max']),
        "medicalMerckAnnualCost" => $this->getCoverageValue($medicalCoverages['er_annual_min'], $medicalCoverages['er_annual_max']),
        "dentalEmployeeMonthlyCost" => $this->getCoverageValue($dentalCoverages['ee_monthly_min'], $dentalCoverages['ee_monthly_max']),
        "dentalMerckMonthlyCost" => $this->getCoverageValue($dentalCoverages['er_monthly_min'], $dentalCoverages['er_monthly_max']),
        "dentalMerckAnnualCost" => $this->getCoverageValue($dentalCoverages['er_annual_min'], $dentalCoverages['er_annual_max']),
        "visionEmployeeMonthlyCost" => $this->getCoverageValue($visionCoverages['ee_monthly_min'], $visionCoverages['ee_monthly_max']),
        "visionMerckMonthlyCost" => $this->getCoverageValue($visionCoverages['er_monthly_min'], $visionCoverages['er_monthly_max']),
        "visionMerckAnnualCost" => $this->getCoverageValue($visionCoverages['er_annual_min'], $visionCoverages['er_annual_max']),
        "totalEmployeeMonthlyCost" => $this->getCoverageValue($totalEmployeeMonthlyMinCost, $totalEmployeeMonthlyMaxCost),
        "totalMerckMonthlyCost" => $this->getCoverageValue($totalMerckMonthlyMinCost, $totalMerckMonthlyMaxCost),
        "totalMerckAnnualCost" => $this->getCoverageValue($totalMerckAnnualMinCost, $totalMerckAnnualMaxCost),
        "totalMerckAnnualCostNoDecimals" => $this->getCoverageValue($totalMerckAnnualMinCost, $totalMerckAnnualMaxCost, 0),
        "eligibleCompensation" => "$" . number_format($eligibleCompensation, 0, '.', ','),
        "annualPay39orLess" => "$" . number_format(round(0.045 * $eligibleCompensation)),
        "annualPay40To49" => "$" . number_format(round(0.055 * $eligibleCompensation)),
        "annualPay50To59" => "$" . number_format(round(0.065 * $eligibleCompensation)),
        "annualPay60To69" => "$" . number_format(round(0.08 * $eligibleCompensation)),
        "annualPay70Plus" => "$" . number_format(round(0.1 * $eligibleCompensation)),
        "hideAnnualtargetbonusaward" => $hideAnnualtargetbonusaward,
        "hideAnnualTargetSalesBonusHeader" => $hideAnnualTargetSalesBonusHeader,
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
   * Medical Coverage.
   */
  public function getHealthAndInsuranceContributions($tid) {
    $ee_monthly_min = $ee_monthly_max = $er_monthly_min = $er_monthly_max = $er_annual_min = $er_annual_max = NULL;

    $term = Term::load($tid);
    if ($term) {
      $field_coverage_details = $term->get('field_coverage_details');
      if ($field_coverage_details) {
        foreach ($field_coverage_details as $item) {
          $paragraph = $item->entity;
          if ($paragraph) {
            $field_ee_value = $paragraph->get('field_ee_value')->value;
            $field_er_value = $paragraph->get('field_er_value')?->value;
            $coverage_term = $paragraph->get('field_coverage')->entity;
            if ($coverage_term) {
              $ee_monthly_min = isset($ee_monthly_min) ? min($field_ee_value, $ee_monthly_min) : $field_ee_value;
              $ee_monthly_max = isset($ee_monthly_max) ? max($field_ee_value, $ee_monthly_max) : $field_ee_value;

              $er_monthly_min = isset($field_er_value) ? isset($er_monthly_min) ? round(min($field_er_value / 12, $er_monthly_min), 0) : round($field_er_value / 12, 0) : NULL;
              $er_monthly_max = isset($field_er_value) ? isset($er_monthly_max) ? round(max($field_er_value / 12, $er_monthly_max), 0) : round($field_er_value / 12, 0) : NULL;

              $er_annual_min = isset($field_er_value) ? isset($er_annual_min) ? round(min($field_er_value, $er_annual_min), 0) : round($field_er_value, 0) : NULL;
              $er_annual_max = isset($field_er_value) ? isset($er_annual_max) ? round(max($field_er_value, $er_annual_max), 0) : round($field_er_value, 0) : NULL;
            }
          }
        }
        return [
          'ee_monthly_min' => (float) $ee_monthly_min,
          'ee_monthly_max' => (float) $ee_monthly_max,
          'er_monthly_min' => $er_monthly_min ?? 'N/A',
          'er_monthly_max' => $er_monthly_max ?? 'N/A',
          'er_annual_min' => $er_annual_min ?? 'N/A',
          'er_annual_max' => $er_annual_max ?? 'N/A',
        ];
      }
    }
    return NULL;
  }

  /**
   * Formatting coverage value for output tokens.
   */
  public function getCoverageValue($min, $max) {

    if ($min == "N/A" && $max == "N/A") {
      return "N/A";
    }
    if ($min != "N/A") {
      $min = $min != "N/A" ? "$" . number_format(round($min)) : "N/A";
    }
    if ($max != "N/A") {
      $max = $max != "N/A" ? "$" . number_format(round($max)) : "N/A";
    }
    return $min . " - " . $max;
  }

  /**
   * Total coverage - medical + dental + vision.
   */
  public function calculateTotalCoverage($medical, $dental, $vision) {
    return (is_float($medical) ? $medical : 0) + (is_float($dental) ? $dental : 0) + (is_float($vision) ? $vision : 0);
  }

}
