rm -rf var/view_preprocessed/*
rm -rf generated/code/* generated/metadata/*
rm -rf pub/static/frontend/*
rm -rf var/cache/* var/page_cache/*
rm -rf pub/static/_requirejs
php -d memory_limit=2G bin/magento setup:static-content:deploy -f de_DE en_US
php bin/magento cache:flush