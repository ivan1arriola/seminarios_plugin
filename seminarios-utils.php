<?php
// =======================================
// FUNCIONES UTILITARIAS
// =======================================

// 1. Función para obtener seminarios (ahora usa la constante)
function obtener_seminarios_completos() {
    $config = seminarios_get_config();
    
    $args = array(
        'post_type' => 'post',
        'category_name' => $config['categoria_slug'],
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'DESC'
    );
    
    return get_posts($args);
}

// 2. Función para verificar si un post es seminario
function es_seminario($post_id) {
    $config = seminarios_get_config();
    return has_category($config['categoria_slug'], $post_id);
}

// 3. Función para obtener categoría de seminarios
function obtener_categoria_seminarios() {
    $config = seminarios_get_config();
    return get_category_by_slug($config['categoria_slug']);
}

// 4. Función para eliminar seminario
function eliminar_seminario($post_id) {
    if (!current_user_can('delete_posts')) {
        wp_die('No tienes permisos para eliminar este seminario');
    }
    
    $resultado = wp_delete_post($post_id, true);
    
    if ($resultado) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-success is-dismissible"><p>Seminario eliminado correctamente.</p></div>';
        });
    } else {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-error is-dismissible"><p>Error al eliminar el seminario.</p></div>';
        });
    }
}
?>