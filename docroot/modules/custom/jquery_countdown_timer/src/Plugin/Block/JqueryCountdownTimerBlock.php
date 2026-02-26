<?php

namespace Drupal\jquery_countdown_timer\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides a "Jquery Countdown Timer" block.
 *
 * @Block(
 *   id = "jquery_countdown_timer",
 *   admin_label = @Translation("Countdown Timer")
 * )
 */
class JqueryCountdownTimerBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    $font_size = 28;
    // $countdown_datetime = $dt->format('Y-m-d H:i:s');
    return [
      'countdown_datetime' => $this->configuration['countdown_datetime'],
      'font_size' => $font_size ,
      'countdown_start_datetime' => $this->configuration['countdown_start_datetime'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form['jquery_countdown_timer_start_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Countdown Timer Start Date (UTC Timezone)'),
      '#required' => 1,
      '#default_value' => new DrupalDateTime($this->configuration['countdown_start_datetime']),
      '#date_date_element' => 'date',
      '#date_time_element' => 'time',
      '#date_year_range' => '2021:+50',
    ];
    $form['jquery_countdown_timer_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Countdown Timer End Date (UTC Timezone)'),
      '#required' => 1,
      '#default_value' => new DrupalDateTime($this->configuration['countdown_datetime']),
      '#date_date_element' => 'date',
      '#date_time_element' => 'time',
      '#date_year_range' => '2021:+50',
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $dt = $form_state->getValue('jquery_countdown_timer_date');
    $sdt = $form_state->getValue('jquery_countdown_timer_start_date');
    $this->configuration['countdown_start_datetime'] = $sdt->format('Y-m-d H:i:s');
    $this->configuration['countdown_datetime'] = $dt->format('Y-m-d H:i:s');
  }

  /**
   * {@inheritdoc}
   */
  public function build() {

    $settings = [
      'unixtimestamp' => strtotime($this->configuration['countdown_datetime']),
      'start_unixtimestamp' => strtotime($this->configuration['countdown_start_datetime']),
      'fontsize' => $this->configuration['font_size'],
    ];

    $build = [];
    $build['content'] = [
      '#markup' => '<div id="jquery-countdown-timer"></div><div id="jquery-countdown-timer-note"></div>',
    ];

    // Attach library containing css and js files.
    $build['#attached']['library'][] = 'jquery_countdown_timer/countdown.timer';
    $build['#attached']['drupalSettings']['countdown'] = $settings;

    return $build;
  }

}
