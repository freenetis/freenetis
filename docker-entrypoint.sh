#!/usr/bin/env bash

# PLEASE DO NOT MODIFY THIS VARIABLES
FREENETIS_PREFIX="FREENETIS_"
FREENETIS_CONFIG="config.php"
FREENETIS_CONFIG_SAMPLE="config-sample.php"
FREENETIS_CONFIG_VAR="config"
FREENETIS_PHP_PREFIX="php_"
FREENETIS_HTACCESS=".htaccess"
FREENETIS_HTACCESS_SAMPLE=".htaccess-sample"

# check if config file exists
config_exists=`test -f "$FREENETIS_CONFIG" && echo 1 || echo 0`

# check if htaccess file exists
htaccess_exists=`test -f "$FREENETIS_HTACCESS" && echo 1 || echo 0`

# create htaccess file if not exists
if [ $htaccess_exists -eq 0 ];
then
	echo "Creating $FREENETIS_HTACCESS"
	grep -v "php_value" $FREENETIS_HTACCESS_SAMPLE > $FREENETIS_HTACCESS
fi

echo "Updating composer packages"
composer update -d application/vendors/

ip_address=$(hostname -I)
echo "IP address: $ip_address"

echo "RemoteIPHeader X-Real-IP" > /etc/apache2/conf-enabled/remoteip.conf
echo "RemoteIPInternalProxy ${ip_address%.*}.0/24" >> /etc/apache2/conf-enabled/remoteip.conf

# convert env variables to keys (eg. FREENETIS_DB_HOST => db_host
vars=$(printenv | grep "^"$FREENETIS_PREFIX | sed 's/'$FREENETIS_PREFIX'//')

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

	# key belongs to config and config file not exists
	if grep -q $config_key $FREENETIS_CONFIG_SAMPLE && [ $config_exists -eq 0 ];
	then
		# create config file if not exists
		if [ ! -f "$FREENETIS_CONFIG" ];
		then
			echo "Creating $FREENETIS_CONFIG"
			grep -v "$FREENETIS_CONFIG_VAR" $FREENETIS_CONFIG_SAMPLE | sed '/^[[:space:]]*$/d' > $FREENETIS_CONFIG
		fi

		# write config key to config file
		echo >&2 "Add config key $key with value: $value"
		echo "" >> $FREENETIS_CONFIG
		echo "${config_key//\\/} = ${config_value};" >> $FREENETIS_CONFIG

	# key is php value and htaccess file not exists
	elif [[ $php_key && $htaccess_exists -eq 0 ]];
	then
		# write php key to file .htaccess
		echo >&2 "Add custom PHP option $php_key with value: $value"
		echo "php_value $php_key $value" >> "$FREENETIS_HTACCESS"
	fi
done

exec "$@"
