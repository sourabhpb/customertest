#!/bin/bash

## Description: This will add a subsite
## Usage: add-site <sitename>
## Example: "ddev add-site subsite1"

# Check if the required parameter is provided
if [ -z "$1" ]; then
  echo "Error: You must provide a name for the site you want to add"
  echo "Usage: ddev add-site <sitename>"
  exit 1
fi

# Parameters
sitename=$1

# Define the ANSI escape code for green and red
green='\033[0;32m'
red='\033[0;31m'
# Reset the color
reset='\033[0m'

## Check if the sitename already exists or not
if [ -d "docroot/sites/${sitename}.ddev" ]; then
  echo -e "${red}\nSite name already exists, either assign a different site name or to refresh site use 'ddev refresh-site'.${reset}\n"
  exit
fi

# Function to display a spinner animation
function show_spinner() {
  local pid=$1
  local spin='-\|/'

  while kill -0 $pid 2>/dev/null; do
    printf "\r${spin:0:1}"
    spin=${spin:1}${spin:0:1}
    sleep .1
  done

  printf "\r \r" # Clear the spinner
}

echo -e "${green}Getting the latest aliases 🚜 🚜 🚜 🚜${reset}"

#Get latest aliases
yes "" | ddev drush sa-generate > /dev/null 2>&1 &

pid=$! # Process Id of the previous running command

show_spinner $pid

if wait $pid; then
  echo -e "\nDone 👍"
  echo -e "\n${green}Aliases have been updated 🕺 🕺 🕺${reset}"
else
  echo -e "\n${red}Updating aliases operation failed 😞${reset}"
fi

# Define the environments
options=("01live" "01dev" "01test")

# Prompt the user to select an environment
echo -e "\n${green}Please select an environment in the below list:${reset} \n"

# Display the options
for i in "${!options[@]}"; do
  echo "$((i+1))) ${options[$i]}"
done

# Read the user input
printf "\n${green}Enter the env (number or value): ${reset}"
read input

# If the input is a number, use it as an index
if [[ $input =~ ^[0-9]+$ ]]; then
  env=${options[$((input-1))]}
# Otherwise, use it as a value
else
  env=$input
fi

# Check if the selected environment is valid
valid=false
for option in "${options[@]}"; do
  if [[ $env == $option ]]; then
    valid=true
    break
  fi
done

if $valid; then
  echo -e "\n${green}You have selected the $env environment.${reset}"
else
  echo -e "${red}Invalid selection. Please try again.${reset}"
fi

# Get the aliases
aliases=$(ddev drush sa)

# Filter the aliases based on the selected environment
filtered_aliases=$(echo "$aliases" | grep -o "@[^ ]*\.$env")

# Check if there are any aliases for the selected environment
if [[ -z $filtered_aliases ]]; then
  echo -e "\n${red}No aliases found for the $env environment.${reset}"
  exit 1
fi

# Convert filtered aliases into an array
IFS=$'\n' read -rd '' -a options <<<"$filtered_aliases"

# Ask the user to select an alias
echo -e "\n${green}Please select an alias in the below list:${reset} \n"

# Display the options
for i in "${!options[@]}"; do
  echo "$((i+1))) ${options[$i]}"
done

# Read the user input
printf "\n${green}Enter the alias (number or value): ${reset}"
read input

# If the input is a number, use it as an index
if [[ $input =~ ^[0-9]+$ ]]; then
  alias=${options[$((input-1))]}
# Otherwise, use it as a value
else
  alias=$input
fi

# Check if the selected alias is valid
valid=false
for option in "${options[@]}"; do
  if [[ $alias == $option ]]; then
    valid=true
    break
  fi
done

if $valid; then
  echo -e "\n${green}You have selected the $alias alias.${reset}"
else
  echo -e "\n${red}Invalid selection. Please try again.${reset}"
fi

# Creating required config files
echo -e "\n${green}Creating multisite config file and sites.ddev.php.${reset}"
ddev multisite-init

if [ -d "docroot/sites/sites.ddev,php" ]; then
  echo -e "\nDone 👍"
fi

# Creating subsite directory
echo -e "\n${green}Creating a directory for subsite.${reset}"
mkdir "docroot/sites/$sitename.ddev"
mkdir "docroot/sites/$sitename.ddev/files"

if [ -d "docroot/sites/$sitename.ddev" ]; then
  echo -e "\nDone 👍"
fi

