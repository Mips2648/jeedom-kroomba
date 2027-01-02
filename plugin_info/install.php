<?php

/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */

require_once __DIR__ . '/../../../core/php/core.inc.php';

function InstallComposerDependencies() {
    $pluginId = basename(realpath(__DIR__ . '/..'));
    log::add($pluginId, 'info', 'Install composer dependencies');
    log::remove("{$pluginId}_composer");
    $script = escapeshellarg(__DIR__ . '/../resources/install_composer.sh');
    $log = escapeshellarg(log::getPathToLog("{$pluginId}_composer"));
    exec(system::getCmdSudo() . '/bin/bash ' . $script . ' >> ' . $log . ' 2>&1');
}

function kroomba_post_plugin_install() {
    InstallComposerDependencies();
}

function kroomba_install() {
    $pluginId = basename(realpath(__DIR__ . '/..'));

    if (!class_exists($pluginId)) {
        InstallComposerDependencies();
    }

    config::save('api', config::genKey(), $pluginId);
    config::save("api::{$pluginId}::mode", 'localhost');
    config::save("api::{$pluginId}::restricted", 1);
}

function kroomba_update() {
    $pluginId = basename(realpath(__DIR__ . '/..'));

    if (!class_exists($pluginId)) {
        $command = 'sudo bash ' . realpath(__DIR__ . '/../resources/install_composer.sh');
        message::add($pluginId, __('Échec de l\'installation des dépendances composer, consultez le log', __FILE__) . ' ' . $pluginId . '_composer. ' . __('Pour relancer l\'installation, désactivez puis réactivez le plugin, ou exécutez en SSH :', __FILE__) . ' ' . $command);
        return;
    }

    config::remove('socketport', $pluginId);

    config::save('api', config::genKey(), $pluginId);
    config::save("api::{$pluginId}::mode", 'localhost');
    config::save("api::{$pluginId}::restricted", 1);
    config::save('topic_prefix', null, $pluginId);

    unlink(__DIR__ . '/packages.json');

    $dependencyInfo = kroomba::dependancy_info();
    if (!isset($dependencyInfo['state'])) {
        message::add($pluginId, __('Veuilez vérifier les dépendances', __FILE__));
    } elseif ($dependencyInfo['state'] == 'nok') {
        try {
            $plugin = plugin::byId($pluginId);
            $plugin->dependancy_install();
        } catch (\Throwable $th) {
            message::add($pluginId, __('Cette mise à jour nécessite de réinstaller les dépendances même si elles sont marquées comme OK', __FILE__));
        }
    }
}

function kroomba_remove() {
    $pluginId = basename(realpath(__DIR__ . '/..'));
    config::remove('api', $pluginId);
    config::remove("api::{$pluginId}::mode");
    config::remove("api::{$pluginId}::restricted");

    if (class_exists($pluginId)) {
        kroomba::removeMQTTTopicRegistration();
    }
}
