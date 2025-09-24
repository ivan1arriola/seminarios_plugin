<?php
// =======================================
// EDITOR DE SEMINARIOS
// =======================================

// Asumiendo que SEMINARIOS_MENU_SLUG y otras funciones (seminarios_get_config,
// obtener_todos_los_campos_seminario, validar_datos_seminario, guardar_campos_seminario)
// están definidas en otras partes de tu plugin/tema.

// 1. Función para mostrar el editor completo de seminarios
function mostrar_editor_seminario($post_id) {
    // Es buena práctica asegurarse de que jQuery esté cargado.
    // wp_enqueue_script('jquery'); 
    
    $config = seminarios_get_config();
    $post = get_post($post_id);
    
    if (!$post || !has_category($config['categoria_slug'], $post_id)) {
        echo '<div class="error"><p>El ' . strtolower($config['categoria_nombre']) . ' no existe o no tiene la categoría correcta.</p></div>';
        return;
    }
    
    $campos = obtener_todos_los_campos_seminario($post_id);
    $imagen_destacada_id = get_post_thumbnail_id($post_id);

    // --- 1. PREPARACIÓN DE DATOS DE DOCENTES PARA AUTOCOMPLETADO ---
    // Obtener todos los CPT 'docente'
    $docentes_posts = get_posts([
        'post_type' => 'docente',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'fields' => 'all'
    ]);

    $docentes_array = [];
    foreach($docentes_posts as $d){
        $docentes_array[] = [
            'slug' => $d->post_name,
            'titulo' => $d->post_title, // Nombre completo del docente
        ];
    }
    // Codificar a JSON para pasarlo a JavaScript
    $docentes_json = json_encode($docentes_array);
    // --- FIN PREPARACIÓN DE DATOS ---

    ?>
    
    <div class="wrap">
        <h1>Editar <?php echo $config['categoria_nombre']; ?>: <?php echo esc_html($post->post_title); ?></h1>
        
        <?php
        // Mostrar errores de validación
        if (isset($_GET['error']) && !empty($_GET['error'])) {
            echo '<div class="error"><p>' . esc_html(urldecode($_GET['error'])) . '</p></div>';
        }
        ?>
        
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-top: 20px;">
            <div>
                <form method="post" action="" id="form-seminario">
                    <?php wp_nonce_field('editar_seminario_admin', 'seminario_nonce'); ?>
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                    
                    <div class="card">
                        <h2>Información Básica</h2>
                        
                        <table class="form-table">
                            <tr>
                                <th><label>Título del <?php echo $config['categoria_nombre']; ?>: *</label></th>
                                <td>
                                    <input type="text" name="post_title" value="<?php echo esc_attr($post->post_title); ?>" class="regular-text" style="width: 100%;" required>
                                </td>
                            </tr>
                            <tr>
                                <th><label>Descripción:</label></th>
                                <td>
                                    <textarea name="descripcion" rows="4" style="width: 100%;"><?php echo esc_textarea($campos['descripcion']); ?></textarea>
                                </td>
                            </tr>
                            <tr>
                                <th><label>Contenido Principal:</label></th>
                                <td>
                                    <?php
                                    wp_editor($post->post_content, 'post_content', array(
                                        'textarea_name' => 'post_content',
                                        'textarea_rows' => 10,
                                        'media_buttons' => true
                                    ));
                                    ?>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="card">
                        <h2>Fechas y Contacto</h2>
                        <table class="form-table">
                            <tr>
                                <th><label>Fecha de Inicio: *</label></th>
                                <td>
                                    <input type="date" name="fecha_inicio" value="<?php echo esc_attr($campos['fecha_inicio']); ?>" class="regular-text" required>
                                </td>
                            </tr>
                            <tr>
                                <th><label>Fecha de Fin: *</label></th>
                                <td>
                                    <input type="date" name="fecha_fin" value="<?php echo esc_attr($campos['fecha_fin']); ?>" class="regular-text" required>
                                </td>
                            </tr>
                            <tr>
                                <th><label>Email de Contacto: *</label></th>
                                <td>
                                    <input type="email" name="mail_contacto" value="<?php echo esc_attr($campos['mail_contacto']); ?>" class="regular-text" style="width: 100%;" required>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="card">
                        <h2>Información Académica</h2>
                        <table class="form-table">
                            <tr>
                                <th><label>Acreditación Académica:</label></th>
                                <td>
                                    <input type="text" name="acreditacion_academica" value="<?php echo esc_attr($campos['acreditacion_academica']); ?>" class="regular-text" style="width: 100%;">
                                </td>
                            </tr>
                            <tr>
                                <th><label>Modalidad de Cursada:</label></th>
                                <td>
                                    <input type="text" name="modalidad_cursada" value="<?php echo esc_attr($campos['modalidad_cursada']); ?>" class="regular-text" style="width: 100%;">
                                </td>
                            </tr>
                            <tr>
                                <th><label>Créditos:</label></th>
                                <td>
                                    <input type="number" name="cantidad_creditos" value="<?php echo esc_attr($campos['cantidad_creditos']); ?>" class="regular-text" step="0.1" min="0" max="100">
                                    <p class="description">Hasta 1 decimal (ej: 3.5)</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label>Horas:</label></th>
                                <td>
                                    <input type="number" name="cantidad_horas" value="<?php echo esc_attr($campos['cantidad_horas']); ?>" class="regular-text" min="0" max="1000">
                                    <p class="description">Solo números enteros</p>
                                </td>
                            </tr>
                            <tr>
                                <th><label>Descripción de Horas:</label></th>
                                <td>
                                    <input type="text" name="descripcion_horas" value="<?php echo esc_attr($campos['descripcion_horas']); ?>" class="regular-text" style="width: 100%;">
                                </td>
                            </tr>
                            <tr>
                                <th><label>Forma de Aprobación:</label></th>
                                <td>
                                    <input type="text" name="forma_aprobacion" value="<?php echo esc_attr($campos['forma_aprobacion']); ?>" class="regular-text" style="width: 100%;">
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="card">
                        <h2>Objetivos *</h2>
                        <div id="objetivos-container">
                            <?php
                            $objetivos = $campos['objetivos'] ?: array('');
                            foreach ($objetivos as $index => $objetivo) {
                                ?>
                                <div class="objetivo-item" style="margin-bottom: 10px;">
                                    <input type="text" name="objetivos[]" value="<?php echo esc_attr($objetivo); ?>" class="regular-text" style="width: calc(100% - 100px);" placeholder="Objetivo del seminario">
                                    <?php if ($index > 0): ?>
                                        <button type="button" class="button button-small eliminar-objetivo" style="margin-left: 10px;">Eliminar</button>
                                    <?php endif; ?>
                                </div>
                                <?php
                            }
                            ?>
                        </div>
                        <button type="button" id="agregar-objetivo" class="button">➕ Agregar Objetivo</button>
                    </div>
                    
                    <div class="card">
                        <h2>🧑‍🏫 Docentes *</h2>
                        <p class="description">Busque y seleccione los docentes. Al guardar, solo se almacenarán los slugs.</p>
                        
                        <div style="position: relative; margin-bottom: 20px;">
                            <input type="text" id="docente-buscador" class="regular-text" style="width: 100%;" placeholder="Escriba nombre o slug del docente...">
                            <div id="docente-sugerencias" style="position: absolute; width: 100%; background: #fff; border: 1px solid #ccc; max-height: 200px; overflow-y: auto; z-index: 100; display: none; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                                </div>
                        </div>
                        
                        <h3>Docentes Seleccionados:</h3>
                        <div id="docentes-lista" style="display: flex; flex-wrap: wrap; gap: 5px; min-height: 30px; border: 1px solid #eee; padding: 10px; border-radius: 4px; background: #fafafa;">
                            <?php
                            $docentes_slug = $campos['docentes_slug'] ?: array();
                            foreach ($docentes_slug as $slug) {
                                if (!empty($slug)):
                                    // Intenta obtener el post_title para el nombre visual
                                    $docente_post = get_page_by_path($slug, OBJECT, 'docente');
                                    $nombre = $docente_post ? $docente_post->post_title : $slug;
                            ?>
                                <div class="docente-tag" data-slug="<?php echo esc_attr($slug); ?>" style="background: #0073aa; color: white; padding: 5px 10px; border-radius: 3px; display: flex; align-items: center; font-size: 0.9em;">
                                    <?php echo esc_html($nombre); ?>
                                    <button type="button" class="eliminar-docente-tag" data-slug="<?php echo esc_attr($slug); ?>" style="background: none; border: none; color: white; margin-left: 5px; cursor: pointer; font-weight: bold; padding: 0;">&times;</button>
                                    <input type="hidden" name="docentes_slug[]" value="<?php echo esc_attr($slug); ?>">
                                </div>
                            <?php endif;
                            } ?>
                        </div>
                    </div>
                    <div class="card">
                        <h2>Contenidos *</h2>
                        <div id="contenidos-container">
                            <?php
                            $contenidos = $campos['contenidos'] ?: array(array('titulo' => '', 'detalle' => ''));
                            foreach ($contenidos as $index => $contenido) {
                                ?>
                                <div class="contenido-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 4px;">
                                    <h4>Contenido <?php echo $index + 1; ?></h4>
                                    <table style="width: 100%;">
                                        <tr>
                                            <th style="width: 20%;">Título:</th>
                                            <td>
                                                <input type="text" name="contenidos[<?php echo $index; ?>][titulo]" value="<?php echo esc_attr($contenido['titulo']); ?>" class="regular-text" style="width: 100%;" placeholder="Título del módulo (opcional)">
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Detalle:</th>
                                            <td>
                                                <textarea name="contenidos[<?php echo $index; ?>][detalle]" rows="3" style="width: 100%;" placeholder="Detalle del contenido (opcional)"><?php echo esc_textarea($contenido['detalle']); ?></textarea>
                                            </td>
                                        </tr>
                                    </table>
                                    <?php if ($index > 0): ?>
                                        <button type="button" class="button button-small eliminar-contenido" style="margin-top: 10px;">Eliminar Contenido</button>
                                    <?php endif; ?>
                                </div>
                                <?php
                            }
                            ?>
                        </div>
                        <button type="button" id="agregar-contenido" class="button">➕ Agregar Contenido</button>
                    </div>
                    
                    <div class="card">
                        <h2>Encuentros</h2>
                        <table class="form-table">
                            <tr>
                                <th><label>¿Tiene encuentros?</label></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="tiene_encuentros" value="1" <?php checked($campos['tiene_encuentros'], '1'); ?> id="tiene-encuentros">
                                        Sí, este seminario tiene encuentros programados
                                    </label>
                                </td>
                            </tr>
                        </table>
                        
                        <div id="encuentros-section" style="<?php echo $campos['tiene_encuentros'] ? '' : 'display: none;'; ?>">
                            <h3>Lista de Encuentros</h3>
                            <div id="encuentros-container">
                                <?php
                                $encuentros = $campos['encuentros'] ?: array(array('fecha' => '', 'hora_inicio' => '', 'hora_fin' => ''));
                                foreach ($encuentros as $index => $encuentro) {
                                    ?>
                                    <div class="encuentro-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 4px;">
                                        <h4>Encuentro <?php echo $index + 1; ?></h4>
                                        <table style="width: 100%;">
                                            <tr>
                                                <th style="width: 20%;">Fecha: *</th>
                                                <td>
                                                    <input type="date" name="encuentros[<?php echo $index; ?>][fecha]" value="<?php echo esc_attr($encuentro['fecha']); ?>" class="regular-text" required>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Hora Inicio: *</th>
                                                <td>
                                                    <input type="time" name="encuentros[<?php echo $index; ?>][hora_inicio]" value="<?php echo esc_attr($encuentro['hora_inicio']); ?>" class="regular-text" required>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Hora Fin: *</th>
                                                <td>
                                                    <input type="time" name="encuentros[<?php echo $index; ?>][hora_fin]" value="<?php echo esc_attr($encuentro['hora_fin']); ?>" class="regular-text" required>
                                                </td>
                                            </tr>
                                        </table>
                                        <?php if ($index > 0): ?>
                                            <button type="button" class="button button-small eliminar-encuentro" style="margin-top: 10px;">Eliminar Encuentro</button>
                                        <?php endif; ?>
                                    </div>
                                    <?php
                                }
                                ?>
                            </div>
                            <button type="button" id="agregar-encuentro" class="button">➕ Agregar Encuentro</button>
                        </div>
                    </div>
                    
                    <div class="card">
                        <h2>Imagen Destacada</h2>
                        <table class="form-table">
                            <tr>
                                <th><label>Imagen:</label></th>
                                <td>
                                    <div id="imagen-preview" style="margin-bottom: 10px;">
                                        <?php if ($imagen_destacada_id): ?>
                                            <?php echo wp_get_attachment_image($imagen_destacada_id, 'medium'); ?>
                                        <?php endif; ?>
                                    </div>
                                    <input type="hidden" name="imagen_destacada" id="imagen_destacada" value="<?php echo esc_attr($imagen_destacada_id); ?>">
                                    <button type="button" id="seleccionar-imagen" class="button">Seleccionar Imagen</button>
                                    <button type="button" id="eliminar-imagen" class="button" style="<?php echo !$imagen_destacada_id ? 'display: none;' : ''; ?>">Eliminar Imagen</button>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <p class="submit">
                        <button type="submit" name="guardar_seminario" class="button button-primary">
                            💾 Guardar Cambios
                        </button>
                        <a href="<?php echo admin_url('admin.php?page=' . SEMINARIOS_MENU_SLUG); ?>" class="button">
                            ↩️ Volver al Listado
                        </a>
                    </p>
                </form>
            </div>
            
            <div>
                <div class="card">
                    <h3>Estado del <?php echo $config['categoria_nombre']; ?></h3>
                    <p>
                        <strong>Estado:</strong> 
                        <span class="estado-badge estado-<?php echo $post->post_status; ?>">
                            <?php echo ucfirst($post->post_status); ?>
                        </span>
                    </p>
                    <p><strong>Creado:</strong> <?php echo get_the_date('', $post_id); ?></p>
                    <p><strong>Modificado:</strong> <?php echo get_the_modified_date('', $post_id); ?></p>
                </div>
                
                <div class="card">
                    <h3>Validaciones</h3>
                    <ul style="list-style: disc; margin-left: 20px;">
                        <li>Título obligatorio</li>
                        <li>Fechas obligatorias</li>
                        <li>Email válido obligatorio</li>
                        <li>Al menos 1 objetivo</li>
                        <li>**Al menos 1 docente**</li>
                        <li>Al menos 1 contenido</li>
                        <li>Encuentros si corresponde</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        
        // --- CÓDIGO JavaScript PARA EL AUTOCOMPLETADO DE DOCENTES ---
        
        // 1. Importar los datos de PHP a JS
        const docentesData = <?php echo $docentes_json; ?>;

        /**
         * Función para agregar un tag de docente
         */
        function agregarDocenteTag(slug, nombre) {
            const $lista = $('#docentes-lista');
            
            // 1. Verificar si el docente ya está seleccionado (usando data-slug)
            if ($lista.find(`.docente-tag[data-slug="${slug}"]`).length > 0) {
                return; 
            }

            // 2. Crear el tag visual y el input oculto (¡El input hidden es el que genera el array docentes_slug[])
            const tagHTML = `
                <div class="docente-tag" data-slug="${slug}" style="background: #0073aa; color: white; padding: 5px 10px; border-radius: 3px; display: flex; align-items: center; font-size: 0.9em;">
                    ${nombre}
                    <button type="button" class="eliminar-docente-tag" data-slug="${slug}" style="background: none; border: none; color: white; margin-left: 5px; cursor: pointer; font-weight: bold; padding: 0;">&times;</button>
                    <input type="hidden" name="docentes_slug[]" value="${slug}">
                </div>`;
            
            $lista.append(tagHTML);

            // 3. Limpiar el input y ocultar sugerencias
            $('#docente-buscador').val('');
            $('#docente-sugerencias').empty().hide();
        }
        
        // 3. Autocompletado: Filtrar y Mostrar Sugerencias al escribir
        $('#docente-buscador').on('keyup', function() {
            const query = $(this).val().toLowerCase().trim();
            const $sugerencias = $('#docente-sugerencias');
            $sugerencias.empty();

            if (query.length < 2) {
                $sugerencias.hide();
                return;
            }

            // Filtrar por slug o título
            const resultados = docentesData.filter(docente => 
                docente.slug.toLowerCase().includes(query) || 
                docente.titulo.toLowerCase().includes(query)
            );

            if (resultados.length > 0) {
                resultados.forEach(docente => {
                    // Item de sugerencia con estilos básicos
                    const item = `<a href="#" class="docente-sugerencia-item" 
                                      data-slug="${docente.slug}" 
                                      data-nombre="${docente.titulo}"
                                      style="display: block; padding: 8px 10px; text-decoration: none; color: #333; border-bottom: 1px solid #eee;">
                                      ${docente.titulo} (<small>${docente.slug}</small>)
                                  </a>`;
                    $sugerencias.append(item);
                });
                $sugerencias.show();
            } else {
                $sugerencias.hide();
            }
        });

        // 4. Selección: Click en la sugerencia para añadir el docente
        $('#docente-sugerencias').on('click', '.docente-sugerencia-item', function(e) {
            e.preventDefault();
            const slug = $(this).data('slug');
            const nombre = $(this).data('nombre');
            agregarDocenteTag(slug, nombre);
        });

        // 5. Eliminación: Click en el botón de la tag para eliminar
        $('#docentes-lista').on('click', '.eliminar-docente-tag', function() {
            $(this).closest('.docente-tag').remove();
        });

        // 6. Ocultar sugerencias al hacer clic fuera del input y el panel
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#docente-buscador, #docente-sugerencias').length) {
                $('#docente-sugerencias').hide();
            }
        });
        
        // --- FIN CÓDIGO DOCENTES ---
        
        // Lógica de objetivos
        $('#agregar-objetivo').on('click', function() {
            const container = $('#objetivos-container');
            const index = container.find('.objetivo-item').length;
            const nuevoObjetivo = `
                <div class="objetivo-item" style="margin-bottom: 10px;">
                    <input type="text" name="objetivos[]" class="regular-text" style="width: calc(100% - 100px);" placeholder="Objetivo del seminario">
                    <button type="button" class="button button-small eliminar-objetivo" style="margin-left: 10px;">Eliminar</button>
                </div>`;
            container.append(nuevoObjetivo);
        });

        $('#objetivos-container').on('click', '.eliminar-objetivo', function() {
            $(this).closest('.objetivo-item').remove();
            // Asegurar que siempre quede al menos un campo si la lista está vacía
            if ($('#objetivos-container').find('.objetivo-item').length === 0) {
                 $('#agregar-objetivo').trigger('click');
                 $('#objetivos-container').find('.eliminar-objetivo').remove(); // Remover el botón de eliminar si solo queda 1
            }
        });
        
        // Lógica de Contenidos
        let contenido_index = $('#contenidos-container').find('.contenido-item').length > 0 ? $('#contenidos-container').find('.contenido-item').last().find('input[type=text]').attr('name').match(/\[(\d+)\]/)[1] : 0;
        contenido_index = parseInt(contenido_index) + 1; // Ajuste de índice
        
        $('#agregar-contenido').on('click', function() {
            const container = $('#contenidos-container');
            
            const nuevoContenido = `
                <div class="contenido-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 4px;">
                    <h4>Contenido ${contenido_index + 1}</h4>
                    <table style="width: 100%;">
                        <tr>
                            <th style="width: 20%;">Título:</th>
                            <td>
                                <input type="text" name="contenidos[${contenido_index}][titulo]" class="regular-text" style="width: 100%;" placeholder="Título del módulo (opcional)">
                            </td>
                        </tr>
                        <tr>
                            <th>Detalle:</th>
                            <td>
                                <textarea name="contenidos[${contenido_index}][detalle]" rows="3" style="width: 100%;" placeholder="Detalle del contenido (opcional)"></textarea>
                            </td>
                        </tr>
                    </table>
                    <button type="button" class="button button-small eliminar-contenido" style="margin-top: 10px;">Eliminar Contenido</button>
                </div>`;
            container.append(nuevoContenido);
            contenido_index++;
        });

        $('#contenidos-container').on('click', '.eliminar-contenido', function() {
            $(this).closest('.contenido-item').remove();
            // Reindexar y actualizar títulos
            $('#contenidos-container').find('.contenido-item').each(function(i) {
                $(this).find('h4').text(`Contenido ${i + 1}`);
                $(this).find('input, textarea').each(function() {
                    const oldName = $(this).attr('name');
                    const newName = oldName.replace(/\[\d+\]/, `[${i}]`);
                    $(this).attr('name', newName);
                });
            });
            contenido_index = $('#contenidos-container').find('.contenido-item').length;
        });

        // Lógica de Encuentros
        $('#tiene-encuentros').on('change', function() {
            $('#encuentros-section').toggle(this.checked);
        }).trigger('change');

        let encuentro_index = $('#encuentros-container').find('.encuentro-item').length > 0 ? $('#encuentros-container').find('.encuentro-item').last().find('input[type=date]').attr('name').match(/\[(\d+)\]/)[1] : 0;
        encuentro_index = parseInt(encuentro_index) + 1; // Ajuste de índice

        $('#agregar-encuentro').on('click', function() {
            const container = $('#encuentros-container');
            
            const nuevoEncuentro = `
                <div class="encuentro-item" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 4px;">
                    <h4>Encuentro ${encuentro_index + 1}</h4>
                    <table style="width: 100%;">
                        <tr>
                            <th style="width: 20%;">Fecha: *</th>
                            <td><input type="date" name="encuentros[${encuentro_index}][fecha]" class="regular-text" required></td>
                        </tr>
                        <tr>
                            <th>Hora Inicio: *</th>
                            <td><input type="time" name="encuentros[${encuentro_index}][hora_inicio]" class="regular-text" required></td>
                        </tr>
                        <tr>
                            <th>Hora Fin: *</th>
                            <td><input type="time" name="encuentros[${encuentro_index}][hora_fin]" class="regular-text" required></td>
                        </tr>
                    </table>
                    <button type="button" class="button button-small eliminar-encuentro" style="margin-top: 10px;">Eliminar Encuentro</button>
                </div>`;
            container.append(nuevoEncuentro);
            encuentro_index++;
        });

        $('#encuentros-container').on('click', '.eliminar-encuentro', function() {
            $(this).closest('.encuentro-item').remove();
            // Reindexar y actualizar títulos
            $('#encuentros-container').find('.encuentro-item').each(function(i) {
                $(this).find('h4').text(`Encuentro ${i + 1}`);
                $(this).find('input').each(function() {
                    const oldName = $(this).attr('name');
                    const newName = oldName.replace(/\[\d+\]/, `[${i}]`);
                    $(this).attr('name', newName);
                });
            });
            encuentro_index = $('#encuentros-container').find('.encuentro-item').length;
        });

        // Lógica de Imagen Destacada
        var custom_uploader;
        $('#seleccionar-imagen').click(function(e) {
            e.preventDefault();
            
            if (custom_uploader) {
                custom_uploader.open();
                return;
            }

            custom_uploader = wp.media.frames.file_frame = wp.media({
                title: 'Seleccionar Imagen Destacada',
                button: { text: 'Usar esta imagen' },
                multiple: false
            });

            custom_uploader.on('select', function() {
                var attachment = custom_uploader.state().get('selection').first().toJSON();
                $('#imagen_destacada').val(attachment.id);
                $('#imagen-preview').html('<img src="' + attachment.url + '" style="max-width: 100%; height: auto;">');
                $('#eliminar-imagen').show();
            });

            custom_uploader.open();
        });

        $('#eliminar-imagen').click(function() {
            $('#imagen_destacada').val('');
            $('#imagen-preview').empty();
            $(this).hide();
        });

        // Asegurar que las validaciones de objetivos se apliquen al guardar
        $('#form-seminario').on('submit', function(e) {
            const $objetivos = $('input[name="objetivos[]"]').filter(function() {
                return $.trim($(this).val()).length > 0;
            });
            if ($objetivos.length === 0) {
                alert('Debe ingresar al menos un Objetivo.');
                e.preventDefault();
            }
            
            const $docentes = $('input[name="docentes_slug[]"]');
            if ($docentes.length === 0) {
                alert('Debe seleccionar al menos un Docente.');
                e.preventDefault();
            }
        });
        
    });
    </script>
    
    <?php
}

