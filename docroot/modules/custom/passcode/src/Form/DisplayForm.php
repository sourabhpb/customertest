<?php

namespace Drupal\passcode\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Http\RequestStack;
use Drupal\Core\TempStore\PrivateTempStore;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Configure passcodes settings for this site.
 */
class DisplayForm extends ConfigFormBase {

  /**
   * The current user session.
   *
   * @var \Drupal\Core\TempStore\PrivateTempStore
   */
  private PrivateTempStore $tempStore;

  /**
   * The current user paramenter.
   *
   * @var \Drupal\Core\Http\RequestStack
   */
  protected $requestStack;

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'passcode_display_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['passcodedisplay.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function __construct(ConfigFactoryInterface $configFactory, PrivateTempStoreFactory $temp_store_factory, RequestStack $request_stack) {
    parent::__construct($configFactory);
    $this->tempStore = $temp_store_factory->get('passcode');
    $this->requestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('tempstore.private'),
      $container->get('request_stack'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->configFactory->get('passcodes.settings');
    $form = parent::buildForm($form, $form_state);
    $form['passcode_display'] = [
      '#type' => 'password',
      '#title' => $config->get('passcode_label'),
      '#attributes' => [
        'placeholder' => $config->get('passcode_placeholder'),
      ],
    ];
    $form['actions']['submit']['#value'] = $config->get('passcode_button_text');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $valid_passcodes = $this->config('passcodes.settings')->get('passcodes');
    $passcodeValue = $form_state->getValue('passcode_display');
    if (!in_array($passcodeValue, $valid_passcodes)) {
      $form_state->setErrorByName('passcode_display', $this->t('The passcodes is not correct.'));
      $form_state->setRedirect('/access-denied');
      $res = new RedirectResponse('/access-denied');
      $res->send();
      return;
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $hash = hash("sha256", rand());
    setrawcookie('Drupal.visitor.passcodes_id', rawurlencode($hash), 0, "/");
    $intial_user_request = $_SESSION['initial_user_request'];
    $url = Url::fromUserInput($intial_user_request);
    $_SESSION[$hash] = TRUE;
    $form_state->setRedirectUrl($url);
    unset($_SESSION['initial_user_request']);
  }

}
