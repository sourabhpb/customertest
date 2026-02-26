<?php

namespace Drupal\custom_translate_file_generator\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\node\Entity\Node;

/**
 * Helper Services Class.
 */
class FileTranslatorHelper {
  /**
   * The Config Factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected LanguageManagerInterface $languageManager;

  /**
   * Entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The entity field manager.
   *
   * @var \Drupal\Core\Field\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * The construct.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   Entity type manager service.
   * @param \Drupal\Core\Field\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   */
  public function __construct(Connection $database, LanguageManagerInterface $language_manager, EntityTypeManagerInterface $entity_type_manager, EntityFieldManagerInterface $entity_field_manager, ConfigFactoryInterface $config_factory) {
    $this->database = $database;
    $this->languageManager = $language_manager;
    $this->entityTypeManager = $entity_type_manager;
    $this->entityFieldManager = $entity_field_manager;
    $this->configFactory = $config_factory;
  }

  /**
   * Get the List of supported languages..
   *
   * @return array
   *   Returns Language list.
   */
  public function getLanguageOptions() {
    // @todo Make use of contentTranslationManager to for Translation content.
    $languages = $this->languageManager->getLanguages();
    foreach ($languages as $langcode => $lang) {
      if ($langcode !== $this->languageManager->getDefaultLanguage()->getId()) {
        $options[$langcode] = $lang->getName();
      }
    }
    return $options;
  }

  /**
   * Store into the node.
   *
   * @param string $dataId
   *   Json Data stored into drupal cohesion field.
   * @param string $langcode
   *   The language required for translation download.
   *
   * @return array
   *   Returns Translation Data Ids.
   */
  public function getTranslationsData($dataId, $langcode) {
    $query = $this->database->select('cohesion_layout_field_data', 'clfd')
      ->fields('clfd', ['parent_id', 'json_values'])
      ->condition('revision', $dataId)
      ->condition('langcode', $langcode);
    $result = $query->execute()->fetchAllAssoc('parent_id');

    foreach ($result as $data_result) {
      $data = json_decode($data_result->json_values)->model;
      foreach ($data as $value) {
        foreach ($value as $inner_data) {
          if (isset($inner_data->text)) {
            $translation_data[] = $inner_data->text;
          }
        }
      }
    }
    return $translation_data;
  }

  /**
   * Get an array of entities based on languages.
   *
   * @param array $contentTypes
   *   The user seleted content types.
   * @param array $translationLanguages
   *   The user seleted languages.
   *
   * @return array
   *   An array of filtered content
   */
  public function getEntities($contentTypes, $translationLanguages) {
    $entityTypeId = 'node';
    $languageCode = 'en';
    foreach ($contentTypes as $bundle) {
      $entitiesByLanguageAndBundle = $this->loadEntitiesByLanguageAndBundle($entityTypeId, $bundle, $languageCode);
      if (!empty($entitiesByLanguageAndBundle)) {
        foreach ($entitiesByLanguageAndBundle as $entityId) {
          $entityObj = $this->entityTypeManager->getStorage('node')->load($entityId);
          $entities[$entityId] = $this->getDetails($entityObj, $entityTypeId, $translationLanguages);

        }
      }
    }
    return $entities;
  }

  /**
   * Filter the content based on machine name.
   *
   * @param array $entities
   *   An array of translatable entities.
   * @param array $exportFields
   *   An array of field machine name.
   *
   * @return array
   *   An array of filtered content
   */
  public function filterData($entities, $exportFields) {
    foreach ($entities as $entityId => $languageBasedEntityData) {
      foreach ($languageBasedEntityData as $langcodeKey => $entityElements) {
        foreach ($entityElements as $elementName => $element) {
          if (array_key_exists($elementName, $exportFields)) {
            if (!empty($element)) {
              $langcode = str_replace('en', 'en-US', $langcodeKey);
              $output[$entityId][$elementName][$langcode] = $element;
            }
          }
        }
      }
    }
    return $output;
  }

