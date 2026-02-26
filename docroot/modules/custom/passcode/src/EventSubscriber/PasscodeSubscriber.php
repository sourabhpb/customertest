<?php

namespace Drupal\passcode\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Http\RequestStack;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Session\AccountProxy;
use Drupal\Core\TempStore\PrivateTempStore;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\GetResponseEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Passcodes event subscriber.
 */
class PasscodeSubscriber implements EventSubscriberInterface {

  /**
   * The messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   *   Response Event.
   */
  protected MessengerInterface $messenger;

  /**
   * The current logged in user.
   *
   * @var \Drupal\Core\Session\AccountProxy
   *   Response Event.
   */
  protected AccountProxy $currentUser;

  /**
   * The current user session.
   *
   * @var \Drupal\Core\TempStore\PrivateTempStore
   *   Response Event.
   */
  protected PrivateTempStore $tempStore;

  /**
   * The current query parameter.
   *
   * @var \Drupal\Core\Http\RequestStack
   *   Response Event.
   */
  private RequestStack $requestStack;

  /**
   * The config.factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  private $configFactory;

  /**
   * Constructs event subscriber.
   *
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   Response event.
   * @param \Drupal\Core\Session\AccountProxy $currentUser
   *   Response event.
   * @param \Drupal\Core\TempStore\PrivateTempStoreFactory $temp_store_factory
   *   Response event.
   * @param \Drupal\Core\Http\RequestStack $requestStack
   *   Response event.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config.factory service.
   */
  public function __construct(MessengerInterface $messenger, AccountProxy $currentUser, PrivateTempStoreFactory $temp_store_factory, RequestStack $requestStack, ConfigFactoryInterface $config_factory) {
    $this->messenger = $messenger;
    $this->currentUser = $currentUser;
    $this->tempStore = $temp_store_factory->get('passcode');
    $this->requestStack = $requestStack;
    $this->configFactory = $config_factory;
  }

  /**
   * Kernel request event handler.
   *
   * @param \Symfony\Component\HttpKernel\Event\GetResponseEvent $event
   *   Response event.
   */
  public function onKernelRequest(GetResponseEvent $event) {
    $config = $this->configFactory->get('passcodes.settings');
    $passcodes_access = $this->requestStack->getCurrentRequest()->cookies->get('Drupal_visitor_passcodes_id');
    $isAuthenticate = $_SESSION[$passcodes_access] ?? FALSE;

    if (in_array('administrator', $this->currentUser->getRoles())) {
      return;
    }
    if (!$isAuthenticate && !$this->isPage()) {
      if (!isset($_SESSION['initial_user_request'])) {
        $_SESSION['initial_user_request'] = $_SERVER['REQUEST_URI'];
      }
      $response = new RedirectResponse('/login-with-passcode', 302);
      $event->setResponse($response);
    }
    if ($passcodes_access) {
      $passcodeTimer = $config->get('passcode_inactivity_timer');
      setrawcookie('Drupal.visitor.passcodes_id', rawurlencode($passcodes_access), time() + ($passcodeTimer), "/");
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

  /**
   * {@inheritdoc}
   */
  private function isPage() {
    $pages = ['/login-with-passcode', '/access-denied', '/user/login'];
    return count(array_filter($pages, function ($string) {
      return str_contains($_SERVER['REQUEST_URI'], $string);
    })) > 0;
  }

}
