#!/usr/bin/env bash

# PLEASE DO NOT MODIFY THIS VARIABLES
PREFIX="FREENETIS_"
CONFIG="config.php"
CONFIG_SAMPLE="config-sample.php"
CONFIG_VAR="config"

# find only variables which start with our prefix
for line in `printenv | grep "^"$PREFIX`;
do
    # config file does not exist, create empty from sample config
    if [ ! -f $CONFIG ];
    then
        cp $CONFIG_SAMPLE $CONFIG
    fi

    var=$(echo $line | awk -F "=" '{print $1}')
    value=$(echo $line | sed 's/'$var'=//' | sed "s/'/\\\\\\\\'/g")
    
    # convert env variable to config key (eg. FREENETIS_DB_HOST => $config['db_host'])
    key="\$$CONFIG_VAR\['"$(echo $var | sed 's/'$PREFIX'//' | tr '[:upper:]' '[:lower:]')"'\]"

    # config key is invalid
    if ! grep -q $key $CONFIG;
    then
        echo >&2 "Invalid variable $var, exiting."
        rm $CONFIG
        exit 1
    fi

    # write config key to config file
    sed -i "s/$key = '.*';/$key = '"${value}"';/" $CONFIG
done

exec "$@"