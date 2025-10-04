<?php
/**
 * Página de administración del calendario de slots
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap calendar-admin-wrapper">
    <div class="calendar-admin-header">
        <h1>
            <span class="dashicons dashicons-calendar-alt"></span>
            <?php _e('Gestión de Slots de Citas', 'appointment-ingrid'); ?>
        </h1>
    </div>
    
    <div class="calendar-admin-instructions">
        <div class="instruction-card">
            <span class="dashicons dashicons-info"></span>
            <div>
                <strong><?php _e('Instrucciones:', 'appointment-ingrid'); ?></strong>
                <p><?php _e('Haz clic en cualquier slot del calendario para bloquearlo o desbloquearlo. Los slots bloqueados no estarán disponibles para reserva por los usuarios.', 'appointment-ingrid'); ?></p>
            </div>
        </div>
        
        <div class="legend">
            <div class="legend-item">
                <span class="legend-color" style="background: #dc3545;"></span>
                <span><?php _e('Bloqueado', 'appointment-ingrid'); ?></span>
            </div>
            <div class="legend-item">
                <span class="legend-color" style="background: #28a745;"></span>
                <span><?php _e('Cita Confirmada', 'appointment-ingrid'); ?></span>
            </div>
            <div class="legend-item">
                <span class="legend-color" style="background: #ffc107;"></span>
                <span><?php _e('Cita Pendiente', 'appointment-ingrid'); ?></span>
            </div>
        </div>
    </div>
    
    <div id="calendar-container"></div>
    
    <!-- Modal para detalles del slot -->
    <div id="slot-modal" class="slot-modal hidden">
        <div class="slot-modal-content">
            <div class="slot-modal-header">
                <h3 id="modal-title"></h3>
                <button class="slot-modal-close">&times;</button>
            </div>
            <div class="slot-modal-body" id="modal-body"></div>
            <div class="slot-modal-footer">
                <button id="toggle-block-btn" class="button button-primary"></button>
                <button class="button slot-modal-close"><?php _e('Cerrar', 'appointment-ingrid'); ?></button>
            </div>
        </div>
    </div>
</div>

<style>
    .calendar-admin-wrapper {
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
    }
    
    .calendar-admin-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #e91e63;
    }
    
    .calendar-admin-header h1 {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }
    
    .calendar-admin-header h1 .dashicons {
        font-size: 32px;
        width: 32px;
        height: 32px;
        color: #e91e63;
    }
    
    .calendar-admin-instructions {
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .instruction-card {
        display: flex;
        align-items: flex-start;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .instruction-card .dashicons {
        font-size: 24px;
        width: 24px;
        height: 24px;
        color: #e91e63;
        flex-shrink: 0;
    }
    
    .instruction-card p {
        margin: 5px 0 0 0;
        color: #646970;
    }
    
    .legend {
        display: flex;
        gap: 30px;
        flex-wrap: wrap;
    }
    
    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .legend-color {
        width: 20px;
        height: 20px;
        border-radius: 3px;
        display: inline-block;
    }
    
    #calendar-container {
        background: #fff;
        padding: 20px;
        border: 1px solid #c3c4c7;
        border-radius: 4px;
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
        background-color: #f0f0f0 !important;
    }
    
    /* Modal styles */
    .slot-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 999999;
    }
    
    .slot-modal.hidden {
        display: none;
    }
    
    .slot-modal-content {
        background: #fff;
        border-radius: 4px;
        width: 90%;
        max-width: 500px;
        box-shadow: 0 5px 25px rgba(0, 0, 0, 0.3);
    }
    
    .slot-modal-header {
        padding: 20px;
        border-bottom: 1px solid #e5e5e5;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .slot-modal-header h3 {
        margin: 0;
    }
    
    .slot-modal-close {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #646970;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .slot-modal-close:hover {
        color: #000;
    }
    
    .slot-modal-body {
        padding: 20px;
    }
    
    .slot-modal-footer {
        padding: 20px;
        border-top: 1px solid #e5e5e5;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }
    
    .loading-spinner {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 3px solid rgba(0,0,0,.1);
        border-radius: 50%;
        border-top-color: #e91e63;
        animation: spin 1s ease-in-out infinite;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    /* Estilos mejorados para botones del modal */
    .slot-modal-footer .button-primary {
        background: linear-gradient(135deg, #e91e63 0%, #d81b60 100%);
        border-color: #e91e63;
        color: white;
        transition: all 0.3s ease;
    }
    
    .slot-modal-footer .button-primary:hover {
        background: linear-gradient(135deg, #d81b60 0%, #c2185b 100%);
        border-color: #c2185b;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(233, 30, 99, 0.3);
    }
    
    .slot-modal-footer .button {
        transition: all 0.3s ease;
    }
    
    .slot-modal-footer .button:not(.button-primary):hover {
        background: #f8f9fa;
        border-color: #e91e63;
        color: #e91e63;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar-container');
    var modal = document.getElementById('slot-modal');
    var modalTitle = document.getElementById('modal-title');
    var modalBody = document.getElementById('modal-body');
    var toggleBlockBtn = document.getElementById('toggle-block-btn');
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
            url: ajaxurl,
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
                    url: ajaxurl,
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
            toggleBlockBtn.textContent = '<?php _e('Desbloquear Slot', 'appointment-ingrid'); ?>';
            toggleBlockBtn.className = 'button button-primary';
        } else if (event.extendedProps && event.extendedProps.type === 'appointment') {
            modalBody.innerHTML = '<p><strong>Cliente:</strong> ' + event.extendedProps.name + '</p>' +
                                '<p><strong>Estado:</strong> ' + event.extendedProps.status + '</p>' +
                                '<p><em>No se puede bloquear un slot con cita agendada</em></p>';
            toggleBlockBtn.style.display = 'none';
        } else {
            modalBody.innerHTML = '<p>Este slot está disponible. ¿Deseas bloquearlo?</p>';
            toggleBlockBtn.textContent = '<?php _e('Bloquear Slot', 'appointment-ingrid'); ?>';
            toggleBlockBtn.className = 'button button-primary';
            toggleBlockBtn.style.display = 'inline-block';
        }
        
        modal.classList.remove('hidden');
    }
    
    function closeModal() {
        modal.classList.add('hidden');
        currentSlot = null;
    }
    
    // Event listeners para cerrar modal
    document.querySelectorAll('.slot-modal-close').forEach(function(btn) {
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
        toggleBlockBtn.innerHTML = '<span class="loading-spinner"></span> Procesando...';
        
        jQuery.ajax({
            url: ajaxurl,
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
                toggleBlockBtn.textContent = '<?php _e('Bloquear/Desbloquear', 'appointment-ingrid'); ?>';
            }
        });
    });
});
</script>

<!-- Cargar FullCalendar desde CDN -->
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
<script src='https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.10/locales/es.global.min.js'></script>

