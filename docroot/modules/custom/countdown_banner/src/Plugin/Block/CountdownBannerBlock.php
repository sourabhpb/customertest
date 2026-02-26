<?php

namespace Drupal\countdown_banner\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides a 'CountdownBannerBlock' block.
 *
 * @Block(
 *   id = "countdown_banner_block",
 *   admin_label = @Translation("Countdown Banner"),
 * )
 */
class CountdownBannerBlock extends BlockBase {

  /**
   * Returns the default configuration for this block.
   */
  public function defaultConfiguration() {
    return [
      'countdown_message_prefix' => ['value' => 'Event start: ', 'format' => 'cohesion'],
      'countdown_message_suffix' => ['value' => '', 'format' => 'cohesion'],
      'countdown_message_post_event' => ['value' => '', 'format' => 'cohesion'],
      'countdown_date' => '',
      'countdown_end_date' => '',
      'countdown_punctuation' => '',
      'countdown_compute_mode' => 'client',
      'countdown_timezone' => 'America/New_York',
    ] + parent::defaultConfiguration();
  }

  /**
   * Sets cache max-age based on compute mode and time remaining.
   */
  public function getCacheMaxAge() {
    $config = $this->getConfiguration();
    $mode = $config['countdown_compute_mode'] ?? 'client';
    /* If mode is client, JS will drive updates — safe to cache permanently. */
    if ($mode === 'client') {
      return Cache::PERMANENT;
    }
    else {
      /* Server-side rendering: set cache max-age based on time remaining. */
      $target = (int) ($config['countdown_date'] ?? 0);
      $now = time();
      $diff = max(0, $target - $now);
      if ($diff === 0) {
        return 60;
      }
      /* > 1 day -> update hourly */
      if ($diff > 86400) {
        return 3600;
      }
      // > 1 hour -> update every 5 minutes
      if ($diff > 3600) {
        return 300;
      }
      /* > 1 minute -> update every minute */
      if ($diff > 60) {
        return 60;
      }
      /* last minute -> more frequent */
      return 10;
    }
  }

  /**
   * Build the configuration form for this block.
   */
  public function blockForm($form, FormStateInterface $form_state) {
    $form = parent::blockForm($form, $form_state);
    $config = $this->getConfiguration();
    /* Field displayed before the countdown timer. */
    $form['countdown_message_prefix'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Countdown message prefix'),
      '#default_value' => $config['countdown_message_prefix']['value'] ?? 'Event starts in: ',
      '#format' => $config['countdown_message_prefix']['format'] ?? 'rich_text',
    ];
    /* Field displayed after the countdown timer.*/
    $form['countdown_message_suffix'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Countdown message suffix'),
      '#default_value' => $config['countdown_message_suffix']['value'] ?? '',
      '#format' => $config['countdown_message_suffix']['format'] ?? 'rich_text',
    ];
    /* Field displayed after the event has passed. */
    $form['countdown_message_post_event'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Post event message'),
      '#default_value' => $config['countdown_message_post_event']['value'] ?? '',
      '#format' => $config['countdown_message_post_event']['format'] ?? 'rich_text',
    ];
    /* Timezone of the event */
    $form['countdown_timezone'] = [
      '#type' => 'select',
      '#title' => $this->t('Event timezone'),
      '#default_value' => $config['countdown_timezone'] ?? 'America/New_York',
      '#options' => [
        'America/New_York' => $this->t('America/New_York (Eastern)'),
        'America/Chicago' => $this->t('America/Chicago (Central)'),
        'America/Denver' => $this->t('America/Denver (Mountain)'),
        'America/Los_Angeles' => $this->t('America/Los_Angeles (Pacific)'),
        'UTC' => $this->t('UTC'),
      ],
      '#required' => TRUE,
    ];
    /* Date the event starts */
    $form['countdown_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Event date and time'),
      '#default_value' => !empty($config['countdown_date']) ? DrupalDateTime::createFromTimestamp($config['countdown_date']) : NULL,
      '#required' => TRUE,
    ];
    /* Date and time to end displaying countdown date, time, and messages */
    $form['countdown_end_date'] = [
      '#type' => 'datetime',
      '#title' => $this->t('End date and time'),
      '#default_value' => !empty($config['countdown_end_date']) ? DrupalDateTime::createFromTimestamp($config['countdown_end_date']) : NULL,
      '#required' => TRUE,
    ];
    /* Punctuation after the countdown */
    $form['countdown_punctuation'] = [
      '#type' => 'select',
      '#title' => $this->t('Countdown punctuation mark'),
      '#default_value' => $config['countdown_punctuation'] ?? 'none',
      '#options' => [
        'none' => $this->t('None'),
        'period' => $this->t('Period (.)'),
        'comma' => $this->t('Comma (,)'),
      ],
    ];
    /* Compute mode: server or client */
    $form['countdown_compute_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('Compute mode'),
      '#default_value' => $config['countdown_compute_mode'] ?? 'client',
      '#options' => [
        'server' => $this->t('Server side (PHP)'),
        'client' => $this->t('Client side (JavaScript live update - Preferred)'),
      ],
    ];

