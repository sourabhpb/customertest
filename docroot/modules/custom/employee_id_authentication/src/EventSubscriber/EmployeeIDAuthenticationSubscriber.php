<?php

namespace Drupal\employee_id_authentication\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\KernelEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Employee ID Authentication  event subscriber.
 */
class EmployeeIDAuthenticationSubscriber implements EventSubscriberInterface {
  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  private $currentUser;

  /**
   * The current route match.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface
   */
  private $routeMatch;

  /**
   * The requeststack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  private $requestStack;

  /**
   * The config.factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  private $configFactory;

  /**
   * Constructs a EmployeeIDAuthenticationSubscriber Object.
   *
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The Current User.
   * @param \Drupal\Core\Routing\RouteMatchInterface $routeMatch
   *   The Route Match.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request Stack.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config.factory service.
   */
  public function __construct(AccountProxyInterface $currentUser, RouteMatchInterface $routeMatch, RequestStack $requestStack, ConfigFactoryInterface $config_factory) {
    $this->currentUser = $currentUser;
    $this->routeMatch = $routeMatch;
    $this->requestStack = $requestStack;
    $this->configFactory = $config_factory;
  }

  /**
   * Kernel request event handler.
   *
   * @param \Symfony\Component\HttpKernel\Event\KernelEvent $event
   *   Response event.
   */
  public function onKernelRequest(KernelEvent $event) {
    $employeeIDAuthConfig = $this->configFactory->get('employee_id_paths.settings');
    $employeeIDLoginPath = $employeeIDAuthConfig->get('employee_id_login');
    $employeeIDAccessDeniedPath = $employeeIDAuthConfig->get('employee_id_login_access_denied');
    $employee_id_access = $this->requestStack->getCurrentRequest()->cookies->get('Drupal_visitor_employee_id_access');
    $isAuthenticate = $_SESSION[$employee_id_access] ?? FALSE;
    if (!$isAuthenticate && $_SERVER['REQUEST_URI'] != $employeeIDAccessDeniedPath && $this->currentUser->isAnonymous() && $this->routeMatch->getRouteName() != 'user.login' && $_SERVER['REQUEST_URI'] != $employeeIDLoginPath) {
      if (!isset($_SESSION['initial_user_request'])) {
        $_SESSION['initial_user_request'] = $_SERVER['REQUEST_URI'];
      }
      $employeeIDAuthLogin = $this->configFactory->get('employee_id_paths.settings');
      $employeeIDAuthLoginPath = $employeeIDAuthLogin->get('employee_id_login');
      $response = new RedirectResponse($employeeIDAuthLoginPath, 302);
      $event->setResponse($response);
    }
    if ($employee_id_access) {
      $employeeIDAuthIninactivityTimer = $employeeIDAuthConfig->get('employee_id_login_inactivity_timer');
      setrawcookie('Drupal.visitor.employee_id_access', rawurlencode($employee_id_access), time() + ($employeeIDAuthIninactivityTimer), "/");
    }

  }

  /**
   * Kernel response event handler.
   *
   * @param \Symfony\Component\HttpKernel\Event\ResponseEvent $event
   *   Response event.
   */
  public function onKernelResponse(ResponseEvent $event) {
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      KernelEvents::REQUEST => ['onKernelRequest'],
      KernelEvents::RESPONSE => ['onKernelResponse'],
    ];
  }

}
