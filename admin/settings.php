<?php
/**
 * Página de configuración del plugin
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Procesar formulario de prueba de email
if (isset($_POST['test_email']) && wp_verify_nonce($_POST['test_email_nonce'], 'appointment_test_email_nonce')) {
    $test_email = sanitize_email($_POST['test_email_address']);
    
    if (is_email($test_email)) {
        $subject = 'Prueba de Email - Appointment Ingrid';
        $message = '
        <!DOCTYPE html>
        <html>
        <head><meta charset="UTF-8"></head>
        <body style="font-family: Arial, sans-serif; padding: 20px; background-color: #f5f5f5;">
            <div style="max-width: 600px; margin: 0 auto; background-color: white; padding: 30px; border-radius: 8px;">
                <h2 style="color: #667eea;">✅ Prueba de Email Exitosa</h2>
                <p>Este es un email de prueba desde el plugin <strong>Appointment Ingrid</strong>.</p>
                <p>Si recibes este mensaje, significa que tu configuración SMTP/Mailgun está funcionando correctamente.</p>
                <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
                <p style="color: #666; font-size: 12px;">
                    Enviado desde: ' . get_bloginfo('name') . '<br>
                    Fecha: ' . date_i18n('d/m/Y H:i:s') . '
                </p>
            </div>
        </body>
        </html>';
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        );
        
        $result = wp_mail($test_email, $subject, $message, $headers);
        
        if ($result) {
            echo '<div class="notice notice-success"><p>✅ ' . __('Email de prueba enviado exitosamente a:', 'appointment-ingrid') . ' <strong>' . esc_html($test_email) . '</strong>. ' . __('Revisa tu bandeja de entrada (y spam).', 'appointment-ingrid') . '</p></div>';
            error_log('Appointment Ingrid: Email de prueba enviado exitosamente a ' . $test_email);
        } else {
            echo '<div class="notice notice-error"><p>❌ ' . __('Error al enviar el email de prueba. Verifica tu configuración SMTP/Mailgun.', 'appointment-ingrid') . '</p></div>';
            error_log('Appointment Ingrid: Error al enviar email de prueba a ' . $test_email);
        }
    } else {
        echo '<div class="notice notice-error"><p>' . __('El email ingresado no es válido.', 'appointment-ingrid') . '</p></div>';
    }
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
    update_option('appointment_ingrid_admin_notification_emails', sanitize_textarea_field($_POST['admin_notification_emails']));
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
$admin_notification_emails = get_option('appointment_ingrid_admin_notification_emails', get_option('admin_email'));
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
                        <p class="description"><?php _e('Email principal del administrador.', 'appointment-ingrid'); ?></p>
                    </td>
                </tr>
                
                <!-- Emails de notificación para administradores -->
                <tr>
                    <th scope="row">
                        <label for="admin_notification_emails"><?php _e('Emails de notificación', 'appointment-ingrid'); ?></label>
                    </th>
                    <td>
                        <textarea name="admin_notification_emails" id="admin_notification_emails" rows="3" class="large-text"><?php echo esc_textarea($admin_notification_emails); ?></textarea>
                        <p class="description">
                            <strong>⚠️ IMPORTANTE:</strong> <?php _e('Estos son los emails que recibirán notificaciones cuando se registre una nueva cita.', 'appointment-ingrid'); ?><br>
                            <?php _e('Ingresa los emails separados por comas. Ejemplo: admin1@ejemplo.com, admin2@ejemplo.com', 'appointment-ingrid'); ?><br>
                            <strong><?php _e('NO se envían emails a los usuarios/clientes.', 'appointment-ingrid'); ?></strong>
                        </p>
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
        
        <h2><?php _e('Shortcodes', 'appointment-ingrid'); ?></h2>
        <table class="form-table">
            <tbody>
                <tr>
                    <th scope="row"><?php _e('Formulario de Citas', 'appointment-ingrid'); ?></th>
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
                <tr>
                    <th scope="row"><?php _e('Calendario Público de Gestión', 'appointment-ingrid'); ?></th>
                    <td>
                        <code>[ingrid_calendar]</code>
                        <p class="description"><?php _e('Muestra el calendario de gestión de slots en una página pública (requiere login independiente).', 'appointment-ingrid'); ?></p>
                        
                        <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; margin-top: 10px;">
                            <strong>💡 Recomendación:</strong><br>
                            <?php _e('Crea una página llamada "Ingrid Calendar" con slug "/ingrid-calendar" y agrega este shortcode para tener un calendario público de gestión.', 'appointment-ingrid'); ?>
                            <br><br>
                            <strong><?php _e('Credenciales por defecto:', 'appointment-ingrid'); ?></strong><br>
                            <?php _e('Usuario: admin | Contraseña: ingrid2025#', 'appointment-ingrid'); ?>
                            <br><br>
                            <a href="<?php echo esc_url(APPOINTMENT_INGRID_PLUGIN_URL . 'CALENDARIO-PUBLICO.md'); ?>" target="_blank" style="color: #0073aa;">
                                📖 <?php _e('Ver documentación completa', 'appointment-ingrid'); ?>
                            </a>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <?php submit_button(__('Guardar configuración', 'appointment-ingrid')); ?>
    </form>
    
    <!-- Sección de prueba de email -->
    <hr style="margin: 40px 0;">
    <h2><?php _e('🧪 Prueba de Envío de Email (SMTP/Mailgun)', 'appointment-ingrid'); ?></h2>
    <p><?php _e('Usa esta herramienta para verificar que tu configuración SMTP/Mailgun está funcionando correctamente.', 'appointment-ingrid'); ?></p>
    
    <form method="post" action="" style="background: #fff; padding: 20px; border: 1px solid #ccc; border-radius: 5px; max-width: 600px;">
        <?php wp_nonce_field('appointment_test_email_nonce', 'test_email_nonce'); ?>
        
        <table class="form-table">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="test_email_address"><?php _e('Email de prueba', 'appointment-ingrid'); ?></label>
                    </th>
                    <td>
                        <input type="email" name="test_email_address" id="test_email_address" class="regular-text" value="<?php echo esc_attr($admin_notification_emails); ?>" required>
                        <p class="description"><?php _e('Ingresa el email donde quieres recibir el mensaje de prueba.', 'appointment-ingrid'); ?></p>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <input type="submit" name="test_email" class="button button-secondary" value="<?php _e('📧 Enviar Email de Prueba', 'appointment-ingrid'); ?>">
        
        <div style="margin-top: 15px; padding: 12px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 4px;">
            <strong>💡 <?php _e('Notas importantes:', 'appointment-ingrid'); ?></strong>
            <ul style="margin: 10px 0 0 0; padding-left: 20px;">
                <li><?php _e('Si no recibes el email, revisa tu carpeta de spam/correo no deseado.', 'appointment-ingrid'); ?></li>
                <li><?php _e('Si el email no llega, verifica que tu plugin SMTP (ej. WP Mail SMTP, Post SMTP) esté correctamente configurado con Mailgun.', 'appointment-ingrid'); ?></li>
                <li><?php _e('Puedes revisar los logs de error de WordPress en wp-content/debug.log si tienes WP_DEBUG activado.', 'appointment-ingrid'); ?></li>
            </ul>
        </div>
    </form>
    
    <!-- Información de debugging -->
    <hr style="margin: 40px 0;">
    <h2><?php _e('📋 Información de Debugging', 'appointment-ingrid'); ?></h2>
    <div style="background: #f8f9fa; padding: 20px; border: 1px solid #ddd; border-radius: 5px; font-family: monospace; font-size: 12px; max-width: 800px;">
        <p><strong><?php _e('Email del administrador de WordPress:', 'appointment-ingrid'); ?></strong> <?php echo esc_html(get_option('admin_email')); ?></p>
        <p><strong><?php _e('Emails configurados para notificaciones:', 'appointment-ingrid'); ?></strong> <?php echo esc_html($admin_notification_emails ? $admin_notification_emails : 'No configurado'); ?></p>
        <p><strong><?php _e('Nombre del sitio:', 'appointment-ingrid'); ?></strong> <?php echo esc_html(get_bloginfo('name')); ?></p>
        <p><strong><?php _e('Función de mail:', 'appointment-ingrid'); ?></strong> <?php echo function_exists('wp_mail') ? '✅ wp_mail() disponible' : '❌ wp_mail() no disponible'; ?></p>
        <p style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
            <strong><?php _e('Para ver logs detallados:', 'appointment-ingrid'); ?></strong><br>
            <?php _e('Los mensajes de log se guardan en el error log de PHP. Busca mensajes que comiencen con "Appointment Ingrid:".', 'appointment-ingrid'); ?>
        </p>
    </div>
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
