<?php

namespace Drupal\custom_translate_file_generator\Form;

use Drupal\content_translation\ContentTranslationManagerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\custom_translate_file_generator\Service\FileTranslatorHelper;
use Drupal\custom_translate_file_generator\Tmx;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Acquia Connector Settings.
 *
 * @package Drupal\acquia_connector\Form
 */
class FileTranslateConfigForm extends ConfigFormBase {

  /**
   * The config factory interface.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The Helper Service Clas object.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $fileTranslatorHelper;

  /**
   * The content translation manager.
   *
   * @var \Drupal\content_translation\ContentTranslationManagerInterface
   */
  protected $contentTranslationManager;

  /**
   * The file URL generator.
   *
   * @var \Drupal\Core\File\FileUrlGeneratorInterface
   */
  protected $fileUrlGenerator;

  /**
   * Connector Settings Form Constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   * @param \Drupal\content_translation\ContentTranslationManagerInterface $content_translation_manager
   *   The content translation manager service.
   * @param Drupal\custom_translate_file_generator\Service\FileTranslatorHelper $fileTranslatorHelper
   *   The Translation helper service.
   * @param \Drupal\Core\File\FileUrlGeneratorInterface $file_url_generator
   *   The file URL generator service.
   */
  public function __construct(ConfigFactoryInterface $config_factory, ?ContentTranslationManagerInterface $content_translation_manager = NULL, FileTranslatorHelper $fileTranslatorHelper, FileUrlGeneratorInterface $file_url_generator) {
    parent::__construct($config_factory);
    $this->configFactory = $config_factory;
    $this->contentTranslationManager = $content_translation_manager;
    $this->fileTranslatorHelper = $fileTranslatorHelper;
    $this->fileUrlGenerator = $file_url_generator;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->has('content_translation.manager') ? $container->get('content_translation.manager') : NULL,
      $container->get('custom_translate_file_generator.translator_helper'),
      $container->get('file_url_generator'),
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['acquia_connector.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'acquia_connector_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Get all the content type in the website.
    $content_type = [];
    foreach ($this->configFactory->listAll('node.type.') as $config_name) {
      $config = $this->configFactory->get($config_name);
      $machine_name = str_replace('node.type.', '', $config_name);
      $content_type[$machine_name] = $config->get('name');
    }

    $form['content_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the Content type'),
      '#options' => $content_type,
      '#required' => TRUE,
      '#multiple' => TRUE,
    ];

    $form['language'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the Language Translation'),
      '#options' => $this->fileTranslatorHelper->getLanguageOptions(),
      '#required' => TRUE,
      '#multiple' => TRUE,
    ];

    $form['export_fields'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Export content type fields machine name'),
      '#default_value' => $config->get('export_fields') ?? "title,field_l,field_country_name,field_customer_specific_text",
      '#description' => $this->t('Export fields data enter field machine name. Please enter comma seperated values'),
      '#required' => TRUE,
    ];

    // Option component content controlling checkbox.
    $form['enable_component_content'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable additional component content translations'),
      '#default_value' => 0,
    ];

    // Component content dependent select elements.
    $form['component_content_selection'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the component content'),
      '#options' => $this->fileTranslatorHelper->componentContentList(),
      '#multiple' => TRUE,
      '#states' => [
      // 'visible' is the state of this element
        'visible' => [
        // ':input[name="enable_component_content"]' is the
        // CSS selector for the controller
          ':input[name="enable_component_content"]' => [
          // 'checked' is the condition
            'checked' => TRUE,
          ],
        ],
      ],
    ];

    // Option component content controlling checkbox.
    $form['enable_external_link_popup'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable additional enable external link popup translations'),
      '#default_value' => 0,
    ];

    // Component content dependent select elements.
    $form['external_link_popup_selection'] = [
      '#type' => 'select',
      '#title' => $this->t('Select the external link popup'),
      '#options' => $this->fileTranslatorHelper->externalLinkPopupList(),
      '#multiple' => TRUE,
      '#states' => [
      // 'visible' is the state of this element
        'visible' => [
        // ':input[name="enable_component_content"]' is the
        // CSS selector for the controller
          ':input[name="enable_external_link_popup"]' => [
          // 'checked' is the condition
            'checked' => TRUE,
          ],
        ],
      ],
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Generate Translation File'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {

    $content_types = $form_state->getValue('content_type');
    $translation_languages = $form_state->getValue('language');
    $export_fields = explode(",", $form_state->getValue('export_fields'));
    $entities = $this->fileTranslatorHelper->getEntities($content_types, $translation_languages);

    $raw_output = [];
    if (!empty($export_fields) && !empty($entities)) {
      foreach ($export_fields as $export_field) {
        $exportFields[$export_field] = $export_field;
      }
      $entities_output = $this->fileTranslatorHelper->filterData($entities, $exportFields);
      $raw_output = $entities_output;

    }

    // external_link_popup.
    if ($form_state->getValue('enable_external_link_popup')) {
      $external_link_popup_selections = $form_state->getValue('external_link_popup_selection');
      $external_link_popup_output = $this->fileTranslatorHelper->getExternalLinkPopData($external_link_popup_selections, $translation_languages);

      $raw_output[] = $external_link_popup_output;
    }

    // Component content.
    if ($form_state->getValue('enable_component_content')) {
      $component_content_selections = $form_state->getValue('component_content_selection');
      $component_content_selections_output = $this->fileTranslatorHelper->getComponentContentSelectionData($component_content_selections, $translation_languages);

      $raw_output[] = $component_content_selections_output;
    }

    $tmxProcessor = new Tmx();
    $output = $tmxProcessor->export($raw_output);

    $search  = ['&lt;bpt&gt;', '&lt;/bpt&gt;', '&lt;ept&gt;', '&lt;/ept&gt;', '<ept></bpt></ept>'];
    $replace = ['<bpt>', '</bpt>', '<ept>', '</ept>', '</bpt>'];
    $output = str_replace($search, $replace, $output);

    $file_name = "drupalTMXExport-" . implode("-", $translation_languages);
    $response = new StreamedResponse(static function () use ($output) {
      echo $output;
    }, 200, [
      'Content-disposition' => 'attachment; filename="' . $file_name . '.tmx"',
      'Content-Type' => 'text/xml',
      'Expires' => '0',
      'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
      'Content-Transfer-Encoding' => 'binary',
    ]);
    $form_state->setResponse($response);
  }

}
