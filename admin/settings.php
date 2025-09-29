<?php
/**
 * Página de configuración del plugin
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Procesar formulario de configuración
if (isset($_POST['submit']) && wp_verify_nonce($_POST['settings_nonce'], 'appointment_settings_nonce')) {
    // Guardar configuraciones
    $working_hours = array();
    for ($day = 0; $day <= 6; $day++) {
        if (isset($_POST["day_{$day}_enabled"])) {
            $working_hours[$day] = array(
                'start' => intval($_POST["day_{$day}_start"]),
                'end' => intval($_POST["day_{$day}_end"])
            );
        } else {
            $working_hours[$day] = null;
        }
    }
    
    update_option('appointment_ingrid_working_hours', $working_hours);
    update_option('appointment_ingrid_slot_duration', intval($_POST['slot_duration']));
    update_option('appointment_ingrid_advance_days', intval($_POST['advance_days']));
    update_option('appointment_ingrid_admin_email', sanitize_email($_POST['admin_email']));
    update_option('appointment_ingrid_confirmation_email', sanitize_text_field($_POST['confirmation_email']));
    
    echo '<div class="notice notice-success"><p>' . __('Configuración guardada exitosamente.', 'appointment-ingrid') . '</p></div>';
}

// Obtener configuraciones actuales
$working_hours = get_option('appointment_ingrid_working_hours', array(
    1 => array('start' => 9, 'end' => 18),
    2 => array('start' => 9, 'end' => 18),
    3 => array('start' => 9, 'end' => 18),
    4 => array('start' => 9, 'end' => 18),
    5 => array('start' => 9, 'end' => 18),
    6 => array('start' => 9, 'end' => 15),
    0 => null
));

$slot_duration = get_option('appointment_ingrid_slot_duration', 45);
$advance_days = get_option('appointment_ingrid_advance_days', 1);
$admin_email = get_option('appointment_ingrid_admin_email', get_option('admin_email'));
$confirmation_email = get_option('appointment_ingrid_confirmation_email', 'yes');

$day_names = array(
    0 => __('Domingo', 'appointment-ingrid'),
    1 => __('Lunes', 'appointment-ingrid'),
    2 => __('Martes', 'appointment-ingrid'),
    3 => __('Miércoles', 'appointment-ingrid'),
    4 => __('Jueves', 'appointment-ingrid'),
    5 => __('Viernes', 'appointment-ingrid'),
    6 => __('Sábado', 'appointment-ingrid')
);
?>

<div class="wrap">
    <h1><?php _e('Configuración - Citas Ingrid', 'appointment-ingrid'); ?></h1>
    
    <form method="post" action="">
        <?php wp_nonce_field('appointment_settings_nonce', 'settings_nonce'); ?>
        
        <table class="form-table">
            <tbody>
                <!-- Horarios de trabajo -->
                <tr>
                    <th scope="row"><?php _e('Horarios de trabajo', 'appointment-ingrid'); ?></th>
                    <td>
                        <table class="widefat">
                            <thead>
                                <tr>
                                    <th><?php _e('Día', 'appointment-ingrid'); ?></th>
                                    <th><?php _e('Activo', 'appointment-ingrid'); ?></th>
                                    <th><?php _e('Hora inicio', 'appointment-ingrid'); ?></th>
                                    <th><?php _e('Hora fin', 'appointment-ingrid'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($day = 0; $day <= 6; $day++): ?>
                                    <tr>
                                        <td><strong><?php echo $day_names[$day]; ?></strong></td>
                                        <td>
                                            <input type="checkbox" 
                                                   name="day_<?php echo $day; ?>_enabled" 
                                                   value="1" 
                                                   <?php checked(!is_null($working_hours[$day])); ?>
                                                   onchange="toggleDaySettings(<?php echo $day; ?>)">
                                        </td>
                                        <td>
                                            <select name="day_<?php echo $day; ?>_start" id="day_<?php echo $day; ?>_start" <?php disabled(is_null($working_hours[$day])); ?>>
                                                <?php for ($hour = 0; $hour <= 23; $hour++): ?>
                                                    <option value="<?php echo $hour; ?>" <?php selected(isset($working_hours[$day]['start']) ? $working_hours[$day]['start'] : 9, $hour); ?>>
                                                        <?php echo sprintf('%02d:00', $hour); ?>
                                                    </option>
                                                <?php endfor; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <select name="day_<?php echo $day; ?>_end" id="day_<?php echo $day; ?>_end" <?php disabled(is_null($working_hours[$day])); ?>>
                                                <?php for ($hour = 1; $hour <= 24; $hour++): ?>
                                                    <option value="<?php echo $hour; ?>" <?php selected(isset($working_hours[$day]['end']) ? $working_hours[$day]['end'] : 18, $hour); ?>>
                                                        <?php echo sprintf('%02d:00', $hour); ?>
                                                    </option>
                                                <?php endfor; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                        <p class="description"><?php _e('Configura los días y horarios en que aceptas citas.', 'appointment-ingrid'); ?></p>
                    </td>
                </tr>
                
                <!-- Duración de cita -->
                <tr>
                    <th scope="row">
                        <label for="slot_duration"><?php _e('Duración de cita (minutos)', 'appointment-ingrid'); ?></label>
                    </th>
                    <td>
                        <select name="slot_duration" id="slot_duration">
                            <option value="30" <?php selected($slot_duration, 30); ?>>30 <?php _e('minutos', 'appointment-ingrid'); ?></option>
                            <option value="45" <?php selected($slot_duration, 45); ?>>45 <?php _e('minutos', 'appointment-ingrid'); ?></option>
                            <option value="60" <?php selected($slot_duration, 60); ?>>60 <?php _e('minutos', 'appointment-ingrid'); ?></option>
                            <option value="90" <?php selected($slot_duration, 90); ?>>90 <?php _e('minutos', 'appointment-ingrid'); ?></option>
                            <option value="120" <?php selected($slot_duration, 120); ?>>120 <?php _e('minutos', 'appointment-ingrid'); ?></option>
                        </select>
                        <p class="description"><?php _e('Duración de cada cita en minutos.', 'appointment-ingrid'); ?></p>
                    </td>
                </tr>
                
                <!-- Días de anticipación -->
                <tr>
                    <th scope="row">
                        <label for="advance_days"><?php _e('Días de anticipación mínima', 'appointment-ingrid'); ?></label>
                    </th>
                    <td>
                        <input type="number" name="advance_days" id="advance_days" value="<?php echo esc_attr($advance_days); ?>" min="0" max="30" class="small-text">
                        <p class="description"><?php _e('Número mínimo de días de anticipación requeridos para reservar una cita.', 'appointment-ingrid'); ?></p>
                    </td>
                </tr>
                
                <!-- Email del administrador -->
                <tr>
                    <th scope="row">
                        <label for="admin_email"><?php _e('Email del administrador', 'appointment-ingrid'); ?></label>
                    </th>
                    <td>
                        <input type="email" name="admin_email" id="admin_email" value="<?php echo esc_attr($admin_email); ?>" class="regular-text">
                        <p class="description"><?php _e('Email donde se enviarán las notificaciones de nuevas citas.', 'appointment-ingrid'); ?></p>
                    </td>
                </tr>
                
                <!-- Email de confirmación -->
                <tr>
                    <th scope="row"><?php _e('Email de confirmación', 'appointment-ingrid'); ?></th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="radio" name="confirmation_email" value="yes" <?php checked($confirmation_email, 'yes'); ?>>
                                <?php _e('Enviar email de confirmación automático', 'appointment-ingrid'); ?>
                            </label><br>
                            <label>
                                <input type="radio" name="confirmation_email" value="no" <?php checked($confirmation_email, 'no'); ?>>
                                <?php _e('No enviar email automático', 'appointment-ingrid'); ?>
                            </label>
                        </fieldset>
                        <p class="description"><?php _e('Decide si enviar automáticamente un email de confirmación al cliente.', 'appointment-ingrid'); ?></p>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <h2><?php _e('Shortcode', 'appointment-ingrid'); ?></h2>
        <table class="form-table">
            <tbody>
                <tr>
                    <th scope="row"><?php _e('Código para insertar', 'appointment-ingrid'); ?></th>
                    <td>
                        <code>[appointment_booking]</code>
                        <p class="description"><?php _e('Copia este shortcode en cualquier página o entrada donde quieras mostrar el formulario de citas.', 'appointment-ingrid'); ?></p>
                        
                        <h4><?php _e('Opciones del shortcode:', 'appointment-ingrid'); ?></h4>
                        <ul>
                            <li><code>[appointment_booking button_text="Reservar mi cita"]</code> - <?php _e('Personalizar texto del botón', 'appointment-ingrid'); ?></li>
                            <li><code>[appointment_booking button_class="mi-clase-css"]</code> - <?php _e('Agregar clase CSS personalizada', 'appointment-ingrid'); ?></li>
                        </ul>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <?php submit_button(__('Guardar configuración', 'appointment-ingrid')); ?>
    </form>
</div>

<script>
function toggleDaySettings(day) {
    var checkbox = document.querySelector('input[name="day_' + day + '_enabled"]');
    var startSelect = document.getElementById('day_' + day + '_start');
    var endSelect = document.getElementById('day_' + day + '_end');
    
    if (checkbox.checked) {
        startSelect.disabled = false;
        endSelect.disabled = false;
    } else {
        startSelect.disabled = true;
        endSelect.disabled = true;
    }
}
</script>

<style>
.form-table th {
    width: 200px;
}

.widefat th,
.widefat td {
    padding: 8px 10px;
}

code {
    background: #f1f1f1;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: Consolas, Monaco, monospace;
}
</style>