    return $form;
  }

  /**
   * Submit handler for the block configuration form.
   */
  public function blockSubmit($form, FormStateInterface $form_state) {
    $tz_id = $form_state->getValue('countdown_timezone') ?: 'America/New_York';
    $tz = new \DateTimeZone($tz_id);
    $date_value = $form_state->getValue('countdown_date');
    $end_date_value = $form_state->getValue('countdown_end_date');

    if ($date_value instanceof DrupalDateTime) {
      $date_value->setTimezone($tz);
      $timestamp = $date_value->getTimestamp();
    }
    else {
      $dt = new DrupalDateTime($date_value, $tz);
      $timestamp = $dt->getTimestamp();
    }

    if ($end_date_value instanceof DrupalDateTime) {
      $end_date_value->setTimezone($tz);
      $end_timestamp = $end_date_value->getTimestamp();
    }
    else {
      $edt = new DrupalDateTime($end_date_value, $tz);
      $end_timestamp = $edt->getTimestamp();
    }

    $this->setConfigurationValue('countdown_message_prefix', $form_state->getValue('countdown_message_prefix'));
    $this->setConfigurationValue('countdown_message_suffix', $form_state->getValue('countdown_message_suffix'));
    $this->setConfigurationValue('countdown_message_post_event', $form_state->getValue('countdown_message_post_event'));
    $this->setConfigurationValue('countdown_date', $timestamp);
    $this->setConfigurationValue('countdown_end_date', $end_timestamp);
    $this->setConfigurationValue('countdown_punctuation', $form_state->getValue('countdown_punctuation'));
    $this->setConfigurationValue('countdown_compute_mode', $form_state->getValue('countdown_compute_mode'));
    $this->setConfigurationValue('countdown_timezone', $tz_id);
  }

  /**
   * Build the block content.
   */
  public function build() {
    $config = $this->getConfiguration();
    $prefix = $config['countdown_message_prefix'] ?? ['value' => 'Event starts in: ', 'format' => 'cohesion'];
    $suffix = $config['countdown_message_suffix'] ?? ['value' => '', 'format' => 'cohesion'];
    $post = $config['countdown_message_post_event'] ?? ['value' => '', 'format' => 'cohesion'];
    $target = (int) $config['countdown_date'];
    $end = (int) $config['countdown_end_date'];
    $punctuationType = $config['countdown_punctuation'] ?? 'none';
    $mode = $config['countdown_compute_mode'] ?? 'client';
    $tz_id = $config['countdown_timezone'] ?? 'America/New_York';

    if ($mode === 'client') {
      return [
        '#type' => 'container',
        '#attributes' => [
          'class' => ['event-countdown-container', 'client-mode'],
          'data-countdown-target' => $target,
          'data-countdown-end' => $end,
          'data-countdown-punctuation' => $punctuationType,
          'data-countdown-timezone' => $tz_id,
          'role' => 'region',
          'aria-label' => 'Event countdown timer',
        ],
        'message_prefix' => [
          '#type' => 'processed_text',
          '#text' => $prefix['value'],
          '#format' => $prefix['format'],
          '#prefix' => '<div class="countdown-message-prefix" style="display:none;">',
          '#suffix' => '</div>',
        ],
        'countdown' => [
          '#markup' => '<div class="countdown-time" role="timer" aria-live="polite"></div>',
        ],
        'message_suffix' => [
          '#type' => 'processed_text',
          '#text' => $suffix['value'],
          '#format' => $suffix['format'],
          '#prefix' => '<div class="countdown-message-suffix" style="display:none;">',
          '#suffix' => '</div>',
        ],
        'post_message' => [
          '#type' => 'processed_text',
          '#text' => $post['value'],
          '#format' => $post['format'],
          '#prefix' => '<div class="countdown-post-message" style="display:none;">',
          '#suffix' => '</div>',
        ],
        '#attached' => [
          'library' => ['countdown_banner/countdown_banner'],
        ],
      ];
    }

    if ($target > time()) {
      $diff = $target - time();
      $days = floor($diff / 86400);
      $hours = floor(($diff % 86400) / 3600);
      $minutes = floor(($diff % 3600) / 60);
      $display_date = $this->formatCountdown($days, $hours, $minutes);
      $punctuation = $this->getPunctuation($punctuationType);

      return [
        '#type' => 'container',
        '#attributes' => [
          'class' => ['event-countdown-container'],
          'role' => 'region',
          'aria-label' => 'Enrollment countdown timer',
        ],
        'message_prefix' => [
          '#type' => 'processed_text',
          '#attributes' => ['class' => ['countdown-message-prefix']],
          '#text' => $prefix['value'],
          '#format' => $prefix['format'],
        ],
        'countdown' => [
          '#markup' => '<div class="countdown-time" role="timer" aria-live="polite">' . trim($display_date) . $punctuation . '</div>',
        ],
        'message_suffix' => [
          '#type' => 'processed_text',
          '#attributes' => ['class' => ['countdown-message-suffix']],
          '#text' => $suffix['value'],
          '#format' => $suffix['format'],
        ],
      ];
    }
    elseif ($target < time() && $end > time()) {
      return [
        '#markup' => '<div class="countdown-post-message">' . $post['value'] . '</div>',
      ];
    }
    else {
      return [
        '#markup' => '<div class="countdown-post-message"></div>',
      ];
    }
  }

  /**
   * Formats the countdown string.
   */
  private function formatCountdown($days, $hours, $minutes) {
    if ($days > 1 && $hours > 1) {
      $format_days = $days . ' days,';
    }
    elseif ($days > 1 && $hours == 0) {
      $format_days = $days . ' days';
    }
    elseif ($days == 1 && $hours > 1) {
      $format_days = $days . ' day,';
    }
    elseif ($days == 1 && $hours == 0) {
      $format_days = $days . ' day';
    }
    else {
      $format_days = '';
    }

    if ($hours > 1) {
      $format_hours = $hours . ' hours';
    }
    elseif ($hours == 1) {
      $format_hours = $hours . ' hour';
    }
    else {
      $format_hours = '';
    }

    if ($days == 0 && $hours < 8) {
      $format_minutes = $minutes . ' minutes';
    }
    else {
      $format_minutes = '';
    }

    return trim($format_days) . ' ' . trim($format_hours) . ' ' . trim($format_minutes) . ' ';
  }

  /**
   * Returns the punctuation string based on type.
   */
  private function getPunctuation($type) {
    switch ($type) {
      case 'none':
        return '';

      case 'comma':
        return ', ';

      case 'period':
        return '. ';

      default:
        return '';
    }
  }

}
