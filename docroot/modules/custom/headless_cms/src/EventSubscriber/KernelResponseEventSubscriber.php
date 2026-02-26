<?php

namespace Drupal\headless_cms\EventSubscriber;

use Drupal\Component\Utility\Html;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Routing\CurrentRouteMatch;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\views\Views;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Changes the status code response content for headless cms endpoints.
 */
class KernelResponseEventSubscriber implements EventSubscriberInterface {
  use StringTranslationTrait;
  /**
   * Service current_route_match.
   *
   * @var \Drupal\Core\Routing\CurrentRouteMatch
   */
  protected $routeMatch;

  /**
   * A RequestStack instance.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $request;

  /**
   * A current request instance.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $currentRequest;

  /**
   * A current route match instance.
   *
   * @var \Drupal\Core\Routing\CurrentRouteMatch
   */
  protected $currentRouteMatch;

  /**
   * Config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Response content.
   *
   * @var \Symfony\Component\HttpFoundation\Response
   */
  protected $response;

  /**
   * Response content.
   *
   * @var array
   */
  protected $enabledConfigViews;

  /**
   * Response content.
   *
   * @var array
   */
  protected $disabledConfigViews;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * Constructs a new HttpEventSubscriber.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack.
   * @param \Drupal\Core\Routing\CurrentRouteMatch $currentRouteMatch
   *   The current route match.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   Configuration factory.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   */
  public function __construct(RequestStack $requestStack, CurrentRouteMatch $currentRouteMatch, ConfigFactoryInterface $config_factory, LanguageManagerInterface $language_manager) {
    $this->request = $requestStack;
    $this->currentRequest = $requestStack->getCurrentRequest();
    $this->routeMatch = $currentRouteMatch;
    $this->currentRouteMatch = $currentRouteMatch->getCurrentRouteMatch();
    $this->configFactory = $config_factory;
    $this->languageManager = $language_manager;
    $this->getConfigViews();
  }

  /**
   * Sets the header (on successful responses).
   *
   * @param \Symfony\Component\HttpKernel\Event\ResponseEvent $event
   *   The event to process.
   */
  public function onRespond(ResponseEvent $event) {
    $this->response = $event->getResponse();
    $routeName = $this->currentRouteMatch->getRouteName();
    $view_id = $this->currentRouteMatch->getParameter('view_id');
    $menu_id = $this->currentRouteMatch->getParameter('menu_name');

    if ($view_id && !empty($this->enabledConfigViews) && in_array($view_id, $this->enabledConfigViews)) {
      $display_plugin = $this->currentRouteMatch->getRouteObject()->getOption('_view_display_plugin_id');
      if (($display_plugin == "rest_export" || $display_plugin == "rest_export_nested") &&  $view_id == "basic_page_rest_api") {
        $display_id = $this->currentRouteMatch->getRouteObject()->getDefault('display_id');
        $this->processBasicPageRestApi($view_id, $display_id);
      }

    }
    elseif ($menu_id) {
      $this->processMenuRestApi();
    }
    elseif ($routeName == "system.404" && strpos($this->currentRequest->getRequestUri(), '/api/')) {
      $this->response->setContent($this->getResponseJson('Bad API Request: Malformed URL'));
    }

    // This will decode all HTML entities.
    if (($view_id == "basic_page_rest_api" || $view_id == "articles" || $view_id == "article_category" || $view_id == "articles_by_category" || $view_id == "events") && $this->response->getStatusCode() === 200) {
      $response = json_decode($this->response->getContent(), TRUE) ?? [];
      array_walk_recursive($response, function (&$value, $key) {
          $value = is_string($value) ? Html::decodeEntities($value) : $value;
      });
      $this->response->setContent(json_encode($response));
    }

  }

  /**
   * Handles the kernel request event.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The event to process.
   */
  public function onRequest(RequestEvent $event) {
    $request = $this->request->getCurrentRequest();

    // Get all views.
    $views = Views::getEnabledViews();

    // Filter views to get only rest_export and rest_export_nested.
    $api_views = [];
    $api_lang_views = [];
    foreach ($views as $view) {
      foreach ($view->get('display') as $display) {
        if (($display['display_plugin'] == 'rest_export' || $display['display_plugin'] == 'rest_export_nested')  && isset($display['display_options']['path']) && strpos($display['display_options']['path'], 'api/') === 0) {
          $api_views[] = '/' . $display['display_options']['path'];
          $api_lang_views[] = '/' . $this->languageManager->getCurrentLanguage()->getId() . '/' . $display['display_options']['path'];
        }
      }
    }
    $api_views[] = '/api/menu_items/main';
    $api_lang_views[] = '/' . $this->languageManager->getCurrentLanguage()->getId() . '/api/menu_items/main';
    // Check if the request path doesn't start with /api/ and has bearer token.
    if (!in_array($request->getPathInfo(), $api_views) && !in_array($request->getPathInfo(), $api_lang_views) && $request->headers->get('Authorization') !== NULL && strpos($request->headers->get('Authorization'), 'Bearer ') === 0) {
      // If above condition pass, return a 401 Unauthorized HTTP status code.
      $response = new Response('Unauthorized', 401);
      $event->setResponse($response);
    }
  }

