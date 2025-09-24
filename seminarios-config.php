<?php
// =======================================
// CONFIGURACIÓN Y CONSTANTES
// =======================================

// Definir constantes para fácil mantenimiento
define('SEMINARIOS_CATEGORIA_SLUG', 'seminarios');
define('SEMINARIOS_CATEGORIA_NOMBRE', 'Seminarios');
define('SEMINARIOS_MENU_SLUG', 'seminarios-admin');
define('SEMINARIOS_MENU_POSITION', 2);
define('SEMINARIOS_MENU_ICON', 'dashicons-welcome-learn-more');

// Configuración por defecto (puede ser sobreescrita por opciones)
function seminarios_get_config() {
    return array(
        'categoria_slug' => get_option('seminarios_categoria_slug', SEMINARIOS_CATEGORIA_SLUG),
        'categoria_nombre' => get_option('seminarios_categoria_nombre', SEMINARIOS_CATEGORIA_NOMBRE),
        'mostrar_dashboard' => get_option('seminarios_mostrar_dashboard', true),
        'posts_por_pagina' => get_option('seminarios_posts_por_pagina', 20)
    );
}

// Registrar configuraciones
add_action('admin_init', function() {
    register_setting('seminarios_settings', 'seminarios_categoria_slug');
    register_setting('seminarios_settings', 'seminarios_categoria_nombre');
    register_setting('seminarios_settings', 'seminarios_mostrar_dashboard');
    register_setting('seminarios_settings', 'seminarios_posts_por_pagina');
});
?>