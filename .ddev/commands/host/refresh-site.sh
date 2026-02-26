#!/bin/bash

## Description: This will refresh a subsite
## Usage: refresh-site
## Example: "ddev refresh-site"

# Define the ANSI escape code for green and red
green='\033[0;32m'
red='\033[0;31m'
# Reset the color
reset='\033[0m'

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

# Ask if the user wants to refresh site-aliases first.
echo -e "${green}Do  you want to get the latest aliases? (Y/N): ${reset}"
read input

# If the answer is yes, refresh the aliases otherwise do nothing and continue.
if [[ $input = 'Y' || $input = 'y' || $input = 'Yes' || $input = 'yes' ]]; then
  echo -e "${green}Getting the latest aliases 🚜 🚜 🚜 🚜${reset}"

  # Get latest aliases
  yes "" | ddev drush sa-generate > /dev/null 2>&1 &

  pid=$! # Process Id of the previous running command

  show_spinner $pid

  if wait $pid; then
    echo -e "\nDone 👍"
    echo -e "\n${green}Aliases have been updated 🕺 🕺 🕺${reset}"
  else
    echo -e "\n${red}Updating aliases operation failed 😞${reset}"
  fi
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

local_env=ddev

# Filter the aliases based on the selected environment
local_filtered_aliases=$(echo "$aliases" | grep -o "@[^ ]*\.$local_env")

# Check if there are any aliases for the selected environment
if [[ -z $local_filtered_aliases ]]; then
  echo -e "\n${red}No aliases found for the $local_env environment.${reset}"
  exit 1
fi

# Convert filtered aliases into an array
IFS=$'\n' read -rd '' -a options <<<"$local_filtered_aliases"

# Ask the user to select an alias
echo -e "\n${green}Please select an alias you want to refresh:${reset} \n"

# Display the options
for i in "${!options[@]}"; do
  echo "$((i+1))) ${options[$i]}"
done

# Read the user input
printf "\n${green}Enter the alias (number or value): ${reset}"
read input

# If the input is a number, use it as an index
if [[ $input =~ ^[0-9]+$ ]]; then
  local_alias=${options[$((input-1))]}
# Otherwise, use it as a value
else
  local_alias=$input
fi

# Check if the selected alias is valid
valid=false
for option in "${options[@]}"; do
  if [[ $local_alias == $option ]]; then
    valid=true
    break
  fi
done

if $valid; then
  echo -e "\n${green}You have selected the $local_alias alias.${reset}"
else
  echo -e "\n${red}Invalid selection. Please try again.${reset}"
fi

# Importing database
echo -e "${green}\nImporting the latest database dump from $alias 🚜 🚜 🚜 🚜${reset}"

# Getting the latest dump and importing
yes "" | ddev drush sql-sync $alias $local_alias > /dev/null 2>&1 &

pid=$! # Process Id of the previous running command

show_spinner $pid

if wait $pid; then
  echo -e "\nDone 👍"
  echo -e "\n${green}Database has been imported 🕺 🕺 🕺${reset}"
else
  echo -e "\n${red}Database import failed 😞"
  echo -e "Error message:\n $(ddev drush sql-sync $alias $local_alias 2>&1)"
  echo -e "${reset}"
  exit
fi

# Sanitizing the database only if the environment is production
if [[ $env == "01live" ]]; then
  echo -e "${green}\nSanitizing the database 🚜 🚜 🚜 🚜${reset}"
  ddev drush -y $local_alias sql:sanitize --ignored-roles=administrator

  if [ $? -eq 0 ]; then
    echo -e "\n${green}Database sanitized successfully 🕺 🕺 🕺${reset}"
  else
    echo -e "\n${red}Database sanitization failed 😞${reset}"
    exit 1
  fi
fi

# Syncing files
echo -e "${green}\nSyncing the files from $alias 🚜 🚜 🚜 🚜${reset}"

# Getting the latest dump and importing
ddev drush -y rsync ${alias}:%files $local_alias:%files > /dev/null 2>&1 &

pid=$! # Process Id of the previous running command

show_spinner $pid

if wait $pid; then
  echo -e "\nDone 👍"
  echo -e "\n${green}Files have been synced 🕺 🕺 🕺${reset}"
else
  echo -e "\n${red}Files syncing failed 😞"
  echo -e "Error message:\n $(ddev drush -y rsync ${alias}:%files $local_alias:%files 2>&1)"
  echo -e "${reset}"
  exit
fi

# Flushing cache
echo -e "\n${green}Flushing cache 🚜 🚜 🚜 🚜${reset}"
ddev drush $local_alias cr
echo -e "\nDone 👍"

# Running database updates
echo -e "\n${green}Running database updates 🚜 🚜 🚜 🚜${reset}"
ddev drush -y $local_alias updb
echo -e "\nDone 👍"

# Flushing cache
echo -e "\n${green}Flushing cache 🚜 🚜 🚜 🚜${reset}"
ddev drush $local_alias cr
echo -e "\nDone 👍"

# Read the user input
printf "\n${green}Is this is a site studio site? (Y/N): ${reset}"
read choice

# Convert the input to uppercase for case-insensitivity
choice=$(echo "$choice" | tr '[:lower:]' '[:upper:]')

if [ "$choice" == "Y" ]; then
  # Run maintenance commands
  echo -e "\n${green}Running cohesion import 🚜 🚜 🚜 🚜${reset}"
  ddev drush $local_alias cohesion:import
  echo -e "\nDone 👍"

  echo -e "\n${green}Running cohesion rebuild 🚜 🚜 🚜 🚜${reset}"
  ddev drush -y $local_alias cohesion:rebuild
  echo -e "\nDone 👍"

  # Flushing cache
  echo -e "\n${green}Flushing cache 🚜 🚜 🚜 🚜${reset}"
  ddev drush $local_alias cr
  echo -e "\nDone 👍"
fi

site_name=${local_alias//@/}
echo -e "\n${green}The site is refreshed and available at https://$site_name.site 🕺 🕺 🕺\n${reset}"
