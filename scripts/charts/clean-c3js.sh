#!/usr/bin/env bash
set -eu
declare -a directories=(
  "docroot/libraries/c3/.circleci"
  "docroot/libraries/c3/.github"
  "docroot/libraries/c3/data"
  "docroot/libraries/c3/design"
  "docroot/libraries/c3/docs"
  "docroot/libraries/c3/extensions"
  "docroot/libraries/c3/htdocs"
  "docroot/libraries/c3/spec"
  "docroot/libraries/c3/src"
)
counter=0
echo "Deleting unneeded directories inside docroot/libraries/c3"
for directory in "${directories[@]}"
  do
    if [ -d $directory ]; then
      echo "Deleting $directory"
      rm -rf $directory
      counter=$((counter+1))
    fi
  done
echo "$counter folders were deleted"
declare -a files=(
  "docroot/libraries/c3/CONTRIBUTING.md"
  "docroot/libraries/c3/README.md"
  "docroot/libraries/c3/LICENSE"
  "docroot/libraries/c3/package.json"
  "docroot/libraries/c3/.bmp.yml"
  "docroot/libraries/c3/.editorconfig"
  "docroot/libraries/c3/.gitignore"
  "docroot/libraries/c3/.jshintrc"
  "docroot/libraries/c3/.prettierrc.json"
  "docroot/libraries/c3/.travis.yml"
  "docroot/libraries/c3/bower.json"
  "docroot/libraries/c3/codecov.yml"
  "docroot/libraries/c3/component.json"
  "docroot/libraries/c3/config.rb"
  "docroot/libraries/c3/Gemfile"
  "docroot/libraries/c3/Gemfile.lock"
  "docroot/libraries/c3/karma.conf.js"
  "docroot/libraries/c3/MAINTAINANCE.md"
  "docroot/libraries/c3/rollup.config.js"
  "docroot/libraries/c3/tsconfig.json"
  "docroot/libraries/c3/yarn.lock"
)
counter=0
echo "Deleting unneeded files inside docroot/libraries/c3"
for file in "${files[@]}"
  do
    if [[ -f $file ]]; then
      echo "Deleting $file"
      rm $file
      counter=$((counter+1))
    fi
  done
echo "$counter files were deleted"
