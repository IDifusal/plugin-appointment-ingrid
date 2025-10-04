<?php
/**
 * Plugin Name: Appointment Ingrid
 * Plugin URI: https://github.com/difusal/plugin-appointment-ingrid
 * Description: Plugin sencillo para gestionar citas con interfaz tipo Calendly. Permite a los usuarios reservar citas de 45 minutos con formulario completo de datos. Incluye gestión manual de slots con FullCalendar.
 * Version: 1.0.17
 * Author: Difusal
 * License: GPL v2 or later
 * Text Domain: appointment-ingrid
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes del plugin
define('APPOINTMENT_INGRID_VERSION', '1.0.12');
define('APPOINTMENT_INGRID_PLUGIN_URL', plugin_dir_url(__FILE__));
define('APPOINTMENT_INGRID_PLUGIN_PATH', plugin_dir_path(__FILE__));

/**
 * Clase principal del plugin
 */
class AppointmentIngrid {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_action('wp_ajax_save_appointment', array($this, 'save_appointment'));
        add_action('wp_ajax_nopriv_save_appointment', array($this, 'save_appointment'));
        add_action('wp_ajax_change_appointment_status', array($this, 'change_appointment_status'));
        add_action('wp_ajax_get_appointment_details', array($this, 'get_appointment_details'));
        add_action('wp_ajax_check_slot_availability', array($this, 'check_slot_availability'));
        add_action('wp_ajax_nopriv_check_slot_availability', array($this, 'check_slot_availability'));
        
        // AJAX handlers para calendar-admin (admin y público)
        add_action('wp_ajax_toggle_blocked_slot', array($this, 'toggle_blocked_slot'));
        add_action('wp_ajax_nopriv_toggle_blocked_slot', array($this, 'toggle_blocked_slot'));
        add_action('wp_ajax_get_blocked_slots', array($this, 'get_blocked_slots'));
        add_action('wp_ajax_nopriv_get_blocked_slots', array($this, 'get_blocked_slots'));
        add_action('wp_ajax_get_appointments_for_calendar', array($this, 'get_appointments_for_calendar'));
        add_action('wp_ajax_nopriv_get_appointments_for_calendar', array($this, 'get_appointments_for_calendar'));
        
        // Verificar actualizaciones de base de datos
        add_action('plugins_loaded', array($this, 'check_db_update'));
        
        // Hooks de activación y desactivación
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Inicializar el plugin
     */
    public function init() {
        
        // Registrar shortcodes
        add_shortcode('appointment_booking', array($this, 'appointment_shortcode'));
        add_shortcode('ingrid_calendar', array($this, 'public_calendar_shortcode'));
        
        // Agregar botón al editor
        add_action('media_buttons', array($this, 'add_appointment_button'));
    }
    