  /**
   * Implements \Symfony\Component\EventDispatcher\EventSubscriberInterface::getSubscribedEvents().
   */
  public static function getSubscribedEvents() {
    $events[KernelEvents::REQUEST][] = ['onRequest'];
    $events[KernelEvents::RESPONSE][] = ['onRespond'];
    return $events;
  }

  /**
   * Processes Basic Page rest Api.
   */
  private function processBasicPageRestApi($view_id, $display_id) {
    $view = Views::getView($view_id);
    $arguments = $view->getDisplay()->options['arguments'];
    // $nid = $this->currentRequest->query->get('nid');
    if ($this->response->getStatusCode() === 403) {
      $this->response->setContent($this->getResponseJson('Unauthorized API Request'));
    }
    $missing_args = [];
    foreach ($arguments as $arg => $arg_array) {
      $arg_name = $arg_array['default_argument_options']['query_param'] ?? $arg;
      $path_arg = $this->currentRequest->query->get($arg_name);
      if ($path_arg) {
        if (empty(json_decode($this->response->getContent()))) {
          /*
           * 406 Not Acceptable.
           * This response is sent when the web server,
           * after performing server-driven content negotiation,
           * doesn't find any content that conforms to
           * the criteria given by the user agent.
           */
          $this->response->setStatusCode(406);
          $this->response->setContent($this->getResponseJson('Invalid API Request: Cannot access this page content.'));
        }
      }
      else {
        array_push($missing_args, $arg_name);
      }
    }
    if (!empty($missing_args)) {
      /*
       * 400 Bad Request
       * The server cannot or will not process the
       * request due to something that is perceived to be a client error
       * (e.g., malformed request syntax, invalid
       * request message framing, or deceptive request routing).
       */
      $this->response->setStatusCode(400);
      $this->response->setContent($this->getResponseJson($this->t('Invalid API Request: @arg query @param_text missing in the request', [
        '@arg' => implode(", ", $missing_args),
        '@param_text' => (count($missing_args) > 1 ? 'parameters are' : 'parameter is'),
      ])));
    }
  }

  /**
   * Processes Menu api.
   */
  private function processMenuRestApi() {
    if (empty(json_decode($this->response->getContent()))) {
      /*
       * 406 Not Acceptable.
       * This response is sent when the web server,
       * after performing server-driven content negotiation,
       * doesn't find any content that conforms
       * to the criteria given by the user agent.
       */
      $this->response->setStatusCode(406);
      $this->response->setContent($this->getResponseJson('Invalid API Request: The menu name passed is not valid.'));

    }
    elseif ($this->response->getStatusCode() === 403) {
      $this->response->setContent($this->getResponseJson('Unauthorized API Request'));
    }

  }

  /**
   * Constructs the json response.
   */
  private function getResponseJson($message = NULL) {
    $message = $message ?? "The request did not return any information";
    $error = [];
    $error['error'][] = [
      "code" => $this->response->getStatusCode(),
      "title" => "No Content",
      "detail" => $message,
      "status" => "NO_CONTENT",
    ];
    $this->response->headers->set('Content-Type', 'application/json');
    return json_encode($error);
  }

  /**
   * Constructs the views from the headless_cms config.
   *
   * Gets the list of enabled views only.
   */
  private function getConfigViews() {
    $response_settings_config = $this->configFactory->get('headless_cms.custom_response_settings');
    $config_views = $response_settings_config->get('views');
    if (!empty($config_views)) {
      $config_views = array_filter($config_views);
      $enabled_views = Views::getViewsAsOptions(TRUE, 'enabled') ?? [];
      $disabled_views = Views::getViewsAsOptions(TRUE, 'disabled') ?? [];
      $this->enabledConfigViews = array_intersect_key($config_views, $enabled_views);
      $this->disabledConfigViews = array_intersect_key($config_views, $disabled_views);
    }
  }

}
