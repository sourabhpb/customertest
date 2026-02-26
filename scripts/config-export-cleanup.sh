#!/bin/bash
#
# config-export-cleanup
#
# Remove files exported to filesystem that should be config ignored.
# Remove environment blacklisted modules from core.extension.yml files.
#
# Usage: config-export-cleanup.sh

# Exit immediately on error.
set -e

# function to parse yml files
function parse_yaml {
   local prefix=$2
   local s='[[:space:]]*' w='[a-zA-Z0-9_]*' fs=$(echo @|tr @ '\034')
   sed -ne "s|^\($s\):|\1|" \
        -e "s|^\($s\)\($w\)$s:$s[\"']\(.*\)[\"']$s\$|\1$fs\2$fs\3|p" \
        -e "s|^\($s\)\($w\)$s:$s\(.*\)$s\$|\1$fs\2$fs\3|p"  $1 |
   awk -F$fs '{
      indent = length($1)/2;
      vname[indent] = $2;
      for (i in vname) {if (i > indent) {delete vname[i]}}
      if (length($3) > 0) {
         vn=""; for (i=0; i<indent; i++) {vn=(vn)(vname[i])("_")}
         printf("%s%s%s=\"%s\"\n", "'$prefix'",vn, $2, $3);
      }
   }'
}

# config dir
CONFIG_DIR="../config"

# validate current directory
if [ ! \( -d $CONFIG_DIR \) ]; then
    echo "?Must be run from scripts dir."
    exit 1
fi

# default config
DEFAULT_DIR="$CONFIG_DIR/default"

# split config directories
SPLIT_DIRS=(
    "$CONFIG_DIR/envs"
    "$CONFIG_DIR/profiles"
)

# environment split files
ENV_SPLIT=(
    "$DEFAULT_DIR/config_split.config_split.local.yml"
    "$DEFAULT_DIR/config_split.config_split.dev.yml"
    "$DEFAULT_DIR/config_split.config_split.stage.yml"
    "$DEFAULT_DIR/config_split.config_split.prod.yml"
)

#########################
# CONFIG_IGNORE CLEANUP
#########################

echo "Cleaning up for config ignore settings..."

# get all config_ignore files from split dirs
IGNORE_FILES=()
for dir in ${SPLIT_DIRS[@]}; do
    IGNORE_FILES+=( `find $dir/* -maxdepth 1 -name 'config_ignore.settings.yml'` )
done

# get all ignored config from ignore files
allIgnores=()
for file in ${IGNORE_FILES[@]}; do
  allIgnores+=( `cat $file | grep '^  -' | grep -v ':' | cut -d '-' -f2 | sed "s/'/ /g" | awk '{$1=$1};1'` )
done

# remove any duplicate ignores
ignores=`printf "%s\n" "${allIgnores[@]}" | sort -u`

# for each split dir remove the ignored files found
# these files should not be exported to version control
# they are ignored from config
for dir in ${SPLIT_DIRS[@]}; do
    for i in ${ignores[@]}; do
        rm -f $dir/*/$i.yml
    done
done

#########################
# ENV BLACKLIST CLEANUP
#########################

echo "Cleaning up for blacklisted modules..."

# get all blacklisted modules
allBlacklist=()
for env in ${ENV_SPLIT[@]}; do
    parse=`parse_yaml $env | grep 'module_' | cut -d '=' -f1 | cut -d '_' -f2-`
    allBlacklist+=( $parse )
done

# unique blacklisted modules
blacklist=`printf "%s\n" "${allBlacklist[@]}" | sort -u`

# get core.extension files
pattern="core.extension.yml"
coreFiles=( `find $DEFAULT_DIR/* -maxdepth 1 -name $pattern` )
for dir in ${SPLIT_DIRS[@]}; do
    coreFiles+=( `find $dir/* -maxdepth 1 -name $pattern` )
done

# remove blacklist modules from core.extension files
# blacklist modules should only be enabled in their respective environments
for file in ${coreFiles[@]}; do
    sedscript=$(for i in ${blacklist[@]}; do echo "/$i/d"; done)
    sed -i "" "$sedscript" $file
done

# keep default core.extension in sync with sps
cp $CONFIG_DIR/profiles/sps/core.extension.yml $DEFAULT_DIR

# ignore changes to the system.site file
git checkout $DEFAULT_DIR/system.site.yml &> /dev/null

echo "Done!"