<?php
/**
 * Plugin Name: Appointment Ingrid
 * Plugin URI: https://github.com/difusal/plugin-appointment-ingrid
 * Description: Plugin sencillo para gestionar citas con interfaz tipo Calendly. Permite a los usuarios reservar citas de 45 minutos con formulario completo de datos.
 * Version: 1.0.11
 * Author: Difusal
 * License: GPL v2 or later
 * Text Domain: appointment-ingrid
 * Domain Path: /languages
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes del plugin
define('APPOINTMENT_INGRID_VERSION', '1.0.10');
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
        
        // Hooks de activación y desactivación
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Inicializar el plugin
     */
    public function init() {
        // Cargar traducciones
        load_plugin_textdomain('appointment-ingrid', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Registrar shortcode
        add_shortcode('appointment_booking', array($this, 'appointment_shortcode'));
        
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
        
        // Guardar en base de datos
        global $wpdb;
        $table_name = $wpdb->prefix . 'appointment_ingrid';
        
        $result = $wpdb->insert($table_name, $appointment_data);
        
        if ($result === false) {
            wp_send_json_error(__('Error al guardar la cita en la base de datos.', 'appointment-ingrid'));
        }
        
        // Enviar email de confirmación (opcional)
        $this->send_confirmation_email($appointment_data);
        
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
     * Activar plugin
     */
    public function activate() {
        $this->create_tables();
        flush_rewrite_rules();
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
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}

// Inicializar el plugin
new AppointmentIngrid();
