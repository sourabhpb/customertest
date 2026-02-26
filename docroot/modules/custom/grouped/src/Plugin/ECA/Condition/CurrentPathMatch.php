<?php

namespace Drupal\grouped\Plugin\ECA\Condition;

use Drupal\Core\Form\FormStateInterface;
use Drupal\eca\Plugin\ECA\Condition\ConditionBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Plugin of the ECA condition if the current path matches with given alias.
 *
 * @EcaCondition(
 *   id = "eca_pathalias_match",
 *   label = @Translation("Path match"),
 *   description = @Translation("Verifies if the current path matches with given alias."),
 *   eca_version_introduced = "1.0.0"
 * )
 */
class CurrentPathMatch extends ConditionBase {

  /**
   * The alias manager.
   *
   * @var \Drupal\path_alias\AliasManagerInterface
   */
  protected $aliasManager;

  /**
   * The path stack.
   *
   * @var \Drupal\Core\Path\CurrentPathStack
   */
  protected $currentPathStack;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->aliasManager = $container->get('path_alias.manager');
    $instance->currentPathStack = $container->get('path.current');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function evaluate(): bool {
    $result = FALSE;
    if (!empty($this->configuration['path_alias'])) {
      $currentPath = $this->currentPathStack->getPath();
      $currentAlias = $this->aliasManager->getAliasByPath($currentPath);

      $pathMatch = $this->configuration['path_alias'];
      $pathMatchAlias = $this->aliasManager->getAliasByPath($pathMatch);

      if ($currentAlias == $pathMatchAlias) {
        $result = TRUE;
      }
    }
    return $this->negationCheck($result);
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return ['path_alias' => ''] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    // Path alias text field.
    $form['path_alias'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Path alias'),
      '#description' => $this->t('The path alias matches with current page alias, e.g. the path of front page <em>/node/1</em> or path alias of front page <em>/home</em>.'),
      '#default_value' => $this->configuration['path_alias'],
      '#required' => TRUE,
      '#weight' => -70,
    ];

    return parent::buildConfigurationForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    $this->configuration['path_alias'] = $form_state->getValue('path_alias');
    parent::submitConfigurationForm($form, $form_state);
  }

}
