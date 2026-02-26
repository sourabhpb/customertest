<?php

namespace Drupal\access_unpublished_content\Form;

use Drupal\access_unpublished_content\AccessUnpublishedContentService;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Confirmation form.
 */
class AccessUnpublishedContentWorkflowRevokeForm extends FormBase {

  /**
   * The AccessUnpublishedContentService as a service.
   *
   * @var \Drupal\access_unpublished_content\AccessUnpublishedContentService
   */
  protected $accessUnpublishedContentService;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected $time;

  /**
   * The time service.
   *
   * @var \Drupal\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * AccessUnpublishedContentService constructor.
   *
   * @param \Drupal\access_unpublished_content\AccessUnpublishedContentService $access_unpublishe_content_service
   *   AccessUnpublishedContentService service.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   * @param \Symfony\Component\HttpFoundation\TimeInterface $time
   *   The request time.
   */
  public function __construct(AccessUnpublishedContentService $access_unpublishe_content_service, RequestStack $request_stack, TimeInterface $time) {
    $this->accessUnpublishedContentService = $access_unpublishe_content_service;
    $this->requestStack = $request_stack;
    $this->time = $time;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('access_unpublished_content.sync'),
      $container->get('request_stack'),
      $container->get('datetime.time')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'access_unpublished_content_workflowrevoke_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $aucService = $this->accessUnpublishedContentService;
    $configValues = $aucService->getSettings();
    $returnUrl = $configValues['returnUrl'];
    $frontUrl = $configValues['frontUrl'];

    $form['#tree'] = TRUE;

    $form['title'] = [
      '#markup' => $this->t('Workflow state revoke'),
    ];

    $form['message'] = [
      '#markup' => "",
    ];

    $form['return_url'] = [
      '#type' => 'hidden',
      '#value' => $returnUrl,
    ];

    $form['front_url'] = [
      '#type' => 'hidden',
      '#value' => $frontUrl,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Revoke'),
    ];

    $form['actions']['cancel'] = [
      '#type' => 'submit',
      '#value' => $this->t('Cancel'),
      '#submit' => ['::submitCancel'],
    ];

    $form['#theme'] = 'workflow_confirm_form';
    $form['#attached']['library'][] = 'access_unpublished_content/confirmform';

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitCancel(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();

    $response = new TrustedRedirectResponse($values['front_url']);
    $form_state->setResponse($response);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $form_state->setRebuild();
    $values = $form_state->getValues();

    $aucService = $this->accessUnpublishedContentService;
    $configValues = $aucService->getSettings();
    $cookieName = $configValues['cookieName'];
    $cookieVal = $configValues['cookieValue'];

    $redirectUrl = $values['front_url'] . $values['return_url'];

    $response_headers = [
      'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ];

    $response = new TrustedRedirectResponse($redirectUrl, '302', $response_headers);
    $cookies = $this->requestStack->getCurrentRequest()->cookies->get($cookieName);
    if (!empty($cookies)) {
      $cookielifetime = $this->time->getRequestTime() - 3600;
      $cookiepath = "/";
      $cookie = new Cookie($cookieName, $cookieVal, $cookielifetime, $cookiepath, NULL, FALSE);
      $response->headers->setCookie($cookie);
    }

    $build = [
      '#cache' => [
        'max-age' => 0,
      ],
    ];

    $cache_metadata = CacheableMetadata::createFromRenderArray($build);
    $response->addCacheableDependency($cache_metadata);
    $form_state->setResponse($response);
  }

}
