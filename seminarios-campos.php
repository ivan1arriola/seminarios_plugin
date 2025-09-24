<?php
// =======================================
// GESTIÓN DE CAMPOS PERSONALIZADOS
// =======================================

// 1. Función para obtener todos los campos de un seminario
function obtener_todos_los_campos_seminario($post_id) {
    $campos = array(
        // Campos básicos
        'fecha_inicio', 'fecha_fin', 'programa_seminario', 'mail_contacto',
        'acreditacion_academica', 'modalidad_cursada', 'cantidad_creditos',
        'cantidad_horas', 'descripcion_horas', 'forma_aprobacion',
        
        // Nuevos campos
        'titulo', 'descripcion', 'tiene_encuentros', 'imagen_destacada'
    );
    
    $resultado = array();
    foreach ($campos as $campo) {
        $valor = get_post_meta($post_id, $campo, true);
        if (empty($valor)) {
            // Buscar con prefijo antiguo
            $valor = get_post_meta($post_id, '_seminario_' . $campo, true);
        }
        $resultado[$campo] = $valor;
    }
    
    // Campos JSON
    $campos_json = array('objetivos', 'docentes_slug', 'encuentros', 'contenidos');
    foreach ($campos_json as $campo) {
        $valor = get_post_meta($post_id, '_seminario_' . $campo, true);
        $resultado[$campo] = $valor ? json_decode($valor, true) : array();
    }
    
    return $resultado;
}

// 2. Función para guardar todos los campos del seminario
function guardar_campos_seminario($post_id, $datos) {
    // Campos básicos
    $campos_basicos = array(
        'titulo', 'acreditacion_academica', 'fecha_inicio', 'fecha_fin',
        'modalidad_cursada', 'cantidad_creditos', 'cantidad_horas', 
        'descripcion_horas', 'forma_aprobacion', 'mail_contacto', 'descripcion'
    );
    
    foreach ($campos_basicos as $campo) {
        if (isset($datos[$campo])) {
            update_post_meta($post_id, $campo, sanitize_text_field($datos[$campo]));
        }
    }
    
    // Campos booleanos
    if (isset($datos['tiene_encuentros'])) {
        update_post_meta($post_id, 'tiene_encuentros', $datos['tiene_encuentros'] ? '1' : '0');
    }
    
    // Campos JSON
    if (isset($datos['objetivos']) && is_array($datos['objetivos'])) {
        $objetivos = array_filter(array_map('sanitize_text_field', $datos['objetivos']));
        update_post_meta($post_id, '_seminario_objetivos', json_encode($objetivos));
    }
    
    if (isset($datos['docentes_slug']) && is_array($datos['docentes_slug'])) {
        $docentes = array_filter(array_map('sanitize_text_field', $datos['docentes_slug']));
        update_post_meta($post_id, '_seminario_docentes_slug', json_encode($docentes));
    }
    
    if (isset($datos['contenidos']) && is_array($datos['contenidos'])) {
        $contenidos_sanitizados = array();
        foreach ($datos['contenidos'] as $contenido) {
            if (!empty($contenido['titulo']) || !empty($contenido['detalle'])) {
                $contenidos_sanitizados[] = array(
                    'titulo' => sanitize_text_field($contenido['titulo']),
                    'detalle' => sanitize_textarea_field($contenido['detalle'])
                );
            }
        }
        update_post_meta($post_id, '_seminario_contenidos', json_encode($contenidos_sanitizados));
    }
    
    if (isset($datos['encuentros']) && is_array($datos['encuentros'])) {
        $encuentros_sanitizados = array();
        foreach ($datos['encuentros'] as $encuentro) {
            if (!empty($encuentro['fecha'])) {
                $encuentros_sanitizados[] = array(
                    'fecha' => sanitize_text_field($encuentro['fecha']),
                    'hora_inicio' => sanitize_text_field($encuentro['hora_inicio']),
                    'hora_fin' => sanitize_text_field($encuentro['hora_fin'])
                );
            }
        }
        update_post_meta($post_id, '_seminario_encuentros', json_encode($encuentros_sanitizados));
    }
    
    // Imagen destacada
    if (isset($datos['imagen_destacada']) && !empty($datos['imagen_destacada'])) {
        set_post_thumbnail($post_id, intval($datos['imagen_destacada']));
    } elseif (isset($datos['imagen_destacada']) && empty($datos['imagen_destacada'])) {
        delete_post_thumbnail($post_id);
    }
}

// 3. Función para validar los datos del seminario
function validar_datos_seminario($datos) {
    $errores = array();
    
    // Validaciones obligatorias
    if (empty($datos['post_title'])) {
        $errores[] = 'El título es obligatorio';
    }
    
    if (empty($datos['fecha_inicio'])) {
        $errores[] = 'La fecha de inicio es obligatoria';
    }
    
    if (empty($datos['fecha_fin'])) {
        $errores[] = 'La fecha de fin es obligatoria';
    }
    
    if (!empty($datos['fecha_inicio']) && !empty($datos['fecha_fin'])) {
        if (strtotime($datos['fecha_fin']) <= strtotime($datos['fecha_inicio'])) {
            $errores[] = 'La fecha de fin debe ser posterior a la fecha de inicio';
        }
    }
    
    if (empty($datos['mail_contacto']) || !is_email($datos['mail_contacto'])) {
        $errores[] = 'El email de contacto es obligatorio y debe ser válido';
    }
    
    if (empty($datos['objetivos']) || !is_array($datos['objetivos']) || count(array_filter($datos['objetivos'])) < 1) {
        $errores[] = 'Debe agregar al menos un objetivo';
    }
    
    if (empty($datos['docentes_slug']) || !is_array($datos['docentes_slug']) || count(array_filter($datos['docentes_slug'])) < 1) {
        $errores[] = 'Debe seleccionar al menos un docente';
    }
    
    if (empty($datos['contenidos']) || !is_array($datos['contenidos']) || count($datos['contenidos']) < 1) {
        $errores[] = 'Debe agregar al menos un contenido';
    }
    
    if (isset($datos['tiene_encuentros']) && $datos['tiene_encuentros'] && 
        (empty($datos['encuentros']) || !is_array($datos['encuentros']) || count($datos['encuentros']) < 1)) {
        $errores[] = 'Debe agregar al menos un encuentro si el seminario tiene encuentros';
    }
    
    // Validación de créditos (hasta 1 decimal)
    if (!empty($datos['cantidad_creditos']) && !preg_match('/^\d+(\.\d)?$/', $datos['cantidad_creditos'])) {
        $errores[] = 'La cantidad de créditos debe ser un número con hasta 1 decimal';
    }
    
    // Validación de horas (solo enteros)
    if (!empty($datos['cantidad_horas']) && !ctype_digit($datos['cantidad_horas'])) {
        $errores[] = 'La cantidad de horas debe ser un número entero';
    }
    
    return $errores;
}


?>