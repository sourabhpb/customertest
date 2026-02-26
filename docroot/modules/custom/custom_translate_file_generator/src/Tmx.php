<?php

namespace Drupal\custom_translate_file_generator;

/**
 * Export to TMX format.
 *
 * @FormatPlugin(
 *   id = "custom_tmx",
 *   label = @Translation("Custom TMX")
 * )
 */
class Tmx extends \XMLWriter {

  /**
   * Get a xml of translated content.
   *
   * @param array $translableContent
   *   The translable content array.
   *
   * @return string
   *   A xml output
   */
  public function export($translableContent) {
    $this->openMemory();
    $this->setIndent(TRUE);
    $this->setIndentString(' ');
    $this->startDocument('1.0', 'UTF-8');

    // Root element with schema definition.
    $this->startElement('tmx');
    $this->writeAttribute('version', '1.4');

    $this->startElement('header');
    $this->writeAttribute('creationtool', 'DrupalTMXExporter');
    $this->writeAttribute('creationtoolversion', '1.0');
    $this->writeAttribute('datatype', 'html');
    $this->writeAttribute('segtype', 'sentence');
    $this->writeAttribute('adminlang', 'en-US');
    $this->writeAttribute('srclang', 'en-US');
    // Header.
    $this->endElement();

    $this->startElement('body');

    foreach ($translableContent as $elements) {
      foreach ($elements as $languageContent) {
        // If content is not in array.
        $this->startElement('tu');
        foreach ($languageContent as $languageCode => $content) {

          // Add source and translations.
          $this->startElement('tuv');
          $this->writeAttribute('xml:lang', $languageCode);
          $tmxContent = "";
          if (!is_array($content)) {
            $tmxContent = $content;
            $tmxContent = preg_replace('/(<)(|\/)(?!\?).*?(|\/)(>)/', '<bpt>$0</bpt>', $tmxContent);
            $tmxContent = preg_replace('/(<\/)(|\/)(?!\?).*?(|\/)(>)/', '<ept>$0</ept>', $tmxContent);
          }
          $this->writeElement('seg', $tmxContent);
          // Tuv.
          $this->endElement();
        }
        // End the body, file and xliff tags.
        // tu.
        $this->endElement();

        // For site studio content
        // If content is in array//.
        $languageArrayKeys = array_keys($languageContent);
        if (count($languageArrayKeys) > 0 && is_array($languageContent[$languageArrayKeys[0]])) {
          // dump($languageContent[$array_keys[1]][0]);.
          foreach ($languageContent[$languageArrayKeys[0]] as $item => $content) {
            $this->startElement('tu');
            for ($i = 0; $i < count($languageArrayKeys); $i++) {
              // Add source and translations.
              $this->startElement('tuv');
              $this->writeAttribute('xml:lang', $languageArrayKeys[$i]);
              $tmxContent = "";
              if (!empty($languageContent[$languageArrayKeys[$i]][$item])) {
                $tmxContent = $languageContent[$languageArrayKeys[$i]][$item];
                $tmxContent = preg_replace('/(<)(|\/)(?!\?).*?(|\/)(>)/', '<bpt>$0</bpt>', $tmxContent);
                $tmxContent = preg_replace('/(<\/)(|\/)(?!\?).*?(|\/)(>)/', '<ept>$0</ept>', $tmxContent);
              }
              $this->writeElement('seg', $tmxContent);
              // Tuv.
              $this->endElement();
            }
            // End the body, file and xliff tags.
            // tu.
            $this->endElement();
          }
        }
      }
    }

    // Body.
    $this->endElement();
    // Tmx.
    $this->endElement();
    $this->endDocument();
    return $this->outputMemory();
  }

}
