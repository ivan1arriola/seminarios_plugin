<?php
// =======================================
// INTERFAZ DE ADMINISTRACIÓN - MENÚS
// =======================================

// 1. Mejorar el menú existente con subpáginas
add_action('admin_menu', 'mejorar_menu_seminarios_admin');

function mejorar_menu_seminarios_admin() {
    $config = seminarios_get_config();
    
    // Menú principal
    add_menu_page(
        'Gestión Completa de ' . $config['categoria_nombre'] . 's',
        $config['categoria_nombre'] . 's',
        'edit_posts',
        SEMINARIOS_MENU_SLUG,
        'mostrar_pagina_principal_seminarios',
        SEMINARIOS_MENU_ICON,
        SEMINARIOS_MENU_POSITION
    );
    
    // Subpáginas
    add_submenu_page(
        SEMINARIOS_MENU_SLUG,
        'Todos los ' . $config['categoria_nombre'] . 's',
        'Todos los ' . $config['categoria_nombre'] . 's',
        'edit_posts',
        SEMINARIOS_MENU_SLUG,
        'mostrar_pagina_principal_seminarios'
    );
    
    add_submenu_page(
        SEMINARIOS_MENU_SLUG,
        'Editar Campos Personalizados',
        'Campos Personalizados',
        'manage_options',
        'seminarios-campos',
        'mostrar_gestion_campos'
    );
    
    add_submenu_page(
        SEMINARIOS_MENU_SLUG,
        'Configuración de ' . $config['categoria_nombre'] . 's',
        'Configuración',
        'manage_options',
        'seminarios-config',
        'mostrar_configuracion_seminarios'
    );
}

