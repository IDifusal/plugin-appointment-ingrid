<?php
/**
 * Página de administración - Lista de citas
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Obtener citas de la base de datos
global $wpdb;
$table_name = $wpdb->prefix . 'appointment_ingrid';

// Paginación
$per_page = 20;
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$offset = ($current_page - 1) * $per_page;

// Filtros
$status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
$date_filter = isset($_GET['date_filter']) ? sanitize_text_field($_GET['date_filter']) : '';

// Construir query
$where_clause = "WHERE 1=1";
$where_params = array();

if (!empty($status_filter)) {
    $where_clause .= " AND status = %s";
    $where_params[] = $status_filter;
}

if (!empty($date_filter)) {
    $where_clause .= " AND appointment_date >= %s";
    $where_params[] = $date_filter;
}

// Obtener total de registros
$total_query = "SELECT COUNT(*) FROM $table_name $where_clause";
if (!empty($where_params)) {
    $total_items = $wpdb->get_var($wpdb->prepare($total_query, $where_params));
} else {
    $total_items = $wpdb->get_var($total_query);
}

// Obtener citas
$query = "SELECT * FROM $table_name $where_clause ORDER BY appointment_date DESC, appointment_time DESC LIMIT %d OFFSET %d";
$query_params = array_merge($where_params, array($per_page, $offset));

if (!empty($where_params)) {
    $appointments = $wpdb->get_results($wpdb->prepare($query, $query_params));
} else {
    $appointments = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name ORDER BY appointment_date DESC, appointment_time DESC LIMIT %d OFFSET %d", $per_page, $offset));
}

// Calcular páginas
$total_pages = ceil($total_items / $per_page);
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php _e('Citas Ingrid', 'appointment-ingrid'); ?></h1>
    
    <!-- Filtros -->
    <div class="tablenav top">
        <form method="get" style="display: inline-block;">
            <input type="hidden" name="page" value="appointment-ingrid">
            
            <select name="status">
                <option value=""><?php _e('Todos los estados', 'appointment-ingrid'); ?></option>
                <option value="pending" <?php selected($status_filter, 'pending'); ?>><?php _e('Pendiente', 'appointment-ingrid'); ?></option>
                <option value="confirmed" <?php selected($status_filter, 'confirmed'); ?>><?php _e('Confirmada', 'appointment-ingrid'); ?></option>
                <option value="completed" <?php selected($status_filter, 'completed'); ?>><?php _e('Completada', 'appointment-ingrid'); ?></option>
                <option value="cancelled" <?php selected($status_filter, 'cancelled'); ?>><?php _e('Cancelada', 'appointment-ingrid'); ?></option>
            </select>
            
            <input type="date" name="date_filter" value="<?php echo esc_attr($date_filter); ?>" placeholder="<?php _e('Fecha desde', 'appointment-ingrid'); ?>">
            
            <input type="submit" class="button" value="<?php _e('Filtrar', 'appointment-ingrid'); ?>">
            
            <?php if (!empty($status_filter) || !empty($date_filter)): ?>
                <a href="<?php echo admin_url('admin.php?page=appointment-ingrid'); ?>" class="button"><?php _e('Limpiar filtros', 'appointment-ingrid'); ?></a>
            <?php endif; ?>
        </form>
        
        <!-- Estadísticas rápidas -->
        <div style="float: right;">
            <?php
            $stats = $wpdb->get_results("
                SELECT status, COUNT(*) as count 
                FROM $table_name 
                GROUP BY status
            ");
            
            foreach ($stats as $stat) {
                $status_labels = array(
                    'pending' => __('Pendientes', 'appointment-ingrid'),
                    'confirmed' => __('Confirmadas', 'appointment-ingrid'),
                    'completed' => __('Completadas', 'appointment-ingrid'),
                    'cancelled' => __('Canceladas', 'appointment-ingrid')
                );
                
                $label = isset($status_labels[$stat->status]) ? $status_labels[$stat->status] : $stat->status;
                echo '<span class="appointment-stat">' . $label . ': <strong>' . $stat->count . '</strong></span> ';
            }
            ?>
        </div>
        <div class="clear"></div>
    </div>
    
    <!-- Tabla de citas -->
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col"><?php _e('ID', 'appointment-ingrid'); ?></th>
                <th scope="col"><?php _e('Fecha y Hora', 'appointment-ingrid'); ?></th>
                <th scope="col"><?php _e('Cliente', 'appointment-ingrid'); ?></th>
                <th scope="col"><?php _e('Contacto', 'appointment-ingrid'); ?></th>
                <th scope="col"><?php _e('Estado', 'appointment-ingrid'); ?></th>
                <th scope="col"><?php _e('Creada', 'appointment-ingrid'); ?></th>
                <th scope="col"><?php _e('Acciones', 'appointment-ingrid'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($appointments)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 20px;">
                        <?php _e('No se encontraron citas.', 'appointment-ingrid'); ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td><strong>#<?php echo $appointment->id; ?></strong></td>
                        <td>
                            <strong><?php echo date_i18n('d/m/Y', strtotime($appointment->appointment_date)); ?></strong><br>
                            <span style="color: #666;"><?php echo date('H:i', strtotime($appointment->appointment_time)); ?></span>
                        </td>
                        <td>
                            <strong><?php echo esc_html($appointment->full_name); ?></strong>
                            <?php if (!empty($appointment->company)): ?>
                                <br><em><?php echo esc_html($appointment->company); ?></em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="mailto:<?php echo esc_attr($appointment->email); ?>"><?php echo esc_html($appointment->email); ?></a><br>
                            <a href="tel:<?php echo esc_attr($appointment->phone); ?>"><?php echo esc_html($appointment->phone); ?></a>
                        </td>
                        <td>
                            <?php
                            $status_colors = array(
                                'pending' => '#f0ad4e',
                                'confirmed' => '#5cb85c',
                                'completed' => '#337ab7',
                                'cancelled' => '#d9534f'
                            );
                            
                            $status_labels = array(
                                'pending' => __('Pendiente', 'appointment-ingrid'),
                                'confirmed' => __('Confirmada', 'appointment-ingrid'),
                                'completed' => __('Completada', 'appointment-ingrid'),
                                'cancelled' => __('Cancelada', 'appointment-ingrid')
                            );
                            
                            $color = isset($status_colors[$appointment->status]) ? $status_colors[$appointment->status] : '#666';
                            $label = isset($status_labels[$appointment->status]) ? $status_labels[$appointment->status] : $appointment->status;
                            ?>
                            <span class="appointment-status" style="background-color: <?php echo $color; ?>; color: white; padding: 3px 8px; border-radius: 3px; font-size: 11px;">
                                <?php echo $label; ?>
                            </span>
                        </td>
                        <td>
                            <?php echo date_i18n('d/m/Y H:i', strtotime($appointment->created_at)); ?>
                        </td>
                        <td>
                            <button type="button" class="button button-small view-appointment" data-id="<?php echo $appointment->id; ?>">
                                <?php _e('Ver', 'appointment-ingrid'); ?>
                            </button>
                            
                            <select class="appointment-status-change" data-id="<?php echo $appointment->id; ?>" style="margin-left: 5px;">
                                <option value=""><?php _e('Cambiar estado', 'appointment-ingrid'); ?></option>
                                <option value="pending" <?php selected($appointment->status, 'pending'); ?>><?php _e('Pendiente', 'appointment-ingrid'); ?></option>
                                <option value="confirmed" <?php selected($appointment->status, 'confirmed'); ?>><?php _e('Confirmada', 'appointment-ingrid'); ?></option>
                                <option value="completed" <?php selected($appointment->status, 'completed'); ?>><?php _e('Completada', 'appointment-ingrid'); ?></option>
                                <option value="cancelled" <?php selected($appointment->status, 'cancelled'); ?>><?php _e('Cancelada', 'appointment-ingrid'); ?></option>
                            </select>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Paginación -->
    <?php if ($total_pages > 1): ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <span class="displaying-num">
                    <?php printf(__('%s elementos', 'appointment-ingrid'), number_format_i18n($total_items)); ?>
                </span>
                
                <?php
                $page_links = paginate_links(array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => __('&laquo;'),
                    'next_text' => __('&raquo;'),
                    'total' => $total_pages,
                    'current' => $current_page
                ));
                
                if ($page_links) {
                    echo '<span class="pagination-links">' . $page_links . '</span>';
                }
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal para ver detalles de la cita -->
<div id="appointment-details-modal" style="display: none;">
    <div id="appointment-details-content"></div>
</div>

<style>
.appointment-stat {
    margin-right: 15px;
    padding: 5px 10px;
    background: #f1f1f1;
    border-radius: 3px;
    font-size: 12px;
}

.appointment-status-change {
    font-size: 11px;
    padding: 2px 5px;
}

#appointment-details-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.7);
    z-index: 100000;
}

#appointment-details-content {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    padding: 20px;
    border-radius: 5px;
    max-width: 600px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Cambiar estado de cita
    $('.appointment-status-change').change(function() {
        var appointmentId = $(this).data('id');
        var newStatus = $(this).val();
        
        if (newStatus && confirm('¿Estás seguro de cambiar el estado de esta cita?')) {
            $.post(ajaxurl, {
                action: 'change_appointment_status',
                appointment_id: appointmentId,
                new_status: newStatus,
                nonce: '<?php echo wp_create_nonce("appointment_admin_nonce"); ?>'
            }, function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error al cambiar el estado: ' + response.data);
                }
            });
        } else {
            $(this).val(''); // Resetear select si se cancela
        }
    });
    
    // Ver detalles de cita
    $('.view-appointment').click(function() {
        var appointmentId = $(this).data('id');
        
        $.post(ajaxurl, {
            action: 'get_appointment_details',
            appointment_id: appointmentId,
            nonce: '<?php echo wp_create_nonce("appointment_admin_nonce"); ?>'
        }, function(response) {
            if (response.success) {
                $('#appointment-details-content').html(response.data);
                $('#appointment-details-modal').show();
            } else {
                alert('Error al cargar los detalles: ' + response.data);
            }
        });
    });
    
    // Cerrar modal
    $(document).on('click', '#appointment-details-modal', function(e) {
        if (e.target === this) {
            $(this).hide();
        }
    });
    
    $(document).on('click', '.close-modal', function() {
        $('#appointment-details-modal').hide();
    });
});
</script>