  /**
   * Get a translated content.
   *
   * @param \Drupal\node\Entity\Node $node
   *   The node ID.
   * @param string $entityTypeId
   *   The entity type ID (e.g., 'node', 'user').
   * @param array $translationLanguages
   *   The user seleted languages.
   *
   * @return array
   *   An array of transtable content
   */
  public function getDetails(Node $node, $entityTypeId, $translationLanguages) {

    $bundle = $node->bundle();
    $field_definitions = $this->getFieldDefinitions($entityTypeId, $bundle);
    $field_name_cohesion_entity_reference_revisions = "";
    // $field_definitions now contains an array of field definitions.
    // You can loop through this array to access each field's details.
    foreach ($field_definitions as $field_name => $field_definition) {
      // Example: Get the field label.
      // $field_label = $field_definition->getLabel();
      // Example: Get the field type.
      $field_type = $field_definition->getType();

      if ($field_type == 'cohesion_entity_reference_revisions') {
        $field_name_cohesion_entity_reference_revisions = $field_name;
        break;
      }

    }

    foreach ($translationLanguages as $languageCode) {
      $translated_node = $this->getTranslatedNode($node->id(), $languageCode);
      // Original node details.
      foreach ($node->getFields() as $name => $field) {
        $output[$node->get('langcode')->value][$name] = $field->getString();
        if (!empty($field_name_cohesion_entity_reference_revisions) && $field_name_cohesion_entity_reference_revisions == $name) {
          $output[$node->get('langcode')->value][$name] = $this->getTranslationsData($this->parseCohesionEntityReference($field->getString()), $node->get('langcode')->value);
        }
      }

      if ($translated_node) {
        // Translated node.
        foreach ($translated_node->getFields() as $name => $field) {
          $output[$translated_node->get('langcode')->value][$name] = $field->getString();
          if (!empty($field_name_cohesion_entity_reference_revisions) && $field_name_cohesion_entity_reference_revisions == $name) {
            $output[$translated_node->get('langcode')->value][$name] = $this->getTranslationsData($this->parseCohesionEntityReference($field->getString()), $translated_node->get('langcode')->value);
          }
        }
      }
    }
    return $output;
  }

  /**
   * Retrieves field definitions for a given entity type and bundle.
   *
   * @param string $entityTypeId
   *   The entity type ID (e.g., 'node', 'user').
   * @param string $bundle
   *   The bundle ID (e.g., 'article', 'page').
   *
   * @return \Drupal\Core\Field\FieldDefinitionInterface[]
   *   An array of field definitions.
   */
  public function getFieldDefinitions(string $entityTypeId, string $bundle) {
    return $this->entityFieldManager->getFieldDefinitions($entityTypeId, $bundle);
  }

  /**
   * Get a translated node.
   *
   * @param int $node_id
   *   The node ID.
   * @param string $langcode
   *   The language code (e.g., 'en', 'fr').
   *
   * @return \Drupal\node\NodeInterface|null
   *   The translated node, or NULL if it doesn't exist.
   */
  public function getTranslatedNode(int $node_id, string $langcode): ?Node {
    $node = $this->entityTypeManager->getStorage('node')->load($node_id);

    if ($node && $node->hasTranslation($langcode)) {
      return $node->getTranslation($langcode);
    }
    return NULL;
  }

  /**
   * Loads entities based on language and bundle.
   *
   * @param string $entityTypeId
   *   The entity type ID.
   * @param string $bundle
   *   The bundle ID.
   * @param string $languageCode
   *   The language code (e.g., 'en', 'fr').
   *
   * @return array
   *   An array of entity IDs.
   */
  public function loadEntitiesByLanguageAndBundle(string $entityTypeId, string $bundle, string $languageCode) {
    $query = $this->entityTypeManager->getStorage($entityTypeId)->getQuery()->accessCheck(TRUE);
    $query->condition('langcode', $languageCode);
    // Assuming 'type' field for the bundle.
    $query->condition('type', $bundle);

    $entityIds = $query->execute();

    return $entityIds;
  }

  /**
   * Parse cohesion entity reference value.
   *
   * @param string $cohesionEntityReferenceValue
   *   It contains id and revision id as string.
   *
   * @return string
   *   A refrence entity IDs.
   */
  public function parseCohesionEntityReference(string $cohesionEntityReferenceValue) {
    if (!empty($cohesionEntityReferenceValue)) {
      $cohesionEntityReferenceValues = explode(", ", $cohesionEntityReferenceValue);
      // Return node revision revision id.
      return !empty($cohesionEntityReferenceValues[1]) ? $cohesionEntityReferenceValues[1] : 0;
    }
    return 0;
  }

  /**
   * Loads component content based.
   *
   * @return array
   *   An array of component content IDs.
   */
  public function componentContentList() {
    $componentContentStorage = $this->entityTypeManager->getStorage('component_content');

    // Load all components as an array of objects.
    $component_contents = $componentContentStorage->loadMultiple();

    // Iterate over the components to get
    // their details (e.g., machine name, human-readable name).
    $component_content_list = [];
    foreach ($component_contents as $component_content) {
      $component_content_list[$component_content->id()] = $component_content->label();
    }

    return $component_content_list;
  }