// 2. Página principal mejorada
function mostrar_pagina_principal_seminarios() {
    $config = seminarios_get_config();
    
    if (isset($_GET['action']) && $_GET['action'] === 'editar' && isset($_GET['post_id'])) {
        mostrar_editor_seminario($_GET['post_id']);
        return;
    }
    
    ?>
    <div class="wrap">
        <h1>Gestión Completa de <?php echo $config['categoria_nombre']; ?>s</h1>
        
        <?php
        // Manejar acciones
        if (isset($_POST['guardar_seminario'])) {
            guardar_seminario_desde_admin($_POST);
        }
        
        if (isset($_GET['action']) && $_GET['action'] === 'eliminar' && isset($_GET['post_id'])) {
            eliminar_seminario($_GET['post_id']);
        }
        ?>
        
        <div class="card">
            <h2>Acciones Rápidas</h2>
            <p>
                <a href="<?php echo admin_url('post-new.php'); ?>" class="button button-primary">
                    ➕ Crear Nuevo <?php echo $config['categoria_nombre']; ?>
                </a>
                <a href="<?php echo admin_url('edit.php?category_name=' . $config['categoria_slug']); ?>" class="button">
                    📋 Editor Tradicional
                </a>
                <a href="<?php echo admin_url('admin.php?page=seminarios-campos'); ?>" class="button">
                    ⚙️ Gestionar Campos
                </a>
            </p>
        </div>
        
        <br>
        
        <h2>Lista de <?php echo $config['categoria_nombre']; ?>s</h2>
        
        <?php
        $seminarios = obtener_seminarios_completos();
        mostrar_tabla_seminarios($seminarios);
        ?>
    </div>
    
    <style>
        .tabla-seminarios { width: 100%; border-collapse: collapse; }
        .tabla-seminarios th { background: #f8f9fa; text-align: left; padding: 12px; border-bottom: 2px solid #dee2e6; }
        .tabla-seminarios td { padding: 12px; border-bottom: 1px solid #dee2e6; }
        .tabla-seminarios tr:hover { background: #f8f9fa; }
        .estado-badge { padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .estado-publicado { background: #d4edda; color: #155724; }
        .estado-borrador { background: #e2e3e5; color: #383d41; }
        .acciones-rapidas { display: flex; gap: 5px; }
        .btn-pequeno { padding: 4px 8px; font-size: 12px; height: auto; }
    </style>
    <?php
}

// 3. Función para mostrar tabla de seminarios
function mostrar_tabla_seminarios($seminarios) {
    $config = seminarios_get_config();
    ?>
    <table class="tabla-seminarios">
        <thead>
            <tr>
                <th>Título</th>
                <th>Fechas</th>
                <th>Programa</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($seminarios) : ?>
                <?php foreach ($seminarios as $seminario) : 
                    $campos = obtener_todos_los_campos_seminario($seminario->ID);
                ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html($seminario->post_title); ?></strong>
                            <br><small><?php echo get_the_date('', $seminario->ID); ?></small>
                        </td>
                        <td>
                            <?php 
                            $inicio = $campos['fecha_inicio'] ?: '-';
                            $fin = $campos['fecha_fin'] ?: '-';
                            echo esc_html("$inicio / $fin");
                            ?>
                        </td>
                        <td><?php echo esc_html($campos['programa_seminario'] ?: '-'); ?></td>
                        <td>
                            <span class="estado-badge estado-<?php echo $seminario->post_status; ?>">
                                <?php echo ucfirst($seminario->post_status); ?>
                            </span>
                        </td>
                        <td>
                            <div class="acciones-rapidas">
                                <a href="<?php echo admin_url('admin.php?page=' . SEMINARIOS_MENU_SLUG . '&action=editar&post_id=' . $seminario->ID); ?>" 
                                   class="button btn-pequeno">
                                    ✏️ Editar
                                </a>
                                <a href="<?php echo get_edit_post_link($seminario->ID); ?>" 
                                   class="button btn-pequeno">
                                    📋 WordPress
                                </a>
                                <a href="<?php echo get_permalink($seminario->ID); ?>" 
                                   target="_blank" class="button btn-pequeno">
                                    👁️ Ver
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="5" style="text-align: center;">
                        <p>No hay <?php echo strtolower($config['categoria_nombre']); ?>s creados aún.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
}

// 4. Configuración de la página de gestión de campos
function mostrar_gestion_campos() {
    $config = seminarios_get_config();
    ?>
    <div class="wrap">
        <h1>Gestión de Campos Personalizados</h1>
        
        <div class="card">
            <h2>Configuración Actual</h2>
            <ul>
                <li><strong>Slug de Categoría:</strong> <code><?php echo $config['categoria_slug']; ?></code></li>
                <li><strong>Nombre de Categoría:</strong> <?php echo $config['categoria_nombre']; ?></li>
                <li><strong>Slug del Menú:</strong> <code><?php echo SEMINARIOS_MENU_SLUG; ?></code></li>
            </ul>
        </div>
        
        <div class="card">
            <h2>Campos Disponibles para <?php echo $config['categoria_nombre']; ?>s</h2>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Nombre del Campo</th>
                        <th>Clave Meta</th>
                        <th>Tipo</th>
                        <th>Descripción</th>
                        <th>Valores Ejemplo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $campos = array(
                        array('Fecha Inicio', 'fecha_inicio', 'date', 'Fecha de inicio del ' . strtolower($config['categoria_nombre']), '2024-03-15'),
                        array('Fecha Fin', 'fecha_fin', 'date', 'Fecha de finalización', '2024-06-15'),
                        array('Programa', 'programa_seminario', 'text', 'Programa académico', 'Maestría en...'),
                        array('Email Contacto', 'mail_contacto', 'email', 'Email de contacto', 'contacto@universidad.edu'),
                        array('Acreditación', 'acreditacion_academica', 'text', 'Tipo de acreditación', 'Diploma Universitario'),
                        array('Modalidad', 'modalidad_cursada', 'text', 'Modalidad de cursada', 'Virtual/Presencial'),
                        array('Créditos', 'cantidad_creditos', 'number', 'Cantidad de créditos', '8'),
                        array('Horas', 'cantidad_horas', 'number', 'Cantidad de horas', '120'),
                        array('Descripción Horas', 'descripcion_horas', 'text', 'Detalle de las horas', '120 horas cátedra'),
                        array('Aprobación', 'forma_aprobacion', 'text', 'Forma de aprobación', 'Examen final')
                    );
                    
                    foreach ($campos as $campo) {
                        echo "<tr>
                            <td><strong>{$campo[0]}</strong></td>
                            <td><code>{$campo[1]}</code></td>
                            <td>{$campo[2]}</td>
                            <td>{$campo[3]}</td>
                            <td>{$campo[4]}</td>
                        </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

// 5. Configuración de la página de configuración
function mostrar_configuracion_seminarios() {
    $config = seminarios_get_config();
    ?>
    <div class="wrap">
        <h1>Configuración de <?php echo SEMINARIOS_CATEGORIA_NOMBRE; ?>s</h1>
        
        <div class="card">
            <h2>Constantes Definidas</h2>
            <table class="form-table">
                <tr>
                    <th><label>SEMINARIOS_CATEGORIA_SLUG:</label></th>
                    <td><code><?php echo SEMINARIOS_CATEGORIA_SLUG; ?></code></td>
                </tr>
                <tr>
                    <th><label>SEMINARIOS_CATEGORIA_NOMBRE:</label></th>
                    <td><code><?php echo SEMINARIOS_CATEGORIA_NOMBRE; ?></code></td>
                </tr>
                <tr>
                    <th><label>SEMINARIOS_MENU_SLUG:</label></th>
                    <td><code><?php echo SEMINARIOS_MENU_SLUG; ?></code></td>
                </tr>
            </table>
            <p class="description">⚠️ Estas constantes solo pueden modificarse editando el código.</p>
        </div>
        
        <form method="post" action="options.php">
            <?php settings_fields('seminarios_settings'); ?>
            <?php do_settings_sections('seminarios_settings'); ?>
            
            <div class="card">
                <h2>Configuración General</h2>
                
                <table class="form-table">
                    <tr>
                        <th><label>Slug de Categoría:</label></th>
                        <td>
                            <input type="text" name="seminarios_categoria_slug" 
                                   value="<?php echo esc_attr($config['categoria_slug']); ?>" 
                                   class="regular-text">
                            <p class="description">Slug de la categoría para identificar <?php echo strtolower($config['categoria_nombre']); ?>s</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th><label>Nombre de Categoría:</label></th>
                        <td>
                            <input type="text" name="seminarios_categoria_nombre" 
                                   value="<?php echo esc_attr($config['categoria_nombre']); ?>" 
                                   class="regular-text">
                            <p class="description">Nombre amigable para mostrar en la interfaz</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th><label>Mostrar en Dashboard:</label></th>
                        <td>
                            <input type="checkbox" name="seminarios_mostrar_dashboard" 
                                   value="1" <?php checked(1, $config['mostrar_dashboard']); ?>>
                            Mostrar widget de <?php echo strtolower($config['categoria_nombre']); ?>s en el dashboard
                        </td>
                    </tr>
                </table>
            </div>
            
            <?php submit_button('Guardar Configuración'); ?>
        </form>
    </div>
    <?php
}
?>