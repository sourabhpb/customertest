<?php

namespace Drupal\access_unpublished_content;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * AccessUnpublishedContentService is a service.
 */
class AccessUnpublishedContentService {

  /**
   * Drupal\Core\Config\ConfigFactoryInterface definition.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The time service.
   *
   * @var \Drupal\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Class constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   An instance of ConfigFactoryInterface.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   */
  public function __construct(ConfigFactoryInterface $config_factory, RequestStack $request_stack) {
    $this->configFactory = $config_factory->get('access_unpublished_content.settings');
    $this->requestStack = $request_stack;
  }

  /**
   * Get setting.
   */
  public function getSettings() {

    $config = $this->configFactory;

    $settings = [];
    $settings['cookieName'] = $config->get('auc_cookie_name') ? $config->get('auc_cookie_name') : 'accessUnpublishedContent';
    $settings['cookieValue'] = $config->get('auc_cookie_value') ? $config->get('auc_cookie_value') : 'true';
    $settings['aucMessage'] = $config->get('auc_cookie_instruction_message') ? $config->get('auc_cookie_instruction_message') : 'Please note this is a draft version of our site; your feedback is appreciated.';
    $settings['aucTitle'] = $config->get('auc_cookie_instruction_title') ? $config->get('auc_cookie_instruction_title') : 'Welcome!';
    $settings['aucConfirmationButton'] = $config->get('auc_cookie_confirmation_button') ? $config->get('auc_cookie_confirmation_button') : 'Proceed to Draft';
    $settings['aucDraftButton'] = $config->get('auc_cookie_draft_button') ? $config->get('auc_cookie_draft_button') : 'Draft version off';

    $returnUrl = "";
    $currentUrl = Url::fromRoute('<front>')->setAbsolute()->toString();
    $frontUrl = substr($currentUrl, 0, strrpos($currentUrl, "/"));

    if (!empty($this->requestStack->getCurrentRequest()->query->get('returnUrl'))) {
      $returnUrl = $this->requestStack->getCurrentRequest()->query->get('returnUrl');
    }
    else {
      if ($this->requestStack->getCurrentRequest()->server->get('HTTP_REFERER')) {
        $returnUrl = $this->requestStack->getCurrentRequest()->server->get('HTTP_REFERER');
      }
      else {
        $returnUrl = $frontUrl;
      }
    }

    $settings['returnUrl'] = $returnUrl;
    $settings['frontUrl'] = $frontUrl;

    return $settings;
  }

  /**
   * Get contribute module settings.
   */
  public function getOtherModuleSettings($key) {
    // Contrubuted module.
    $config = $this->configFactory;
    return $config->get($key) ? $config->get($key) : '';
  }

}
