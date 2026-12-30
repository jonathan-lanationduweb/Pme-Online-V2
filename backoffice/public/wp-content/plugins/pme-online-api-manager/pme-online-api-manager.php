<?php
/**
 * Plugin Name: PME-Online — Gestionnaire API
 * Description: Registre privé, supervision, incidents et synchronisation JSON contrôlée.
 * Version: 0.3.1
 * Requires PHP: 8.2
 * Author: PME-Online
 */
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }
require_once __DIR__.'/security.php';
require_once __DIR__.'/manager.php';
require_once __DIR__.'/admin.php';
add_filter('cron_schedules',[PME_API_Manager::class,'schedules']);
register_activation_hook(__FILE__,[PME_API_Manager::class,'activate']);
register_deactivation_hook(__FILE__,static function(){wp_clear_scheduled_hook(PME_API_Manager::CRON);});
add_action('plugins_loaded',[PME_API_Manager::class,'upgrade']);
// Dans PME-Online, le registre a son écran dans l'administration (/api) : pas de deuxième entrée dans wp-admin.
if(!defined('PME_CONTEXTE')){add_action('admin_menu',[PME_API_Admin::class,'menu']);add_action('admin_post_pme_api_manage',[PME_API_Admin::class,'post']);}
add_action(PME_API_Manager::CRON,static function(){PME_API_Manager::run();},10,0);
if(defined('WP_CLI')&&WP_CLI){ WP_CLI::add_command('pme-api run',static function(){PME_API_Manager::run(); WP_CLI::success('Cycle terminé; consulter le registre.');}); }
