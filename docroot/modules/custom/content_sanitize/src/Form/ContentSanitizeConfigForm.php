<?php

namespace Drupal\content_sanitize\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\RoleInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a configuration form for content sanitization.
 */
class ContentSanitizeConfigForm extends ConfigFormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Constructs the configuration form object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['content_sanitize.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'content_sanitize_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {

    $config = $this->config('content_sanitize.settings');
    // Retrieve the full configuration array.
    $sanitize_entities = $config->get('sanitize_entities') ?? [];
    $default_nodes = $sanitize_entities['node'] ?? [];
    $default_taxonomy = $sanitize_entities['taxonomy_term'] ?? [];
    $default_user = $sanitize_entities['user'] ?? [];

    $form['description'] = [
      '#type' => 'markup',
      '#markup' => $this->t('<p><strong>Note:</strong> The selected content types, taxonomy vocabularies, and user roles will be automatically deleted when the Drush <code>sql-sanitize</code> command is executed. This command is automatically executed when staging down from production.</p>'),
    ];

    // Define vertical tabs container.
    $form['sanitize_entities'] = [
      '#type' => 'vertical_tabs',
      '#title' => $this->t('Sanitization Settings'),
    ];

    // Content Types details.
    $form['content_types'] = [
      '#type' => 'details',
      '#title' => $this->t('Content Types'),
      '#group' => 'sanitize_entities',
    ];
    $content_types = $this->entityTypeManager->getStorage('node_type')->loadMultiple();
    $content_type_options = [];
    foreach ($content_types as $type) {
      $content_type_options[$type->id()] = $type->label();
    }
    // Filter out any default values that are not allowed.
    $default_nodes = array_intersect($default_nodes, array_keys($content_type_options));
    $form['content_types']['node'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select content types to delete'),
      '#options' => $content_type_options,
      '#default_value' => $default_nodes,
    ];

    // Taxonomy Vocabularies details.
    $form['taxonomy_vocabularies'] = [
      '#type' => 'details',
      '#title' => $this->t('Taxonomy Vocabularies'),
      '#group' => 'sanitize_entities',
    ];
    $vocabularies = $this->entityTypeManager->getStorage('taxonomy_vocabulary')->loadMultiple();
    $taxonomy_options = [];
    foreach ($vocabularies as $vocabulary) {
      $taxonomy_options[$vocabulary->id()] = $vocabulary->label();
    }
    $default_taxonomy = array_intersect($default_taxonomy, array_keys($taxonomy_options));
    $form['taxonomy_vocabularies']['taxonomy_term'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select taxonomy vocabularies to delete terms from'),
      '#options' => $taxonomy_options,
      '#default_value' => $default_taxonomy,
    ];

    // User Roles details.
    $form['user_roles'] = [
      '#type' => 'details',
      '#title' => $this->t('User Roles'),
      '#group' => 'sanitize_entities',
    ];
    $roles = $this->entityTypeManager->getStorage('user_role')->loadMultiple();
    $role_options = [];
    foreach ($roles as $role) {
      if ($role->id() !== RoleInterface::ANONYMOUS_ID) {
        $role_options[$role->id()] = $role->label();
      }
    }
    $default_user = array_intersect($default_user, array_keys($role_options));
    $form['user_roles']['user'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Select user roles to delete users'),
      '#options' => $role_options,
      '#default_value' => $default_user,
      '#description' => $this->t('Delete all user accounts having the selected roles during sanitization.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Prepare arrays of selected values (filter out unchecked = 0).
    $selected_content_types = array_keys(array_filter($form_state->getValue('node') ?? []));
    $selected_vocabs = array_keys(array_filter($form_state->getValue('taxonomy_term') ?? []));
    $selected_roles = array_keys(array_filter($form_state->getValue('user') ?? []));

    // Save the filtered selections to the corresponding config keys.
    $this->configFactory()->getEditable('content_sanitize.settings')
      ->set('sanitize_entities.node', $selected_content_types)
      ->set('sanitize_entities.taxonomy_term', $selected_vocabs)
      ->set('sanitize_entities.user', $selected_roles)
      ->save();

    // Optionally call parent for the standard saved message.
    parent::submitForm($form, $form_state);
  }

}
