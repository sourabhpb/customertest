#!/bin/bash

# Find and delete package.json and index.html in docroot/libraries/*
find docroot/libraries/* -type f \( -name 'package.json' -o -name '*.html' -o -name '*.nuspec' \) -exec rm {} \;

# Remove 'examples', 'demo', 'docsupport' directories
find docroot/libraries/* -type d \( -name 'examples' -o -name 'demo' -o -name 'docsupport' -o -name '*test*' \) -exec rm -rf {} +

echo "Removed package.json files, index.html files and folders named examples, demo, docsupport and test have been deleted from docroot/libraries/*."
