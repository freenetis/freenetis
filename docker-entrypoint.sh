#!/usr/bin/env bash

# PLEASE DO NOT MODIFY THIS VARIABLES
FREENETIS_PREFIX="FREENETIS_"
FREENETIS_CONFIG="config.php"
FREENETIS_CONFIG_SAMPLE="config-sample.php"
FREENETIS_CONFIG_VAR="config"
FREENETIS_PHP_PREFIX="php_"
FREENETIS_HTACCESS=".htaccess"
FREENETIS_HTACCESS_SAMPLE=".htaccess-sample"

echo "Updating composer packages"
composer update -d application/vendors/

ip_address=$(hostname -I)
echo "IP address: $ip_address"

echo "RemoteIPHeader X-Real-IP" > /etc/apache2/conf-enabled/remoteip.conf
echo "RemoteIPInternalProxy ${ip_address%.*}.0/24" >> /etc/apache2/conf-enabled/remoteip.conf

# convert env variables to keys (eg. FREENETIS_DB_HOST => db_host
vars=$(printenv | grep "^"$FREENETIS_PREFIX | sed 's/'$FREENETIS_PREFIX'//')

# create htaccess file only if environment contains at least one php variable which start with our prefix
if [ ! -z "`echo "$vars" | tr '[:upper:]' '[:lower:]' | grep "^"$FREENETIS_PHP_PREFIX`" ];
then
	grep -v "php_value" $FREENETIS_HTACCESS_SAMPLE > $FREENETIS_HTACCESS
fi

echo "$vars" | while read var;
do
	key=$(echo $var | awk -F "=" '{print $1}')
	value=$(echo $var | sed 's/'$key'=//')

	# convert key to lowercase
	key=$(echo $key | tr '[:upper:]' '[:lower:]')

	# convert key to config key (eg. db_host => $config['db_host'])
	config_key="\$$FREENETIS_CONFIG_VAR\['$key'\]"

	# convert key to php key (eg. php_post_max_size => post_max_size)
	php_key=$(echo $key | grep '^'$FREENETIS_PHP_PREFIX | sed 's/^'$FREENETIS_PHP_PREFIX'//')

	# detect variable type and set config value
	case $(echo $value | tr '[:upper:]' '[:lower:]') in
		# boolean
		"true"|"false")
			config_value=$(echo $value | tr '[:lower:]' '[:upper:]')
			;;
		# path
		*"/"*)
			config_value="'$(echo $value | sed 's/\//\\\//g')'"
			;;
		# string
		("" | *[!0123456789]*)
			config_value="'$value'"
			;;
		# integer
		*)
			config_value=$value
			;;
	esac

	# key belongs to config
	if grep -q $config_key $FREENETIS_CONFIG_SAMPLE;
	then
		# config file does not exist, create empty from sample config
	    if [ ! -f $FREENETIS_CONFIG ];
	    then
	        cp $FREENETIS_CONFIG_SAMPLE $FREENETIS_CONFIG
	    fi
		# write config key to config file
		echo >&2 "Add config key $key with value: $value"
		sed -i "s/$config_key = .*;/$config_key = ${config_value};/" $FREENETIS_CONFIG

	# key is php value
	elif [[ $php_key ]];
	then
		# write php key to file .htaccess
		echo >&2 "Add custom PHP option $php_key with value: $value"
		echo "php_value $php_key $value" >> "$FREENETIS_HTACCESS"
	fi
done

exec "$@"