// 2. Función para guardar seminario desde admin
function guardar_seminario_desde_admin($datos) {
    if (!wp_verify_nonce($datos['seminario_nonce'], 'editar_seminario_admin')) {
        wp_die('Error de seguridad');
    }
    
    $post_id = intval($datos['post_id']);
    
    // Validar datos
    $errores = validar_datos_seminario($datos);
    
    if (!empty($errores)) {
        $error_url = admin_url('admin.php?page=' . SEMINARIOS_MENU_SLUG . '&action=editar&post_id=' . $post_id . '&error=' . urlencode(implode(', ', $errores)));
        wp_redirect($error_url);
        exit;
    }
    
    // Actualizar post básico
    $post_data = array(
        'ID' => $post_id,
        'post_title' => sanitize_text_field($datos['post_title']),
        'post_content' => wp_kses_post($datos['post_content'])
    );
    
    wp_update_post($post_data);
    
    // Guardar todos los campos personalizados (incluyendo el array limpio docentes_slug)
    guardar_campos_seminario($post_id, $datos);
    
    // Redirigir con éxito
    $success_url = admin_url('admin.php?page=' . SEMINARIOS_MENU_SLUG . '&action=editar&post_id=' . $post_id . '&updated=1');
    wp_redirect($success_url);
    exit;
}
?>