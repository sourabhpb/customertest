#!/usr/bin/env bash
 set -eu
 declare -a directories=(
   "docroot/libraries/chart.js/auto"
   "docroot/libraries/chart.js/helpers"
   "docroot/libraries/chart.js/types"
   "docroot/libraries/chart.js/dist/chunks"
   "docroot/libraries/chart.js/dist/docs"
   "docroot/libraries/chart.js/dist/controllers"
   "docroot/libraries/chart.js/dist/core"
   "docroot/libraries/chart.js/dist/elements"
   "docroot/libraries/chart.js/dist/helpers"
   "docroot/libraries/chart.js/dist/platform"
   "docroot/libraries/chart.js/dist/plugins"
   "docroot/libraries/chart.js/dist/scales"
   "docroot/libraries/chart.js/dist/types"
 )
 counter=0
 echo "Deleting unneeded directories inside docroot/libraries/chart.js"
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
   "docroot/libraries/chart.js/README.md"
   "docroot/libraries/chart.js/LICENSE.md"
   "docroot/libraries/chart.js/package.json"
   "docroot/libraries/chart.js/dist/helpers.esm.js"
   "docroot/libraries/chart.js/dist/helpers.mjs"
   "docroot/libraries/chart.js/dist/chart.mjs"
   "docroot/libraries/chart.js/dist/chart.esm.js"
   "docroot/libraries/chart.js/dist/chart.cjs"
   "docroot/libraries/chart.js/dist/chart.cjs.map"
   "docroot/libraries/chart.js/dist/helpers.js"
   "docroot/libraries/chart.js/dist/helpers.js.map"
   "docroot/libraries/chart.js/dist/helpers.cjs"
   "docroot/libraries/chart.js/dist/helpers.cjs.map"
   "docroot/libraries/chart.js/dist/index.d.ts"
   "docroot/libraries/chart.js/dist/index.umd.d.ts"
   "docroot/libraries/chart.js/dist/types.d.ts"
   "docroot/libraries/chartjs-adapter-date-fns/README.md"
   "docroot/libraries/chartjs-adapter-date-fns/LICENSE.md"
   "docroot/libraries/chartjs-adapter-date-fns/package.json"
   "docroot/libraries/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.esm.js"
 )
 counter=0
 echo "Deleting unneeded files inside docroot/libraries/chartjs"
 for file in "${files[@]}"
   do
     if [[ -f $file ]]; then
       echo "Deleting $file"
       rm $file
       counter=$((counter+1))
     fi
   done
 echo "$counter files were deleted"