# Creating database
echo -e "\n${green}Creating database for subsite.${reset}"
dbname=${sitename//[^a-zA-Z0-9]/_}
ddev mysql -uroot -proot -hdb -e "CREATE DATABASE IF NOT EXISTS ${dbname}_ddev; GRANT ALL ON ${dbname}_ddev.* TO 'db'@'%';"
echo -e "\nDone 👍"

echo -e "\n${green}Adding database settings for subsite.${reset}"
cp "docroot/sites/example.settings.ddev.php" "docroot/sites/$sitename.ddev/settings.php"
echo "\$databases['default']['default']['database'] = '${dbname}_ddev';" >> "docroot/sites/$sitename.ddev/settings.php"
echo -e "\nDone 👍"

# Adding hostname configuration for subsite
echo -e "\n${green}Adding hostname configuration for subsite.${reset}"
echo "  - ${sitename}" >> ".ddev/config.multisite.yaml"
echo -e "\nDone 👍"

# Pointing the hostname to subdirectory
echo -e "\n${green}Pointing the hostname to subdirectory.${reset}"
echo "\$sites['${sitename}.ddev.site'] = '$sitename.ddev';" >> "docroot/sites/sites.ddev.php"
echo -e "\nDone 👍"

# Creating alias for subsite
echo -e "\n${green}Creating alias for subsite.${reset}"
if [ ! -f "drush/sites/$sitename.site.yml" ]; then
  touch "drush/sites/$sitename.site.yml"
fi
echo "ddev:" >> "drush/sites/$sitename.site.yml"
echo "  root: /var/www/html/docroot" >> "drush/sites/$sitename.site.yml"
echo "  uri: https://$sitename.ddev.site" >> "drush/sites/$sitename.site.yml"
echo -e "\nDone 👍"

# Stop & Restarting ddev
echo -e "\n${green}Stopping DDEV.${reset}"
ddev stop

echo -e "\n${green}Starting DDEV.${reset}"
ddev start > /dev/null 2>&1 &

pid=$! # Process Id of the previous running command

show_spinner $pid

if wait $pid; then
  echo -e "\nDone 👍"
else
  echo -e "\n${red}DDEV restart failed 😞"
  echo -e "Error message:\n $(ddev start  2>&1)"
  echo -e "${reset}"
  exit
fi

ddev auth ssh

# Importing database
echo -e "${green}\nImporting the latest database dump from $alias 🚜 🚜 🚜 🚜${reset}"

#Getting the latest dump and importing
yes "" | ddev drush sql-sync $alias @${sitename}.ddev > /dev/null 2>&1 &

pid=$! # Process Id of the previous running command

show_spinner $pid

if wait $pid; then
  echo -e "\nDone 👍"
  echo -e "\n${green}Database has been imported 🕺 🕺 🕺${reset}"
else
  echo -e "\n${red}Database import failed 😞"
  echo -e "Error message:\n $(ddev drush sql-sync $alias @${sitename}.ddev 2>&1)"
  echo -e "${reset}"
  exit
fi

# Sanitizing the database only if the environment is production
if [[ $env == "01live" ]]; then
  echo -e "${green}\nSanitizing the database 🚜 🚜 🚜 🚜${reset}"
  ddev drush -y @${sitename}.ddev sql:sanitize --ignored-roles=administrator
fi

# Syncing files
echo -e "${green}\nSyncing the files from $alias 🚜 🚜 🚜 🚜${reset}"

#Getting the latest files
ddev drush -y rsync ${alias}:%files @${sitename}.ddev:%files > /dev/null 2>&1 &

pid=$! # Process Id of the previous running command

show_spinner $pid

if wait $pid; then
  echo -e "\nDone 👍"
  echo -e "\n${green}Files have been synced 🕺 🕺 🕺${reset}"
else
  echo -e "\n${red}Files syncing failed 😞"
  echo -e "Error message:\n $(ddev drush -y rsync ${alias}:%files @${sitename}.ddev:%files 2>&1)"
  echo -e "${reset}"
  exit
fi

# Flushing cache
echo -e "\n${green}Flushing cache 🚜 🚜 🚜 🚜${reset}"
ddev drush @${sitename}.ddev cr
echo -e "\nDone 👍"

# Running database updates
echo -e "\n${green}Running database updates 🚜 🚜 🚜 🚜${reset}"
ddev drush -y @${sitename}.ddev updb
echo -e "\nDone 👍"

# Flushing cache
echo -e "\n${green}Flushing cache 🚜 🚜 🚜 🚜${reset}"
ddev drush @${sitename}.ddev cr
echo -e "\nDone 👍"

# Read the user input
printf "\n${green}Is this is a site studio site? (Y/N): ${reset}"
read choice

# Convert the input to uppercase for case-insensitivity
choice=$(echo "$choice" | tr '[:lower:]' '[:upper:]')

if [ "$choice" == "Y" ]; then
  # Run maintenance commands
  echo -e "\n${green}Running cohesion import 🚜 🚜 🚜 🚜${reset}"
  ddev drush @${sitename}.ddev cohesion:import
  echo -e "\nDone 👍"

  echo -e "\n${green}Running cohesion rebuild 🚜 🚜 🚜 🚜${reset}"
  ddev drush -y @${sitename}.ddev cohesion:rebuild
  echo -e "\nDone 👍"

  # Flushing cache
  echo -e "\n${green}Flushing cache 🚜 🚜 🚜 🚜${reset}"
  ddev drush @${sitename}.ddev cr
  echo -e "\nDone 👍"
fi

echo -e "\n${green}The site is ready and available at https://$sitename.ddev.site 🕺 🕺 🕺${reset}\n"
