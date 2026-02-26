<?php

namespace Drupal\content_sanitize\Commands;

use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drupal\content_sanitize\Service\ContentSanitizeService;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Drush\Drupal\Commands\sql\SanitizeCommands;
use Drush\Drupal\Commands\sql\SanitizePluginInterface;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Drush commands for content sanitization.
 */
final class ContentSanitizeDrushCommands extends DrushCommands implements SanitizePluginInterface {

  /**
   * The content sanitization service.
   *
   * @var \Drupal\content_sanitize\Service\ContentSanitizeService
   */
  protected ContentSanitizeService $contentSanitizeService;

  /**
   * Constructs the ContentSanitizeDrushCommands object.
   *
   * @param \Drupal\content_sanitize\Service\ContentSanitizeService $contentSanitizeService
   *   The content sanitization service.
   */
  public function __construct(ContentSanitizeService $contentSanitizeService) {
    parent::__construct();
    $this->contentSanitizeService = $contentSanitizeService;
  }

  /**
   * Returns the plugin definition.
   *
   * {@inheritdoc}
   */
  public static function getPluginDefinition(): array {
    return [
      'id' => 'content_sanitize',
      'label' => 'Custom Content Sanitizer',
      'description' => 'Sanitizes content entities as configured in the content_sanitize module.',
    ];
  }

  /**
   * Executes the custom sanitization after SQL sanitization.
   */
  #[CLI\Hook(type: HookManager::POST_COMMAND_HOOK, target: SanitizeCommands::SANITIZE)]
  public function sanitize($result, CommandData $commandData): void {
    try {
      // Call the custom sanitization logic.
      $this->contentSanitizeService->sanitize();
      $this->logger()->success('Content sanitization completed successfully.');
    }
    catch (\Exception $e) {
      $this->logger()->error('Content sanitization failed: ' . $e->getMessage());
    }
  }

  /**
   * Provides a confirmation message for the sanitize operation.
   *
   * This method is required by the SanitizePluginInterface.
   * If no confirmation message is needed, simply return an empty message.
   */
  #[CLI\Hook(type: HookManager::ON_EVENT, target: SanitizeCommands::CONFIRMS)]
  public function messages(array &$messages, InputInterface $input): void {
    // No confirmation message is needed.
    // This method is implemented to satisfy the interface.
  }

}
