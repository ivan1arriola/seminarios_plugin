<?php
/**
 * Plugin Name: Gestión Completa de Seminarios
 * Description: Sistema completo para gestionar seminarios académicos
 * Version: 1.0
 * Author: Tu Nombre
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// ================================
// Incluir todos los módulos
// ================================
require_once plugin_dir_path(__FILE__) . 'seminarios-config.php';
require_once plugin_dir_path(__FILE__) . 'seminarios-utils.php';
require_once plugin_dir_path(__FILE__) . 'seminarios-campos.php';
require_once plugin_dir_path(__FILE__) . 'seminarios-admin.php';
require_once plugin_dir_path(__FILE__) . 'seminarios-editor.php';
require_once plugin_dir_path(__FILE__) . 'seminarios-api.php'; // <--- Integración REST API

// ================================
// Hook de activación
// ================================
register_activation_hook(__FILE__, function() {
    // Crear categoría por defecto si no existe
    $config = seminarios_get_config();
    if (!term_exists($config['categoria_slug'], 'category')) {
        wp_insert_term(
            $config['categoria_nombre'],
            'category',
            array('slug' => $config['categoria_slug'])
        );
    }
});
