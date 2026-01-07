<?php

/**
 * Plugin Name: Gestión de Vacunos
 * Description: CRUD completo con seguridad Nonce corregida.
 * Version: 1.1
 * Author: Juan Cruz
 */

if (!defined('ABSPATH')) exit;

add_action('admin_menu', 'vacunos_crear_menu');

function vacunos_crear_menu()
{
    add_menu_page('Gestión Vacunos', 'Vacunos', 'manage_options', 'vacunos_dashboard', 'vacunos_inicio', 'dashicons-database', 6);
}

function vacunos_inicio()
{
    global $wpdb;
    $tabla = $wpdb->prefix . 'vacunos';
    $mensaje = '';

    // 1. LÓGICA DE BORRADO (DELETE)
    if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
        $wpdb->delete($tabla, array('id' => intval($_GET['id'])));
        $mensaje = '<div class="updated"><p>Animal eliminado.</p></div>';
    }

    // 2. LÓGICA DE ACTUALIZACIÓN (UPDATE) - Con verificación de seguridad
    // 2. LÓGICA DE ACTUALIZACIÓN (UPDATE)
    if (isset($_POST['actualizar_animal']) && check_admin_referer('guardar_animal_accion', 'vacunos_nonce')) {
        $caravana = sanitize_text_field($_POST['caravana']);
        $raza     = sanitize_text_field($_POST['raza']);
        $tipo     = sanitize_text_field($_POST['tipo']);
        $fecha    = $_POST['fecha_nacimiento'];
        $id       = intval($_POST['animal_id']);

        if (empty($caravana) || empty($raza)) {
            $mensaje = '<div class="error"><p>Error: No se puede actualizar con campos vacíos.</p></div>';
        } else {
            // Ejecución real de la actualización
            $wpdb->update(
                $tabla,
                array(
                    'caravana'         => $caravana,
                    'raza'             => $raza,
                    'tipo'             => $tipo,
                    'fecha_nacimiento' => $fecha
                ),
                array('id' => $id)
            );
            $mensaje = '<div class="updated"><p>Animal actualizado correctamente.</p></div>';
        }
    }

    // 3. LÓGICA DE INSERCIÓN (CREATE) - Con verificación de seguridad
        if (isset($_POST['guardar_animal']) && check_admin_referer('guardar_animal_accion', 'vacunos_nonce')) {

        // Capturamos los datos
        $caravana = sanitize_text_field($_POST['caravana']);
        $raza     = sanitize_text_field($_POST['raza']);

        // VALIDACIÓN TÉCNICA: ¿Están vacíos?
        if (empty($caravana) || empty($raza)) {
            $mensaje = '<div class="error"><p>Error: La caravana y la raza son obligatorias.</p></div>';
        } else {
            // Si no están vacíos, procedemos al guardado
            $wpdb->insert($tabla, array(
                'caravana'         => $caravana,
                'raza'             => $raza,
                'tipo'             => sanitize_text_field($_POST['tipo']),
                'fecha_nacimiento' => $_POST['fecha_nacimiento']
            ));
            $mensaje = '<div class="updated"><p>Animal registrado correctamente.</p></div>';
        }
    }

    // 4. DETECCIÓN DE MODO EDICIÓN
    $animal_a_editar = null;
    if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
        $animal_a_editar = $wpdb->get_row($wpdb->prepare("SELECT * FROM $tabla WHERE id = %d", $_GET['id']));
    }

    echo '<div class="wrap"><h1>Gestión de Vacunos</h1>' . $mensaje;

    // 5. FORMULARIO ÚNICO (CARGA / EDICIÓN)
?>
    <form method="post" style="background:#fff; padding:15px; border:1px solid #ccd0d4; margin-bottom:20px;">

        <?php // AGREGADO: Token de seguridad DENTRO del formulario 
        ?>
        <?php wp_nonce_field('guardar_animal_accion', 'vacunos_nonce'); ?>

        <h3><?php echo $animal_a_editar ? 'Editar Animal' : 'Registrar Nuevo Animal'; ?></h3>

        <?php if ($animal_a_editar): ?>
            <input type="hidden" name="animal_id" value="<?php echo $animal_a_editar->id; ?>">
        <?php endif; ?>

        <input type="text" name="caravana" placeholder="Caravana" value="<?php echo $animal_a_editar ? esc_attr($animal_a_editar->caravana) : ''; ?>" required>
        <input type="text" name="raza" placeholder="Raza" value="<?php echo $animal_a_editar ? esc_attr($animal_a_editar->raza) : ''; ?>" required>

        <select name="tipo">
            <?php
            $tipos = ['Vaca', 'Toro', 'Ternero', 'Novillo'];
            foreach ($tipos as $t) {
                $selected = ($animal_a_editar && $animal_a_editar->tipo == $t) ? 'selected' : '';
                echo "<option value='$t' $selected>$t</option>";
            }
            ?>
        </select>

        <input type="date" name="fecha_nacimiento" value="<?php echo $animal_a_editar ? esc_attr($animal_a_editar->fecha_nacimiento) : ''; ?>" required>

        <input type="submit" name="<?php echo $animal_a_editar ? 'actualizar_animal' : 'guardar_animal'; ?>"
            class="button button-primary" value="<?php echo $animal_a_editar ? 'Actualizar' : 'Guardar'; ?>">

        <?php if ($animal_a_editar): ?>
            <a href="?page=vacunos_dashboard" class="button">Cancelar</a>
        <?php endif; ?>
    </form>
    <?php

    // 6. LISTADO DE RESULTADOS (READ)
    $resultados = $wpdb->get_results("SELECT * FROM $tabla ORDER BY id DESC");
    ?>
    <h2>Listado de Animales</h2>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Caravana</th>
                <th>Raza</th>
                <th>Tipo</th>
                <th>F. Nacimiento</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($resultados): ?>
                <?php foreach ($resultados as $fila):
                    $url_edit = "?page=vacunos_dashboard&action=edit&id=" . $fila->id;
                    $url_del  = "?page=vacunos_dashboard&action=delete&id=" . $fila->id;
                ?>
                    <tr>
                        <td><?php echo $fila->id; ?></td>
                        <td><?php echo esc_html($fila->caravana); ?></td>
                        <td><?php echo esc_html($fila->raza); ?></td>
                        <td><?php echo esc_html($fila->tipo); ?></td>
                        <td><?php echo esc_html($fila->fecha_nacimiento); ?></td>
                        <td>
                            <a href="<?php echo $url_edit; ?>" class="button">Editar</a>
                            <a href="<?php echo $url_del; ?>" class="button" style="color:red;" onclick="return confirm('¿Desea borrar este animal?')">Eliminar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">No hay registros.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
<?php
}
