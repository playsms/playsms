#!/bin/sh

PATHSRC=$(pwd)

echo
echo "Getting composer from https://getcomposer.org"
echo
echo "Please wait while this script downloading composer"
echo

rm -f ./composer ./composer.phar

php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php -r "if (hash_file('sha384', 'composer-setup.php') === 'c8c37e2f8c0204c6b378c28a7894181507c6fd0d4b2d84eea3afa2c0d53b5da2443a7b202cc6134ae01e73d1a32b93a4') { echo 'Installer verified'.PHP_EOL; } else { echo 'Installer corrupt'.PHP_EOL; unlink('composer-setup.php'); exit(1); }"
php composer-setup.php
php -r "unlink('composer-setup.php');"

if [ -e "./composer.phar" ]; then
	ln -s ./composer.phar ./composer >/dev/null 2>&1
	chmod +x ./composer.phar >/dev/null 2>&1
fi

echo "Composer has been installed"
echo
echo "Please wait while composer getting and updating required packages"
echo

if [ -x "./composer.phar" ]; then
	cd "$PATHSRC"
	./composer.phar update
	exit $?
else
	echo "ERROR: unable to get composer from https://getcomposer.org"
	exit 1
fi
