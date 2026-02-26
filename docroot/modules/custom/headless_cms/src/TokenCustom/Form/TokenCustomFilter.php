<?php

namespace Drupal\headless_cms\TokenCustom\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Filter Form for token_custom list builder.
 *
 * @internal
 */
class TokenCustomFilter extends FormBase {

  /**
   * {@inheritdoc}
   */
  protected $entityTypeManager;

  /**
   * Constructs an TokenCustomFilter form object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entityTypeManager.
   */
  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'token_custom_filter';
  }

  /**
   * Build Form.
   *
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   *
   * @return array
   *   The form structure.
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $request = $this->getRequest();
    $token_types = [0 => '-Any-'];
    $token_custom_types = $this->entityTypeManager->getStorage('token_custom_type')->loadMultiple();

    $token_types = array_merge($token_types, array_combine(array_keys($token_custom_types), array_keys($token_custom_types)));

    $form['filter'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['form--inline', 'clearfix'],
      ],
    ];

    $form['filter']['type'] = [
      '#type' => 'select',
      '#title' => 'Token Type',
      '#options' => $token_types,
      '#default_value' => $request->get('type') ?? 0,
    ];

    $form['filter']['actions']['wrapper'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['form-item', 'form--inline', 'filter-actions'],
      ],
    ];

    $form['filter']['actions']['wrapper']['submit'] = [
      '#type' => 'submit',
      '#value' => 'Filter',
    ];

    if ($request->getQueryString()) {
      $form['filter']['actions']['wrapper']['reset'] = [
        '#type' => 'submit',
        '#value' => 'Reset',
        '#submit' => ['::resetForm'],
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $query = [];

    $type = $form_state->getValue('type') ?? 0;
    if ($type) {
      $query['type'] = $type;
    }

    $form_state->setRedirect('entity.token_custom.collection', $query);
  }

  /**
   * {@inheritdoc}
   */
  public function resetForm(array $form, FormStateInterface &$form_state) {
    $form_state->setRedirect('entity.token_custom.collection');
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
          $container->get('entity_type.manager')
      );
  }

}
