<?php

namespace Drupal\access_unpublished_content\Form;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Alter the entity form to add access unpublished elements.
 */
class AccessUnpublishedContentFormAlter implements ContainerInjectionInterface {

  use StringTranslationTrait;

  /**
   * Entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * AccessUnpublishedForm constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   Entity type manager service.
   */
  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * Alter the entity form to add access unpublished elements.
   */
  public function formAlter(&$form, FormStateInterface $form_state) {
    $form_object = $form_state->getFormObject();
    if (!$form_object instanceof EntityForm) {
      return;
    }

    // Determines if the given form operation is add or edit. Prevents the
    // access unpublished form from being displayed on other random entity
    // forms, for example, the delete form.
    if (!in_array($form_object->getOperation(), ['edit', 'default'], TRUE)) {
      return;
    }

    /** @var \Drupal\Core\Entity\EntityInterface $entity */
    $entity = $form_object->getEntity();

    if (!is_numeric($entity->id())) {
      return;
    }

    $publisheEntity = $this->entityTypeManager->getStorage('node')->load($entity->id());
    if (!empty($publisheEntity) && (!empty($entity) && $entity->getEntityTypeId() == 'node') && $publisheEntity->isPublished()) {
      $form['access_unpublished_settings'] = [
        '#type' => 'details',
        '#title' => $this->t('Unpublished latest revision access'),
        '#weight' => 35,
        '#attributes' => [
          'class' => ['access-unpublished-content-form'],
          'id' => 'edit-access-unpublished-content-settings',
        ],
        '#optional' => FALSE,
        '#group' => 'advanced',
      ];

      $rel = 'canonical';
      $url = $entity->toUrl($rel, [
        'query' => ['workflowstate' => 'true'],
        'absolute' => TRUE,
      ])->toString();

      $form['access_unpublished_settings']['directlink'] = [
        '#type' => 'html_tag',
        '#tag' => 'div',
        '#value' => $url,
        '#attributes' => [
          'class' => ['form-item__label', 'is-disabled'],
        ],
      ];

      $form['access_unpublished_settings']['copytoclipboardlink'] = [
        '#type' => 'html_tag',
        '#tag' => 'a',
        '#attributes' => [
          'href' => 'javascript:void(0)',
          'data-unpublished-content-access-url' => $url,
          'class' => ['copytoclipboard', 'button'],
          'id' => ['copytoclipboard'],
        ],
        '#value' => $this->t('Copy to clipboard'),
      ];

      $form['access_unpublished_settings']['copied'] = [
        '#type' => 'html_tag',
        '#tag' => 'div',
        '#attributes' => [
          'id' => ['copied'],
          'class' => ['form-item__label', 'is-disabled'],
        ],
      ];

      $form['#attached']['library'][] = 'access_unpublished_content/copytoclipboard';
    }
  }

}
