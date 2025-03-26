#!/usr/bin/env sh

# PLEASE DO NOT MODIFY THIS VARIABLES
FREENETIS_PREFIX="FREENETIS_"
FREENETIS_CONFIG="config.php"
FREENETIS_CONFIG_SAMPLE="config-sample.php"
FREENETIS_CONFIG_VAR="config"
FREENETIS_PHP_PREFIX="FREENETIS_PHP_"
FREENETIS_HTACCESS=".htaccess"
FREENETIS_HTACCESS_SAMPLE=".htaccess-sample"

# find only variables which start with our prefix
for line in `printenv | grep "^"$FREENETIS_PREFIX`;
do
    # config file does not exist, create empty from sample config
    if [ ! -f $FREENETIS_CONFIG ];
    then
    	echo >&2 "Config file $FREENETIS_CONFIG does not exist, create empty from sample config $FREENETIS_CONFIG_SAMPLE"
        cp $FREENETIS_CONFIG_SAMPLE $FREENETIS_CONFIG
    fi

    var=$(echo $line | awk -F "=" '{print $1}')
    value=$(echo $line | sed 's/'$var'=//' | sed "s/'/\\\\\\\\'/g")
    
    # convert env variable to config key (eg. FREENETIS_DB_HOST => $config['db_host'])
    key="\$$FREENETIS_CONFIG_VAR\['"$(echo $var | sed 's/'$FREENETIS_PREFIX'//' | tr '[:upper:]' '[:lower:]')"'\]"

    # config key is valid
    if grep -q $key $FREENETIS_CONFIG;
    then
    	echo >&2 "Valid variable $var, value: $value"
    	# write config key to config file
	    sed -i "s/$key = '.*';/$key = '"${value}"';/" $FREENETIS_CONFIG
	fi
done

# create htaccess file only if environment contains at least one php variable which start with our prefix
if [ ! -z "`printenv | grep \"^$FREENETIS_PHP_PREFIX\"`" ];
then
	echo >&2 "Create file $FREENETIS_HTACCESS from file $FREENETIS_HTACCESS_SAMPLE"
	grep -v "php_value" $FREENETIS_HTACCESS_SAMPLE > $FREENETIS_HTACCESS
fi

# find only PHP variables which start with our prefix
for line in `printenv | grep "^"$FREENETIS_PHP_PREFIX`;
do
    var=$(echo $line | awk -F "=" '{print $1}')
    value=$(echo $line | sed 's/'$var'=//' | sed "s/'/\\\\\\\\'/g")
    
    # convert env variable to config key (eg. PHP_MAX_EXECUTION_TIME => max_execution_time)
    key=$(echo $var | sed 's/'$FREENETIS_PHP_PREFIX'//' | tr '[:upper:]' '[:lower:]')
    
    echo >&2 "Add custom PHP option $key with value $value to $FREENETIS_HTACCESS"
    echo "php_value $key $value" >> "$FREENETIS_HTACCESS"
done

exec "$@"