    /**
     * Encolar scripts y estilos
     */
    public function enqueue_scripts() {
        // Cargar en todas las páginas para botones globales
        if (is_admin()) return; // No cargar en admin
        
        // CSS del plugin
        wp_enqueue_style(
            'appointment-ingrid-style',
            APPOINTMENT_INGRID_PLUGIN_URL . 'assets/css/appointment-style.css',
            array(),
            APPOINTMENT_INGRID_VERSION
        );
        
        // JavaScript del plugin
        wp_enqueue_script(
            'appointment-ingrid-script',
            APPOINTMENT_INGRID_PLUGIN_URL . 'assets/js/appointment-script.js',
            array('jquery'),
            APPOINTMENT_INGRID_VERSION,
            true
        );
        
        // Bootstrap Icons
        wp_enqueue_style(
            'bootstrap-icons',
            'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css',
            array(),
            '1.11.0'
        );
        
        // Localizar script para AJAX
        wp_localize_script('appointment-ingrid-script', 'appointment_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('appointment_nonce'),
            'strings' => array(
                'error_saving' => __('Error al guardar la cita. Inténtalo de nuevo.', 'appointment-ingrid'),
                'success_saved' => __('¡Cita guardada exitosamente!', 'appointment-ingrid'),
            )
        ));
    }
    
    /**
     * Agregar menú de administración
     */
    public function admin_menu() {
        add_menu_page(
            __('Citas Ingrid', 'appointment-ingrid'),
            __('Citas', 'appointment-ingrid'),
            'manage_options',
            'appointment-ingrid',
            array($this, 'admin_page'),
            'dashicons-calendar-alt',
            30
        );
        
        add_submenu_page(
            'appointment-ingrid',
            __('Todas las Citas', 'appointment-ingrid'),
            __('Todas las Citas', 'appointment-ingrid'),
            'manage_options',
            'appointment-ingrid',
            array($this, 'admin_page')
        );
        
        add_submenu_page(
            'appointment-ingrid',
            __('Configuración', 'appointment-ingrid'),
            __('Configuración', 'appointment-ingrid'),
            'manage_options',
            'appointment-ingrid-settings',
            array($this, 'settings_page')
        );
        
        add_submenu_page(
            'appointment-ingrid',
            __('Gestión de Slots', 'appointment-ingrid'),
            __('Gestión de Slots', 'appointment-ingrid'),
            'manage_options',
            'appointment-ingrid-calendar',
            array($this, 'calendar_admin_page')
        );
    }
    
    /**
     * Shortcode para mostrar el formulario de citas
     */
    public function appointment_shortcode($atts) {
        $atts = shortcode_atts(array(
            'button_text' => __('Reservar Cita', 'appointment-ingrid'),
            'button_class' => 'btn-appointment-trigger'
        ), $atts);
        
        ob_start();
        ?>
        <div class="appointment-ingrid-container">
            <button id="appointment-trigger" class="appointment-button <?php echo esc_attr($atts['button_class']); ?>">
                <i class="bi bi-calendar-plus"></i>
                <?php echo esc_html($atts['button_text']); ?>
            </button>
            
            <?php $this->render_appointment_modal(); ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode para mostrar el calendario público de gestión
     */
    public function public_calendar_shortcode($atts) {
        ob_start();
        include APPOINTMENT_INGRID_PLUGIN_PATH . 'templates/public-calendar.php';
        return ob_get_clean();
    }
    
    /**
     * Renderizar el modal de citas
     */
    private function render_appointment_modal() {
        include APPOINTMENT_INGRID_PLUGIN_PATH . 'templates/appointment-modal.php';
    }
    
    /**
     * Agregar botón al editor de WordPress
     */
    public function add_appointment_button() {
        echo '<button type="button" class="button" onclick="insertAppointmentShortcode()">
                <i class="bi bi-calendar-plus"></i> ' . __('Agregar Formulario de Citas', 'appointment-ingrid') . '
              </button>';
        
        echo '<script>
                function insertAppointmentShortcode() {
                    if (typeof wp !== "undefined" && wp.media && wp.media.editor) {
                        wp.media.editor.insert("[appointment_booking]");
                    } else {
                        // Fallback para editor clásico
                        var editor = document.getElementById("content");
                        if (editor) {
                            editor.value += "[appointment_booking]";
                        }
                    }
                }
              </script>';
    }
    
    /**
     * Página de administración principal
     */
    public function admin_page() {
        include APPOINTMENT_INGRID_PLUGIN_PATH . 'admin/appointments-list.php';
    }
    
    /**
     * Página de configuración
     */
    public function settings_page() {
        include APPOINTMENT_INGRID_PLUGIN_PATH . 'admin/settings.php';
    }
    
    /**
     * Página de administración del calendario
     */
    public function calendar_admin_page() {
        include APPOINTMENT_INGRID_PLUGIN_PATH . 'admin/calendar-admin.php';
    }
    
    /**
     * Guardar cita via AJAX
     */
    public function save_appointment() {
        // Verificar nonce
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_nonce')) {
            wp_die(__('Error de seguridad', 'appointment-ingrid'));
        }
        
        // Sanitizar datos
        $appointment_data = array(
            'appointment_date' => sanitize_text_field($_POST['date']),
            'appointment_time' => sanitize_text_field($_POST['time']),
            'full_name' => sanitize_text_field($_POST['fullName']),
            'email' => sanitize_email($_POST['email']),
            'phone' => sanitize_text_field($_POST['phone']),
            'street' => sanitize_text_field($_POST['street']),
            'city' => sanitize_text_field($_POST['city']),
            'state' => sanitize_text_field($_POST['state']),
            'zip_code' => sanitize_text_field($_POST['zipCode']),
            'company' => sanitize_text_field($_POST['company']),
            'message' => sanitize_textarea_field($_POST['message']),
            'status' => 'pending',
            'created_at' => current_time('mysql')
        );
        
        // Validar campos requeridos
        $required_fields = array('appointment_date', 'appointment_time', 'full_name', 'email', 'phone', 'street', 'city', 'state', 'zip_code');
        foreach ($required_fields as $field) {
            if (empty($appointment_data[$field])) {
                wp_send_json_error(__('Todos los campos requeridos deben ser completados.', 'appointment-ingrid'));
            }
        }
        
        // Validar email
        if (!is_email($appointment_data['email'])) {
            wp_send_json_error(__('El email no es válido.', 'appointment-ingrid'));
        }
        
        // Verificar que el slot no esté ocupado
        global $wpdb;
        $table_name = $wpdb->prefix . 'appointment_ingrid';
        $blocked_slots_table = $wpdb->prefix . 'appointment_ingrid_blocked_slots';
        
        // Verificar si hay una cita existente (pending o confirmed)
        $existing_appointment = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_name WHERE appointment_date = %s AND appointment_time = %s AND status IN ('pending', 'confirmed')",
            $appointment_data['appointment_date'],
            $appointment_data['appointment_time']
        ));
        
        if ($existing_appointment) {
            wp_send_json_error(__('Lo sentimos, este horario ya no está disponible. Por favor selecciona otro.', 'appointment-ingrid'));
        }
        
        // Verificar si el slot está bloqueado manualmente por el administrador
        $blocked_slot = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $blocked_slots_table WHERE slot_date = %s AND slot_time = %s",
            $appointment_data['appointment_date'],
            $appointment_data['appointment_time']
        ));
        
        if ($blocked_slot) {
            wp_send_json_error(__('Lo sentimos, este horario está bloqueado y no está disponible. Por favor selecciona otro.', 'appointment-ingrid'));
        }
        
        $result = $wpdb->insert($table_name, $appointment_data);
        
        if ($result === false) {
            wp_send_json_error(__('Error al guardar la cita en la base de datos.', 'appointment-ingrid'));
        }
        
        // TODO: Email de confirmación comentado - Se enviará después de confirmar el pago manualmente
        // $this->send_confirmation_email($appointment_data);
        
        // Enviar notificación a los administradores
        $this->send_admin_notification($appointment_data, $wpdb->insert_id);
        
        wp_send_json_success(array(
            'message' => __('Cita guardada exitosamente.', 'appointment-ingrid'),
            'appointment_id' => $wpdb->insert_id
        ));
    }
    
    /**
     * Enviar email de confirmación
     */
    private function send_confirmation_email($appointment_data) {
        $to = $appointment_data['email'];
        $subject = __('Confirmación de Cita - Ingrid', 'appointment-ingrid');
        
        $message = sprintf(
            __('Hola %s,\n\nTu cita ha sido confirmada para el %s a las %s.\n\nDetalles:\nNombre: %s\nEmail: %s\nTeléfono: %s\nDirección: %s, %s, %s %s\n\n¡Gracias por elegirnos!', 'appointment-ingrid'),
            $appointment_data['full_name'],
            $appointment_data['appointment_date'],
            $appointment_data['appointment_time'],
            $appointment_data['full_name'],
            $appointment_data['email'],
            $appointment_data['phone'],
            $appointment_data['street'],
            $appointment_data['city'],
            $appointment_data['state'],
            $appointment_data['zip_code']
        );
        
        wp_mail($to, $subject, $message);
    }
    
    /**
     * Enviar notificación a administradores
     */
    private function send_admin_notification($appointment_data, $appointment_id) {
        // Obtener emails de notificación del campo configurado en el dashboard
        $notification_emails = get_option('appointment_ingrid_admin_notification_emails', '');
        
        // Si no hay emails configurados, usar el email del administrador de WordPress
        if (empty($notification_emails)) {
            $notification_emails = get_option('admin_email');
        }
        
        // Convertir string de emails separados por comas a array
        $emails = array_map('trim', explode(',', $notification_emails));
        $emails = array_filter($emails, 'is_email'); // Filtrar solo emails válidos
        
        if (empty($emails)) {
            // Log de error si no hay emails válidos
            error_log('Appointment Ingrid: No hay emails válidos configurados para notificaciones');
            return;
        }
        
        // Log para debugging
        error_log('Appointment Ingrid: Enviando notificación a: ' . implode(', ', $emails));
        
        $subject = __('Nueva Cita Recibida - Appointment Ingrid', 'appointment-ingrid');
        
        // Formatear fecha y hora
        $formatted_date = date_i18n('l, d \d\e F \d\e Y', strtotime($appointment_data['appointment_date']));
        $formatted_time = date('H:i', strtotime($appointment_data['appointment_time']));
        
        // URL del panel de administración
        $admin_url = admin_url('admin.php?page=appointment-ingrid');
        
        // Construir el mensaje HTML
        $message = $this->get_admin_email_template($appointment_data, $appointment_id, $formatted_date, $formatted_time, $admin_url);
        
        // Obtener el email del remitente (From)
        // Si tienes configurado SMTP/Mailgun, usa ese email, sino usa el admin_email
        $from_email = get_option('admin_email');
        $from_name = get_bloginfo('name');
        
        // Configurar headers para HTML y mejor compatibilidad con SMTP
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <' . $from_email . '>',
        );
        
        // Contador de emails enviados exitosamente
        $sent_count = 0;
        $failed_emails = array();
        
        // Enviar email a cada administrador
        foreach ($emails as $email) {
            $result = wp_mail($email, $subject, $message, $headers);
            
            if ($result) {
                $sent_count++;
                error_log('Appointment Ingrid: Email enviado exitosamente a ' . $email);
            } else {
                $failed_emails[] = $email;
                error_log('Appointment Ingrid: Error al enviar email a ' . $email);
            }
        }
        
        // Log final
        if ($sent_count > 0) {
            error_log('Appointment Ingrid: ' . $sent_count . ' notificación(es) enviada(s) exitosamente');
        }
        
        if (!empty($failed_emails)) {
            error_log('Appointment Ingrid: Error al enviar a: ' . implode(', ', $failed_emails));
        }
    }
    
    /**
     * Obtener template HTML para email de administrador
     */
    private function get_admin_email_template($data, $id, $formatted_date, $formatted_time, $admin_url) {
        $company_message = !empty($data['company']) ? '<tr><td style="padding: 10px 0; border-bottom: 1px solid #e1e8ed;"><strong style="color: #5a7184;">Empresa:</strong></td><td style="padding: 10px 0; border-bottom: 1px solid #e1e8ed; color: #2c3e50;">' . esc_html($data['company']) . '</td></tr>' : '';
        $message_content = !empty($data['message']) ? '<div style="margin-top: 25px; padding: 20px; background-color: #f8f9fa; border-left: 4px solid #667eea; border-radius: 4px;"><p style="margin: 0 0 8px 0; color: #5a7184; font-weight: 600; font-size: 14px;">MENSAJE DEL CLIENTE:</p><p style="margin: 0; color: #2c3e50; line-height: 1.6;">' . nl2br(esc_html($data['message'])) . '</p></div>' : '';
        
        return '
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Nueva Cita</title>
        </head>
        <body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; background-color: #f5f7fa; line-height: 1.6;">
            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f5f7fa; padding: 40px 20px;">
                <tr>
                    <td align="center">
                        <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07); overflow: hidden;">
                            
                            <!-- Header -->
                            <tr>
                                <td style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px 30px; text-align: center;">
                                    <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: 700; letter-spacing: -0.5px;">
                                        🎉 Nueva Cita Recibida
                                    </h1>
                                    <p style="margin: 10px 0 0 0; color: #e8eaf6; font-size: 14px; font-weight: 500;">
                                        Cita #' . esc_html($id) . '
                                    </p>
                                </td>
                            </tr>
                            
                            <!-- Alert Badge -->
                            <tr>
                                <td style="padding: 25px 30px 0 30px;">
                                    <div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px 20px; border-radius: 6px; margin-bottom: 20px;">
                                        <p style="margin: 0; color: #856404; font-size: 14px; font-weight: 600;">
                                            ⚠️ Acción requerida: Esta cita necesita confirmación
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Date and Time Section -->
                            <tr>
                                <td style="padding: 0 30px 25px 30px;">
                                    <table width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td width="50%" style="padding-right: 10px;">
                                                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 8px; text-align: center;">
                                                    <p style="margin: 0 0 5px 0; color: #e8eaf6; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Fecha</p>
                                                    <p style="margin: 0; color: #ffffff; font-size: 16px; font-weight: 700;">📅 ' . esc_html($formatted_date) . '</p>
                                                </div>
                                            </td>
                                            <td width="50%" style="padding-left: 10px;">
                                                <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding: 20px; border-radius: 8px; text-align: center;">
                                                    <p style="margin: 0 0 5px 0; color: #fff5f7; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Hora</p>
                                                    <p style="margin: 0; color: #ffffff; font-size: 16px; font-weight: 700;">🕐 ' . esc_html($formatted_time) . '</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            
                            <!-- Client Information -->
                            <tr>
                                <td style="padding: 0 30px 25px 30px;">
                                    <h2 style="margin: 0 0 20px 0; color: #2c3e50; font-size: 20px; font-weight: 700; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                                        👤 Información del Cliente
                                    </h2>
                                    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                        <tr>
                                            <td style="padding: 10px 0; border-bottom: 1px solid #e1e8ed;">
                                                <strong style="color: #5a7184;">Nombre:</strong>
                                            </td>
                                            <td style="padding: 10px 0; border-bottom: 1px solid #e1e8ed; color: #2c3e50;">
                                                ' . esc_html($data['full_name']) . '
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 10px 0; border-bottom: 1px solid #e1e8ed;">
                                                <strong style="color: #5a7184;">Email:</strong>
                                            </td>
                                            <td style="padding: 10px 0; border-bottom: 1px solid #e1e8ed;">
                                                <a href="mailto:' . esc_attr($data['email']) . '" style="color: #667eea; text-decoration: none; font-weight: 600;">' . esc_html($data['email']) . '</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 10px 0; border-bottom: 1px solid #e1e8ed;">
                                                <strong style="color: #5a7184;">Teléfono:</strong>
                                            </td>
                                            <td style="padding: 10px 0; border-bottom: 1px solid #e1e8ed;">
                                                <a href="tel:' . esc_attr($data['phone']) . '" style="color: #667eea; text-decoration: none; font-weight: 600;">' . esc_html($data['phone']) . '</a>
                                            </td>
                                        </tr>
                                        ' . $company_message . '
                                    </table>
                                </td>
                            </tr>
                            
                            <!-- Address Section -->
                            <tr>
                                <td style="padding: 0 30px 25px 30px;">
                                    <h2 style="margin: 0 0 15px 0; color: #2c3e50; font-size: 20px; font-weight: 700; border-bottom: 2px solid #667eea; padding-bottom: 10px;">
                                        📍 Dirección
                                    </h2>
                                    <div style="background-color: #f8f9fa; padding: 15px 20px; border-radius: 8px; border-left: 4px solid #667eea;">
                                        <p style="margin: 0; color: #2c3e50; line-height: 1.8;">
                                            ' . esc_html($data['street']) . '<br>
                                            ' . esc_html($data['city']) . ', ' . esc_html($data['state']) . ' ' . esc_html($data['zip_code']) . '
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            
                            <!-- Message Section (if exists) -->
                            ' . ($message_content ? '<tr><td style="padding: 0 30px 25px 30px;">' . $message_content . '</td></tr>' : '') . '
                            
                            <!-- Action Button -->
                            <tr>
                                <td style="padding: 0 30px 35px 30px; text-align: center;">
                                    <a href="' . esc_url($admin_url) . '" style="display: inline-block; padding: 16px 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 16px; letter-spacing: 0.5px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4); transition: all 0.3s ease;">
                                        📋 Ver Panel de Citas
                                    </a>
                                </td>
                            </tr>
                            
                            <!-- Footer -->
                            <tr>
                                <td style="background-color: #f8f9fa; padding: 25px 30px; text-align: center; border-top: 1px solid #e1e8ed;">
                                    <p style="margin: 0 0 8px 0; color: #5a7184; font-size: 13px;">
                                        Este es un email automático de notificación
                                    </p>
                                    <p style="margin: 0; color: #95a5a6; font-size: 12px;">
                                        <strong>' . get_bloginfo('name') . '</strong> - Appointment Ingrid Plugin
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>';
    }
    
    /**
     * Cambiar estado de cita (AJAX)
     */
    public function change_appointment_status() {
        // Verificar nonce
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_admin_nonce')) {
            wp_send_json_error(__('Error de seguridad', 'appointment-ingrid'));
        }
        
        // Verificar permisos
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('No tienes permisos para realizar esta acción', 'appointment-ingrid'));
        }
        
        $appointment_id = intval($_POST['appointment_id']);
        $new_status = sanitize_text_field($_POST['new_status']);
        
        // Validar estado
        $valid_statuses = array('pending', 'confirmed', 'completed', 'cancelled');
        if (!in_array($new_status, $valid_statuses)) {
            wp_send_json_error(__('Estado no válido', 'appointment-ingrid'));
        }
        
        // Actualizar en base de datos
        global $wpdb;
        $table_name = $wpdb->prefix . 'appointment_ingrid';
        
        $result = $wpdb->update(
            $table_name,
            array('status' => $new_status),
            array('id' => $appointment_id),
            array('%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error(__('Error al actualizar el estado', 'appointment-ingrid'));
        }
        
        wp_send_json_success(__('Estado actualizado correctamente', 'appointment-ingrid'));
    }
    
    /**
     * Obtener detalles de cita (AJAX)
     */
    public function get_appointment_details() {
        // Verificar nonce
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_admin_nonce')) {
            wp_send_json_error(__('Error de seguridad', 'appointment-ingrid'));
        }
        
        // Verificar permisos
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('No tienes permisos para realizar esta acción', 'appointment-ingrid'));
        }
        
        $appointment_id = intval($_POST['appointment_id']);
        
        // Obtener cita de la base de datos
        global $wpdb;
        $table_name = $wpdb->prefix . 'appointment_ingrid';
        
        $appointment = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $appointment_id
        ));
        
        if (!$appointment) {
            wp_send_json_error(__('Cita no encontrada', 'appointment-ingrid'));
        }
        
        // Generar HTML para mostrar detalles
        ob_start();
        ?>
        <div class="appointment-details">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2><?php _e('Detalles de la Cita', 'appointment-ingrid'); ?> #<?php echo $appointment->id; ?></h2>
                <button class="close-modal" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div>
                    <h3><?php _e('Información de la Cita', 'appointment-ingrid'); ?></h3>
                    <p><strong><?php _e('Fecha:', 'appointment-ingrid'); ?></strong> <?php echo date_i18n('d/m/Y', strtotime($appointment->appointment_date)); ?></p>
                    <p><strong><?php _e('Hora:', 'appointment-ingrid'); ?></strong> <?php echo date('H:i', strtotime($appointment->appointment_time)); ?></p>
                    <p><strong><?php _e('Estado:', 'appointment-ingrid'); ?></strong> 
                        <span style="padding: 3px 8px; border-radius: 3px; color: white; background: 
                            <?php 
                            switch($appointment->status) {
                                case 'pending': echo '#f0ad4e'; break;
                                case 'confirmed': echo '#5cb85c'; break;
                                case 'completed': echo '#337ab7'; break;
                                case 'cancelled': echo '#d9534f'; break;
                                default: echo '#666';
                            }
                            ?>;">
                            <?php 
                            $status_labels = array(
                                'pending' => __('Pendiente', 'appointment-ingrid'),
                                'confirmed' => __('Confirmada', 'appointment-ingrid'),
                                'completed' => __('Completada', 'appointment-ingrid'),
                                'cancelled' => __('Cancelada', 'appointment-ingrid')
                            );
                            echo isset($status_labels[$appointment->status]) ? $status_labels[$appointment->status] : $appointment->status;
                            ?>
                        </span>
                    </p>
                    <p><strong><?php _e('Creada:', 'appointment-ingrid'); ?></strong> <?php echo date_i18n('d/m/Y H:i', strtotime($appointment->created_at)); ?></p>
                </div>
                
                <div>
                    <h3><?php _e('Información del Cliente', 'appointment-ingrid'); ?></h3>
                    <p><strong><?php _e('Nombre:', 'appointment-ingrid'); ?></strong> <?php echo esc_html($appointment->full_name); ?></p>
                    <p><strong><?php _e('Email:', 'appointment-ingrid'); ?></strong> <a href="mailto:<?php echo esc_attr($appointment->email); ?>"><?php echo esc_html($appointment->email); ?></a></p>
                    <p><strong><?php _e('Teléfono:', 'appointment-ingrid'); ?></strong> <a href="tel:<?php echo esc_attr($appointment->phone); ?>"><?php echo esc_html($appointment->phone); ?></a></p>
                    <?php if (!empty($appointment->company)): ?>
                        <p><strong><?php _e('Empresa:', 'appointment-ingrid'); ?></strong> <?php echo esc_html($appointment->company); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div style="margin-top: 20px;">
                <h3><?php _e('Dirección', 'appointment-ingrid'); ?></h3>
                <p>
                    <?php echo esc_html($appointment->street); ?><br>
                    <?php echo esc_html($appointment->city); ?>, <?php echo esc_html($appointment->state); ?> <?php echo esc_html($appointment->zip_code); ?>
                </p>
            </div>
            
            <?php if (!empty($appointment->message)): ?>
                <div style="margin-top: 20px;">
                    <h3><?php _e('Mensaje', 'appointment-ingrid'); ?></h3>
                    <p><?php echo nl2br(esc_html($appointment->message)); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php
        $html = ob_get_clean();
        
        wp_send_json_success($html);
    }
    
    /**
     * Verificar disponibilidad de slot (AJAX)
     */
    public function check_slot_availability() {
        // Verificar nonce
        if (!wp_verify_nonce($_POST['nonce'], 'appointment_nonce')) {
            wp_send_json_error(__('Error de seguridad', 'appointment-ingrid'));
        }
        
        $date = sanitize_text_field($_POST['date']);
        $time = sanitize_text_field($_POST['time']);
        
        if (empty($date) || empty($time)) {
            wp_send_json_error(__('Fecha y hora son requeridos', 'appointment-ingrid'));
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'appointment_ingrid';
        $blocked_slots_table = $wpdb->prefix . 'appointment_ingrid_blocked_slots';
        
        // Verificar si hay una cita existente
        $existing_appointment = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $table_name WHERE appointment_date = %s AND appointment_time = %s AND status IN ('pending', 'confirmed')",
            $date,
            $time
        ));
        
        // Verificar si el slot está bloqueado manualmente
        $blocked_slot = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $blocked_slots_table WHERE slot_date = %s AND slot_time = %s",
            $date,
            $time
        ));
        
        $is_available = !$existing_appointment && !$blocked_slot;
        
        wp_send_json_success(array(
            'available' => $is_available
        ));
    }
    
    /**
     * Bloquear/desbloquear slot (AJAX)
     * Endpoint público - La seguridad se maneja en el frontend con login
     */
    public function toggle_blocked_slot() {
        // Sin verificación de permisos - el login del calendario público controla el acceso
        // Si se necesita más seguridad, implementar verificación de nonce o token
        
        $date = sanitize_text_field($_POST['date']);
        $time = sanitize_text_field($_POST['time']);
        
        if (empty($date) || empty($time)) {
            wp_send_json_error(__('Fecha y hora son requeridos', 'appointment-ingrid'));
        }
        
        global $wpdb;
        $blocked_slots_table = $wpdb->prefix . 'appointment_ingrid_blocked_slots';
        
        // Verificar si el slot ya está bloqueado
        $existing_block = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $blocked_slots_table WHERE slot_date = %s AND slot_time = %s",
            $date,
            $time
        ));
        
        if ($existing_block) {
            // Desbloquear: eliminar de la tabla
            $wpdb->delete(
                $blocked_slots_table,
                array('slot_date' => $date, 'slot_time' => $time),
                array('%s', '%s')
            );
            wp_send_json_success(array('action' => 'unblocked', 'message' => __('Slot desbloqueado', 'appointment-ingrid')));
        } else {
            // Bloquear: insertar en la tabla
            $wpdb->insert(
                $blocked_slots_table,
                array(
                    'slot_date' => $date,
                    'slot_time' => $time,
                    'created_at' => current_time('mysql')
                ),
                array('%s', '%s', '%s')
            );
            wp_send_json_success(array('action' => 'blocked', 'message' => __('Slot bloqueado', 'appointment-ingrid')));
        }
    }
    
    /**
     * Obtener slots bloqueados (AJAX)
     * Endpoint público - solo lectura
     */
    public function get_blocked_slots() {
        // Sin verificación de permisos - endpoint de solo lectura
        
        global $wpdb;
        $blocked_slots_table = $wpdb->prefix . 'appointment_ingrid_blocked_slots';
        
        $blocked_slots = $wpdb->get_results(
            "SELECT slot_date, slot_time FROM $blocked_slots_table"
        );
        
        wp_send_json_success($blocked_slots);
    }
    
    /**
     * Obtener citas para el calendario (AJAX)
     * Endpoint público - solo lectura
     */
    public function get_appointments_for_calendar() {
        // Sin verificación de permisos - endpoint de solo lectura
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'appointment_ingrid';
        
        $appointments = $wpdb->get_results(
            "SELECT appointment_date, appointment_time, full_name, status FROM $table_name WHERE status IN ('pending', 'confirmed')"
        );
        
        wp_send_json_success($appointments);
    }
    
    /**
     * Activar plugin
     */
    public function activate() {
        $this->create_tables();
        flush_rewrite_rules();
        
        // Guardar versión en opciones
        update_option('appointment_ingrid_db_version', APPOINTMENT_INGRID_VERSION);
    }
    
    /**
     * Verificar y actualizar base de datos si es necesario
     */
    public function check_db_update() {
        $installed_version = get_option('appointment_ingrid_db_version', '0');
        
        if (version_compare($installed_version, APPOINTMENT_INGRID_VERSION, '<')) {
            $this->create_tables();
            update_option('appointment_ingrid_db_version', APPOINTMENT_INGRID_VERSION);
        }
    }
    
    /**
     * Desactivar plugin
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Crear tablas de base de datos
     */
    private function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'appointment_ingrid';
        $blocked_slots_table = $wpdb->prefix . 'appointment_ingrid_blocked_slots';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            appointment_date date NOT NULL,
            appointment_time time NOT NULL,
            full_name tinytext NOT NULL,
            email varchar(100) NOT NULL,
            phone varchar(20) NOT NULL,
            street tinytext NOT NULL,
            city tinytext NOT NULL,
            state tinytext NOT NULL,
            zip_code varchar(10) NOT NULL,
            company tinytext,
            message text,
            status varchar(20) DEFAULT 'pending',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        $sql_blocked = "CREATE TABLE $blocked_slots_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            slot_date date NOT NULL,
            slot_time time NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_slot (slot_date, slot_time)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        dbDelta($sql_blocked);
    }
}

// Inicializar el plugin
new AppointmentIngrid();
