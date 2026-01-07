<?php
/**
 * Plugin Name: Gestión de Vacunos
 * Description: Sistema para control de caravanas, razas y pesajes.
 * Version: 1.0
 * Author: Juan Cruz
 */

// Evitar el acceso directo al archivo por seguridad
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Crear el menú en el escritorio de WordPress
add_action('admin_menu', 'vacunos_crear_menu');

function vacunos_crear_menu() {
    add_menu_page(
        'Gestión Vacunos',    // Título de la página
        'Vacunos',           // Título del menú
        'manage_options',     // Capacidad requerida (Administrador)
        'vacunos_dashboard',  // Slug (ID del menú)
        'vacunos_inicio',     // Función que muestra el contenido
        'dashicons-database', // Icono (un barril de base de datos)
        6                     // Posición
    );
}

function vacunos_inicio() {
    echo '<div class="wrap"><h1>Gestión de Vacunos</h1><p>Bienvenido al sistema de control de ganado.</p></div>';
}
