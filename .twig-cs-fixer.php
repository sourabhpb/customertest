<?php

use Symfony\Component\Finder\Finder;
use TwigCsFixer\Config\Config;

$finder = new Finder();
$finder
  ->in(__DIR__ . '/docroot/themes/custom')
  ->in(__DIR__ . '/docroot/modules/custom')
  ->exclude('font') // Exclude the entire font directory
  ->name('*.twig'); // Only include .twig files

return (new Config())
  ->setFinder($finder);
