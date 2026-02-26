<?php

namespace Drupal\netbenefits_sso_data_integration\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber to handle Terms and Conditions checks.
 */
class TncCheckSubscriber implements EventSubscriberInterface {

  /**
   * The current user account.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The request stack service.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * The form builder service.
   *
   * @var \Drupal\Core\Form\FormBuilderInterface
   */
  protected $formBuilder;

  /**
   * The renderer service.
   *
   * @var \Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * The current route match service.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  protected $routeMatch;

  /**
   * Drupal\Core\Config\ConfigFactoryInterface definition.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a TncCheckSubscriber object.
   *
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user account.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack service.
   * @param \Drupal\Core\Form\FormBuilderInterface $formBuilder
   *   The form builder service.
   * @param \Drupal\Core\Render\RendererInterface $renderer
   *   The renderer service.
   * @param \Drupal\Core\Routing\RouteMatchInterface $routeMatch
   *   The route match service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   */
  public function __construct(
    AccountProxyInterface $currentUser,
    RequestStack $requestStack,
    FormBuilderInterface $formBuilder,
    RendererInterface $renderer,
    RouteMatchInterface $routeMatch,
    ConfigFactoryInterface $config_factory,
  ) {
    $this->currentUser = $currentUser;
    $this->requestStack = $requestStack;
    $this->formBuilder = $formBuilder;
    $this->renderer = $renderer;
    $this->routeMatch = $routeMatch;
    $this->configFactory = $config_factory->get('netbenefits_sso_data_integration.settings');
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      KernelEvents::RESPONSE => ['checkTncStatus', 31],
      'user.logout' => ['clearTncSession', 0],
    ];
  }

  /**
   * Checks if the user has accepted the Terms and Conditions.
   *
   * @param \Symfony\Component\HttpKernel\Event\ResponseEvent $event
   *   The response event.
   */
  public function checkTncStatus(ResponseEvent $event) {
    $user = $this->currentUser;
    $request = $this->requestStack->getCurrentRequest();

    if (!$request) {
      return;
    }

    $routeName = $this->routeMatch->getRouteName();
    if ($user->isAuthenticated() && $this->configFactory->get('tnc_flag')) {
      $excludedRoutes = [
        'user.logout',
      ];

      $tncAccepted = $request->getSession()->get('tnc_accepted');
      if (!$tncAccepted && !in_array($routeName, $excludedRoutes)) {
        $form = $this->formBuilder->getForm('Drupal\netbenefits_sso_data_integration\Form\TermsPopupForm');
        $formMarkup = $this->renderer->renderPlain($form);

        $response = $event->getResponse();
        if (!$response) {
          $response = new Response();
        }

        $originalContent = $response->getContent();
        $updatedContent = $formMarkup . $originalContent;

        $response->setContent($updatedContent);
        $response->headers->set('Content-Type', 'text/html');
        $event->setResponse($response);
      }
    }
  }

  /**
   * Clears the Terms and Conditions session on user logout.
   *
   * @param \Symfony\Component\EventDispatcher\Event $event
   *   The logout event.
   */
  public function clearTncSession(Event $event) {
    $request = $this->requestStack->getCurrentRequest();

    if ($request) {
      $request->getSession()->remove('tnc_accepted');
    }
  }

}