  /**
   * Loads component content based.
   *
   * @return array
   *   An array of component content IDs.
   */
  public function externalLinkPopupList() {
    // Load all External Link Popup entities.
    $external_link_popup_storage = $this->entityTypeManager->getStorage('external_link_popup');
    $all_external_link_popups = $external_link_popup_storage->loadMultiple();
    $all_external_link_popup_options = [];
    // Iterate through the entities.
    foreach ($all_external_link_popups as $all_external_link_popup) {
      if ($all_external_link_popup->status()) {
        $label = $all_external_link_popup->label();
        // Get specific configuration fields.
        $id = $all_external_link_popup->id();
        $all_external_link_popup_options[$id] = $label;
      }

    }

    return $all_external_link_popup_options;
  }

  /**
   * Get an array of external_link_popup based on languages.
   *
   * @param array $externalLinkPopupTypes
   *   The user seleted external link popup  types.
   * @param array $translationLanguages
   *   The user seleted languages.
   *
   * @return array
   *   An array of filtered content
   */
  public function getExternalLinkPopData($externalLinkPopupTypes, $translationLanguages) {
    $output = [];

    foreach ($externalLinkPopupTypes as $externalLinkPopupType) {
      // Default details.
      $defaultDanguageCode = 'en';
      $langcode = str_replace('en', 'en-US', $defaultDanguageCode);
      $entityTypeId = 'external_link_popup';

      $entity = $this->entityTypeManager->getStorage($entityTypeId)->load($externalLinkPopupType);
      $output['title'][$langcode] = $entity->getTitle();
      $body = $entity->getBody();
      $output['body'][$langcode] = $body && isset($body['value']) ? $body['value'] : '';
      $output['labelyes'][$langcode] = $entity->getLabelyes();
      $output['labelno'][$langcode] = $entity->getLabelno();

      foreach ($translationLanguages as $languageCode) {
        // Get the translated configuration override.
        $config_override = $this->languageManager->getLanguageConfigOverride($languageCode, 'external_link_popup.external_link_popup.' . $externalLinkPopupType);

        if ($config_override->get('title')) {
          // Translated content
          // Get the translated title, fallback to default if not translated.
          $title = $config_override->get('title') ?: $this->configFactory->get('external_link_popup.external_link_popup.' . $externalLinkPopupType)->get('title');
          $body = $config_override->get('body') ?: $this->configFactory->get('external_link_popup.external_link_popup.' . $externalLinkPopupType)->get('body');
          $labelyes = $config_override->get('labelyes') ?: $this->configFactory->get('external_link_popup.external_link_popup.' . $externalLinkPopupType)->get('labelyes');
          $labelno = $config_override->get('labelno') ?: $this->configFactory->get('external_link_popup.external_link_popup.' . $externalLinkPopupType)->get('labelno');

          $output['title'][$languageCode] = $title;
          $output['body'][$languageCode] = $body && isset($body['value']) ? $body['value'] : '';
          $output['labelyes'][$languageCode] = $labelyes;
          $output['labelno'][$languageCode] = $labelno;

        }
      }

    }
    return $output;
  }

  /**
   * Get an array of component content based on languages.
   *
   * @param array $componentContentSelections
   *   The user seleted external link popup  types.
   * @param array $translationLanguages
   *   The user seleted languages.
   *
   * @return array
   *   An array of filtered content
   */
  public function getComponentContentSelectionData($componentContentSelections, $translationLanguages) {
    $output = [];
    // Add a single entry to the beginning.
    $defaultLanguageEntry = ['en' => 'en'];

    // Use the + operator to prepend the new entry.
    $translationLanguages = $defaultLanguageEntry + $translationLanguages;

    foreach ($componentContentSelections as $componentContentSelection) {
      foreach ($translationLanguages as $languageCode) {
        $query = $this->database->select('component_contents_field_data', 'ccfd')
          ->fields('ccfd', ['layout_canvas__target_revision_id'])
          ->condition('id', $componentContentSelection)
          ->condition('langcode', $languageCode)
          ->range(0, 1);
        $record = $query->execute()->fetchAssoc('layout_canvas__target_revision_id');
        if ($record) {
          // Use the single record data: $record['name'] or $record->name.
          $dataId = $record['layout_canvas__target_revision_id'];
          $langcode = str_replace('en', 'en-US', $languageCode);
          $output['field_l'][$langcode] = $this->getTranslationsData($dataId, $languageCode);
        }

      }

      return $output;
    }
  }

}
