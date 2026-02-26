<?php

/**
 * @file
 * Factory hook implementation for secrets.
 *
 * @see https://docs.acquia.com/resources/storing-sensitive-information-outside-your-codebase#section-secretssettingsphp-file
 *
 * phpcs:disable DrupalPractice.CodeAnalysis.VariableAnalysis
 */

 $secrets_file = $_ENV['HOME'] . '/secrets.settings.php';

 if (file_exists($secrets_file)) {
    require $secrets_file;
 }
