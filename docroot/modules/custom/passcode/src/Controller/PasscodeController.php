<?php

namespace Drupal\passcode\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Returns responses for passcodes routes.
 */
class PasscodeController extends ControllerBase {

  /**
   * Builds the response.
   */
  public function build() {

    $build['content'] = [
      '#type' => 'item',
      '#markup' => $this->t('It Works!'),
    ];

    return $build;
  }

}
