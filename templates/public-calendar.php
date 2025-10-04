<?php
/**
 * Template para el calendario público de gestión de slots
 * Shortcode: [ingrid_calendar]
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Manejar el login con cookies (más confiable que sesiones PHP en WordPress)
$cookie_name = 'ingrid_calendar_auth';
$cookie_value = md5('ingrid_calendar_auth_' . ABSPATH); // Hash consistente basado en la instalación

// Verificar si está logueado (cookie válida)
$is_logged_in = isset($_COOKIE[$cookie_name]) && $_COOKIE[$cookie_name] === $cookie_value;

// Procesar el formulario de login
if (isset($_POST['ingrid_calendar_login'])) {
    $username = sanitize_text_field($_POST['username']);
    $password = $_POST['password'];
    
    // Credenciales de acceso (puedes cambiarlas desde el código)
    if ($username === 'admin' && $password === 'ingrid2025#') {
        // Establecer cookie por 24 horas
        setcookie($cookie_name, $cookie_value, time() + (24 * 60 * 60), '/', '', false, true);
        $_COOKIE[$cookie_name] = $cookie_value; // Disponible inmediatamente
        $is_logged_in = true;
    } else {
        $login_error = __('Usuario o contraseña incorrectos', 'appointment-ingrid');
    }
}

// Procesar logout
if (isset($_GET['logout_calendar']) && $_GET['logout_calendar'] === '1') {
    // Borrar cookie
    setcookie($cookie_name, '', time() - 3600, '/');
    unset($_COOKIE[$cookie_name]);
    $is_logged_in = false;
    // Redirigir para limpiar el parámetro de la URL
    echo '<script>window.location.href = window.location.href.split("?")[0];</script>';
}

// Si no está logueado, mostrar formulario de login
if (!$is_logged_in) {
    ?>
    <div class="ingrid-calendar-public-login">
        <div class="ingrid-login-container">
            <div class="ingrid-login-box">
                <div class="ingrid-login-header">
                    <i class="bi bi-calendar-check"></i>
                    <h2><?php _e('Gestión de Calendario - Ingrid', 'appointment-ingrid'); ?></h2>
                    <p><?php _e('Inicia sesión para gestionar los slots de citas', 'appointment-ingrid'); ?></p>
                </div>
                
                <?php if (isset($login_error)): ?>
                    <div class="ingrid-login-error">
                        <i class="bi bi-exclamation-circle"></i>
                        <span><?php echo esc_html($login_error); ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="" class="ingrid-login-form">
                    <div class="ingrid-form-group">
                        <label for="username">
                            <i class="bi bi-person"></i>
                            <?php _e('Usuario', 'appointment-ingrid'); ?>
                        </label>
                        <input type="text" id="username" name="username" required autocomplete="username" placeholder="Ingresa tu usuario">
                    </div>
                    
                    <div class="ingrid-form-group">
                        <label for="password">
                            <i class="bi bi-lock"></i>
                            <?php _e('Contraseña', 'appointment-ingrid'); ?>
                        </label>
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Ingresa tu contraseña">
                    </div>
                    
                    <button type="submit" name="ingrid_calendar_login" class="ingrid-login-btn">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <?php _e('Iniciar Sesión', 'appointment-ingrid'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <style>
        .ingrid-calendar-public-login {
            padding: 40px 20px;
            min-height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .ingrid-login-container {
            width: 100%;
            max-width: 450px;
            margin: 0 auto;
        }
        
        .ingrid-login-box {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .ingrid-login-header {
            text-align: center;
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .ingrid-login-header i {
            font-size: 56px;
            color: #e91e63;
            margin-bottom: 15px;
        }
        
        .ingrid-login-header h2 {
            margin: 0 0 10px 0;
            font-size: 28px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .ingrid-login-header p {
            margin: 0;
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .ingrid-login-error {
            background: #fff3f3;
            border: 1px solid #ffcdd2;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #c62828;
        }
        
        .ingrid-login-error i {
            font-size: 20px;
        }
        
        .ingrid-login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .ingrid-form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .ingrid-form-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .ingrid-form-group label i {
            font-size: 16px;
            color: #e91e63;
        }
        
        .ingrid-form-group input {
            padding: 14px 16px;
            font-size: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .ingrid-form-group input:focus {
            border-color: #e91e63;
            outline: none;
            box-shadow: 0 0 0 3px rgba(233, 30, 99, 0.1);
        }
        
        .ingrid-login-btn {
            background: linear-gradient(135deg, #e91e63 0%, #d81b60 100%);
            color: white;
            border: none;
            padding: 16px 24px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .ingrid-login-btn:hover {
            background: linear-gradient(135deg, #d81b60 0%, #c2185b 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(233, 30, 99, 0.3);
        }
        
        .ingrid-login-btn i {
            font-size: 18px;
        }
    </style>
    <?php
    return;
}

// Usuario está logueado, mostrar la interfaz del calendario
$current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$logout_url = add_query_arg('logout_calendar', '1', $current_url);
?>

<div class="ingrid-calendar-public-wrapper">
    <div class="ingrid-calendar-public-header">
        <div class="ingrid-calendar-title">
            <i class="bi bi-calendar-check"></i>
            <div>
                <h1><?php _e('Gestión de Slots de Citas', 'appointment-ingrid'); ?></h1>
                <p><?php _e('Administra la disponibilidad de horarios para citas', 'appointment-ingrid'); ?></p>
            </div>
        </div>
        <a href="<?php echo esc_url($logout_url); ?>" class="ingrid-logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            <?php _e('Cerrar Sesión', 'appointment-ingrid'); ?>
        </a>
    </div>
    
    <div class="ingrid-calendar-instructions">
        <div class="ingrid-instruction-card">
            <i class="bi bi-info-circle"></i>
            <div>
                <strong><?php _e('Instrucciones:', 'appointment-ingrid'); ?></strong>
                <p><?php _e('Haz clic en cualquier slot del calendario para bloquearlo o desbloquearlo. Los slots bloqueados no estarán disponibles para reserva por los usuarios.', 'appointment-ingrid'); ?></p>
            </div>
        </div>
        
        <div class="ingrid-legend">
            <div class="ingrid-legend-item">
                <span class="ingrid-legend-color" style="background: #dc3545;"></span>
                <span><?php _e('Bloqueado', 'appointment-ingrid'); ?></span>
            </div>
            <div class="ingrid-legend-item">
                <span class="ingrid-legend-color" style="background: #28a745;"></span>
                <span><?php _e('Cita Confirmada', 'appointment-ingrid'); ?></span>
            </div>
            <div class="ingrid-legend-item">
                <span class="ingrid-legend-color" style="background: #ffc107;"></span>
                <span><?php _e('Cita Pendiente', 'appointment-ingrid'); ?></span>
            </div>
        </div>
    </div>
    
    <div id="ingrid-calendar-container"></div>
    
    <!-- Modal para detalles del slot -->
    <div id="ingrid-slot-modal" class="ingrid-slot-modal hidden">
        <div class="ingrid-slot-modal-content">
            <div class="ingrid-slot-modal-header">
                <h3 id="ingrid-modal-title"></h3>
                <button class="ingrid-slot-modal-close">&times;</button>
            </div>
            <div class="ingrid-slot-modal-body" id="ingrid-modal-body"></div>
            <div class="ingrid-slot-modal-footer">
                <button id="ingrid-toggle-block-btn" class="ingrid-btn ingrid-btn-primary"></button>
                <button class="ingrid-btn ingrid-btn-secondary ingrid-slot-modal-close"><?php _e('Cerrar', 'appointment-ingrid'); ?></button>
            </div>
        </div>
    </div>
</div>

<style>
    .ingrid-calendar-public-wrapper {
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
        background: #f8f9fa;
        border-radius: 12px;
    }
    
    .ingrid-calendar-public-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding: 25px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    .ingrid-calendar-title {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .ingrid-calendar-title i {
        font-size: 48px;
        color: #e91e63;
    }
    
    .ingrid-calendar-title h1 {
        margin: 0 0 5px 0;
        font-size: 28px;
        color: #2c3e50;
    }
    
    .ingrid-calendar-title p {
        margin: 0;
        color: #7f8c8d;
        font-size: 14px;
    }
    
    .ingrid-logout-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 24px;
        background: #f8f9fa;
        color: #2c3e50;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .ingrid-logout-btn:hover {
        background: #e91e63;
        color: white;
        border-color: #e91e63;
    }
    
    .ingrid-calendar-instructions {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    .ingrid-instruction-card {
        display: flex;
        align-items: flex-start;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .ingrid-instruction-card i {
        font-size: 24px;
        color: #e91e63;
        flex-shrink: 0;
        margin-top: 2px;
    }
    
    .ingrid-instruction-card strong {
        color: #2c3e50;
        font-size: 16px;
    }
    
    .ingrid-instruction-card p {
        margin: 5px 0 0 0;
        color: #7f8c8d;
        line-height: 1.6;
    }
    
    .ingrid-legend {
        display: flex;
        gap: 30px;
        flex-wrap: wrap;
    }
    
    .ingrid-legend-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        color: #2c3e50;
    }
    
    .ingrid-legend-color {
        width: 24px;
        height: 24px;
        border-radius: 6px;
        display: inline-block;
    }
    
    #ingrid-calendar-container {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    /* FullCalendar custom styles */
    .fc-event {
        cursor: pointer;
        border: none !important;
    }
    
    .fc-event-blocked {
        background-color: #dc3545 !important;
    }
    
    .fc-event-appointment-confirmed {
        background-color: #28a745 !important;
    }
    
    .fc-event-appointment-pending {
        background-color: #ffc107 !important;
    }
    
    .fc-timegrid-slot {
        height: 45px !important;
        cursor: pointer;
    }
    
    .fc-timegrid-slot:hover {
        background-color: #f8f9fa !important;
    }
    
    /* Modal styles */
    .ingrid-slot-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 999999;
    }
    
    .ingrid-slot-modal.hidden {
        display: none;
    }
    
    .ingrid-slot-modal-content {
        background: white;
        border-radius: 12px;
        width: 90%;
        max-width: 500px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    }
    
    .ingrid-slot-modal-header {
        padding: 25px;
        border-bottom: 1px solid #e0e0e0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .ingrid-slot-modal-header h3 {
        margin: 0;
        color: #2c3e50;
        font-size: 20px;
    }
    
    .ingrid-slot-modal-close {
        background: none;
        border: none;
        font-size: 28px;
        cursor: pointer;
        color: #7f8c8d;
        padding: 0;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        transition: all 0.3s ease;
    }
    
    .ingrid-slot-modal-close:hover {
        background: #f8f9fa;
        color: #2c3e50;
    }
    
    .ingrid-slot-modal-body {
        padding: 25px;
        color: #2c3e50;
    }
    
    .ingrid-slot-modal-footer {
        padding: 20px 25px;
        border-top: 1px solid #e0e0e0;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }
    
    .ingrid-btn {
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .ingrid-btn-primary {
        background: linear-gradient(135deg, #e91e63 0%, #d81b60 100%);
        color: white;
    }
    
    .ingrid-btn-primary:hover {
        background: linear-gradient(135deg, #d81b60 0%, #c2185b 100%);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(233, 30, 99, 0.3);
    }
    
    .ingrid-btn-secondary {
        background: #f8f9fa;
        color: #2c3e50;
        border: 1px solid #dee2e6;
    }
    
    .ingrid-btn-secondary:hover {
        background: #e9ecef;
    }
    
    .ingrid-loading-spinner {
        display: inline-block;
        width: 16px;
        height: 16px;
        border: 2px solid rgba(255,255,255,.3);
        border-radius: 50%;
        border-top-color: white;
        animation: ingrid-spin 0.8s ease-in-out infinite;
    }
    
    @keyframes ingrid-spin {
        to { transform: rotate(360deg); }
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .ingrid-calendar-public-header {
            flex-direction: column;
            gap: 20px;
            text-align: center;
        }
        
        .ingrid-calendar-title {
            flex-direction: column;
            text-align: center;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('ingrid-calendar-container');
    var modal = document.getElementById('ingrid-slot-modal');
    var modalTitle = document.getElementById('ingrid-modal-title');
    var modalBody = document.getElementById('ingrid-modal-body');
    var toggleBlockBtn = document.getElementById('ingrid-toggle-block-btn');
    var currentSlot = null;
    
    // Horarios de trabajo
    var workingHours = {
        1: { start: '09:00', end: '18:00' }, // Lunes
        2: { start: '09:00', end: '18:00' }, // Martes
        3: { start: '09:00', end: '18:00' }, // Miércoles
        4: { start: '09:00', end: '18:00' }, // Jueves
        5: { start: '09:00', end: '18:00' }, // Viernes
        6: { start: '09:00', end: '15:00' }, // Sábado
        0: null // Domingo - cerrado
    };
    
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'timeGridWeek,timeGridDay'
        },
        locale: 'es',
        slotMinTime: '09:00:00',
        slotMaxTime: '19:00:00',
        slotDuration: '01:00:00',
        allDaySlot: false,
        height: 'auto',
        businessHours: [
            {
                daysOfWeek: [1, 2, 3, 4, 5],
                startTime: '09:00',
                endTime: '18:00'
            },
            {
                daysOfWeek: [6],
                startTime: '09:00',
                endTime: '15:00'
            }
        ],
        hiddenDays: [0], // Ocultar domingo
        events: function(info, successCallback, failureCallback) {
            loadEvents(successCallback, failureCallback);
        },
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            showSlotModal(info.event);
        },
        dateClick: function(info) {
            // Solo permitir clicks en horas de trabajo
            var dayOfWeek = info.date.getDay();
            if (!isWorkingHour(info.date, dayOfWeek)) {
                return;
            }
            
            // Crear slot temporal para mostrar modal
            var tempSlot = {
                start: info.date,
                title: 'Slot Disponible',
                classNames: ['available']
            };
            showSlotModal(tempSlot);
        }
    });
    
    calendar.render();
    
    function isWorkingHour(date, dayOfWeek) {
        if (!workingHours[dayOfWeek]) return false;
        
        var hours = date.getHours();
        var minutes = date.getMinutes();
        var time = hours + (minutes / 60);
        
        var start = parseInt(workingHours[dayOfWeek].start.split(':')[0]);
        var end = parseInt(workingHours[dayOfWeek].end.split(':')[0]);
        
        return time >= start && time < end;
    }
    
    function loadEvents(successCallback, failureCallback) {
        var events = [];
        
        // Cargar slots bloqueados
        jQuery.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'get_blocked_slots'
            },
            success: function(response) {
                if (response.success) {
                    response.data.forEach(function(slot) {
                        events.push({
                            title: 'Bloqueado',
                            start: slot.slot_date + 'T' + slot.slot_time,
                            end: addMinutes(slot.slot_date + 'T' + slot.slot_time, 45),
                            classNames: ['fc-event-blocked'],
                            extendedProps: {
                                type: 'blocked',
                                date: slot.slot_date,
                                time: slot.slot_time
                            }
                        });
                    });
                }
                
                // Cargar citas
                jQuery.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'get_appointments_for_calendar'
                    },
                    success: function(response) {
                        if (response.success) {
                            response.data.forEach(function(appointment) {
                                var className = appointment.status === 'confirmed' ? 
                                    'fc-event-appointment-confirmed' : 
                                    'fc-event-appointment-pending';
                                    
                                events.push({
                                    title: appointment.full_name,
                                    start: appointment.appointment_date + 'T' + appointment.appointment_time,
                                    end: addMinutes(appointment.appointment_date + 'T' + appointment.appointment_time, 45),
                                    classNames: [className],
                                    extendedProps: {
                                        type: 'appointment',
                                        name: appointment.full_name,
                                        status: appointment.status,
                                        date: appointment.appointment_date,
                                        time: appointment.appointment_time
                                    }
                                });
                            });
                        }
                        successCallback(events);
                    },
                    error: function() {
                        failureCallback();
                    }
                });
            },
            error: function() {
                failureCallback();
            }
        });
    }
    
    function addMinutes(dateTimeStr, minutes) {
        var date = new Date(dateTimeStr);
        date.setMinutes(date.getMinutes() + minutes);
        return date.toISOString();
    }
    
    function showSlotModal(event) {
        currentSlot = event;
        
        var date = new Date(event.start);
        var dateStr = date.toLocaleDateString('es-ES', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        var timeStr = date.toLocaleTimeString('es-ES', { 
            hour: '2-digit', 
            minute: '2-digit' 
        });
        
        modalTitle.textContent = dateStr + ' - ' + timeStr;
        
        if (event.extendedProps && event.extendedProps.type === 'blocked') {
            modalBody.innerHTML = '<p><strong>Estado:</strong> Slot bloqueado</p>';
            toggleBlockBtn.innerHTML = '<i class="bi bi-unlock"></i> <?php _e('Desbloquear Slot', 'appointment-ingrid'); ?>';
            toggleBlockBtn.className = 'ingrid-btn ingrid-btn-primary';
            toggleBlockBtn.style.display = 'inline-flex';
        } else if (event.extendedProps && event.extendedProps.type === 'appointment') {
            var statusText = event.extendedProps.status === 'confirmed' ? 'Confirmada' : 'Pendiente';
            modalBody.innerHTML = '<p><strong>Cliente:</strong> ' + event.extendedProps.name + '</p>' +
                                '<p><strong>Estado:</strong> ' + statusText + '</p>' +
                                '<p style="color: #7f8c8d; font-size: 14px;"><em>No se puede bloquear un slot con cita agendada</em></p>';
            toggleBlockBtn.style.display = 'none';
        } else {
            modalBody.innerHTML = '<p>Este slot está disponible. ¿Deseas bloquearlo para que no esté disponible para los usuarios?</p>';
            toggleBlockBtn.innerHTML = '<i class="bi bi-lock"></i> <?php _e('Bloquear Slot', 'appointment-ingrid'); ?>';
            toggleBlockBtn.className = 'ingrid-btn ingrid-btn-primary';
            toggleBlockBtn.style.display = 'inline-flex';
        }
        
        modal.classList.remove('hidden');
    }
    
    function closeModal() {
        modal.classList.add('hidden');
        currentSlot = null;
    }
    
    // Event listeners para cerrar modal
    document.querySelectorAll('.ingrid-slot-modal-close').forEach(function(btn) {
        btn.addEventListener('click', closeModal);
    });
    
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });
    
    // Toggle block/unblock
    toggleBlockBtn.addEventListener('click', function() {
        if (!currentSlot) return;
        
        var date = new Date(currentSlot.start);
        var dateStr = date.toISOString().split('T')[0];
        var timeStr = date.toTimeString().split(' ')[0].substring(0, 5);
        
        toggleBlockBtn.disabled = true;
        toggleBlockBtn.innerHTML = '<span class="ingrid-loading-spinner"></span> Procesando...';
        
        jQuery.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'toggle_blocked_slot',
                date: dateStr,
                time: timeStr
            },
            success: function(response) {
                if (response.success) {
                    closeModal();
                    calendar.refetchEvents();
                } else {
                    alert('Error: ' + (response.data || 'No se pudo procesar la solicitud'));
                }
            },
            error: function() {
                alert('Error al procesar la solicitud');
            },
            complete: function() {
                toggleBlockBtn.disabled = false;
                toggleBlockBtn.innerHTML = '<i class="bi bi-lock"></i> <?php _e('Bloquear/Desbloquear', 'appointment-ingrid'); ?>';
            }
        });
    });
});
</script>

<!-- Cargar FullCalendar desde CDN -->
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.10/locales/es.global.min.js'></script>

