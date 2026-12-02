#!/bin/sh
set -eu

cd /var/www/html

echo "=== NORTHBYTE AP04: INICIALIZACION ==="

# Comprobar si el modulo ya esta instalado
if php -r '
require "config/config.inc.php";
exit(Module::isInstalled("northbytesentiment") ? 0 : 1);
'; then
    echo "Northbyte Sentiment ya esta instalado."
else
    echo "Instalando Northbyte Sentiment..."
    php bin/console prestashop:module install northbytesentiment
fi

# Verificar activacion y hooks
php -r '
require "config/config.inc.php";

$m = Module::getInstanceByName("northbytesentiment");

if (!$m) {
    exit("ERROR: Modulo no encontrado\n");
}

if (!$m->active && !$m->enable()) {
    exit("ERROR: No se ha podido activar\n");
}

$hooks = [
    "actionAjaxDieProductCommentsPostCommentModuleFrontControllerdisplayBefore",
    "actionObjectProductCommentValidateAfter",
    "displayFooterProduct"
];

foreach ($hooks as $hook) {
    if (!$m->isRegisteredInHook($hook) && !$m->registerHook($hook)) {
        exit("ERROR al registrar: $hook\n");
    }
}

echo "NORTHBYTE INSTALADO, ACTIVADO Y HOOKS OK\n";
'


echo "=== NORTHBYTE: PERMISOS DE CACHE ==="

mkdir -p /var/www/html/var/cache

chown -R www-data:www-data /var/www/html/var/cache

chmod -R u+rwX,g+rwX /var/www/html/var/cache

echo "CACHE PREPARADA PARA APACHE"
