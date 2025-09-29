<?php
/**
 * Template para el modal de citas
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}
?>

<!-- Overlay del plugin -->
<div id="appointment-overlay" class="appointment-overlay hidden">
    <div class="appointment-modal">
        <div class="appointment-modal-header">
            <h2><i class="bi bi-calendar-heart"></i> <?php _e('Reservar Cita', 'appointment-ingrid'); ?></h2>
            <button id="close-modal" class="appointment-close-btn">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        
        <div class="appointment-modal-content">
            <!-- Paso 1: Selección de fecha y hora -->
            <div id="step-1" class="appointment-step active">
                <div class="appointment-step-header">
                    <h3><?php _e('Selecciona fecha y hora', 'appointment-ingrid'); ?></h3>
                    <p><?php _e('Elige un día y horario disponible para tu cita', 'appointment-ingrid'); ?></p>
                </div>
                
                <div class="appointment-calendar-container">
                    <div class="appointment-calendar-header">
                        <button id="prev-month" class="appointment-nav-btn">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <h4 id="current-month"></h4>
                        <button id="next-month" class="appointment-nav-btn">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                    
                    <div class="appointment-calendar-grid">
                        <div class="appointment-weekdays">
                            <div><?php _e('Dom', 'appointment-ingrid'); ?></div>
                            <div><?php _e('Lun', 'appointment-ingrid'); ?></div>
                            <div><?php _e('Mar', 'appointment-ingrid'); ?></div>
                            <div><?php _e('Mié', 'appointment-ingrid'); ?></div>
                            <div><?php _e('Jue', 'appointment-ingrid'); ?></div>
                            <div><?php _e('Vie', 'appointment-ingrid'); ?></div>
                            <div><?php _e('Sáb', 'appointment-ingrid'); ?></div>
                        </div>
                        <div id="calendar-days" class="appointment-days"></div>
                    </div>
                </div>
                
                <div id="time-slots" class="appointment-time-slots hidden">
                    <h4><?php _e('Horarios disponibles', 'appointment-ingrid'); ?></h4>
                    <div id="slots-container" class="appointment-slots-container"></div>
                </div>
                
                <div class="appointment-step-actions">
                    <button id="continue-step-1" class="appointment-btn appointment-btn-primary" disabled>
                        <?php _e('Continuar', 'appointment-ingrid'); ?> <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
            </div>
            
            <!-- Paso 2: Formulario de datos -->
            <div id="step-2" class="appointment-step">
                <div class="appointment-step-header">
                    <h3><?php _e('Información de contacto', 'appointment-ingrid'); ?></h3>
                    <p><?php _e('Completa tus datos para continuar con la reserva', 'appointment-ingrid'); ?></p>
                </div>
                
                <div class="appointment-selected-appointment">
                    <i class="bi bi-calendar-check"></i>
                    <div>
                        <strong id="selected-date-time"></strong>
                        <span><?php _e('45 minutos', 'appointment-ingrid'); ?></span>
                    </div>
                </div>
                
                <form id="appointment-form" class="appointment-form">
                    <div class="appointment-form-row">
                        <div class="appointment-form-group">
                            <label for="fullName"><?php _e('Nombre completo', 'appointment-ingrid'); ?> *</label>
                            <input type="text" id="fullName" name="fullName" required>
                        </div>
                    </div>
                    
                    <div class="appointment-form-row">
                        <div class="appointment-form-group">
                            <label for="email"><?php _e('Email', 'appointment-ingrid'); ?> *</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <div class="appointment-form-group">
                            <label for="phone"><?php _e('Teléfono', 'appointment-ingrid'); ?> *</label>
                            <input type="tel" id="phone" name="phone" required>
                        </div>
                    </div>
                    
                    <div class="appointment-form-section">
                        <h4><?php _e('Dirección', 'appointment-ingrid'); ?></h4>
                        <div class="appointment-form-row">
                            <div class="appointment-form-group">
                                <label for="street"><?php _e('Calle y número', 'appointment-ingrid'); ?> *</label>
                                <input type="text" id="street" name="street" required>
                            </div>
                        </div>
                        
                        <div class="appointment-form-row">
                            <div class="appointment-form-group">
                                <label for="city"><?php _e('Ciudad', 'appointment-ingrid'); ?> *</label>
                                <input type="text" id="city" name="city" required>
                            </div>
                            <div class="appointment-form-group">
                                <label for="state"><?php _e('Estado/Provincia', 'appointment-ingrid'); ?> *</label>
                                <input type="text" id="state" name="state" required>
                            </div>
                            <div class="appointment-form-group">
                                <label for="zipCode"><?php _e('Código postal', 'appointment-ingrid'); ?> *</label>
                                <input type="text" id="zipCode" name="zipCode" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="appointment-form-row">
                        <div class="appointment-form-group">
                            <label for="company"><?php _e('Nombre de empresa (opcional)', 'appointment-ingrid'); ?></label>
                            <input type="text" id="company" name="company">
                        </div>
                    </div>
                    
                    <div class="appointment-form-row">
                        <div class="appointment-form-group">
                            <label for="message"><?php _e('Mensaje (opcional)', 'appointment-ingrid'); ?></label>
                            <textarea id="message" name="message" rows="4" placeholder="<?php _e('Cuéntanos sobre tu proyecto o necesidades...', 'appointment-ingrid'); ?>"></textarea>
                        </div>
                    </div>
                </form>
                
                <div class="appointment-step-actions">
                    <button id="back-step-2" class="appointment-btn appointment-btn-secondary">
                        <i class="bi bi-arrow-left"></i> <?php _e('Volver', 'appointment-ingrid'); ?>
                    </button>
                    <button id="continue-step-2" class="appointment-btn appointment-btn-primary" disabled>
                        <?php _e('Continuar', 'appointment-ingrid'); ?> <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
            </div>
            
            <!-- Paso 3: Confirmación de datos -->
            <div id="step-3" class="appointment-step">
                <div class="appointment-step-header">
                    <h3><?php _e('Confirmar información', 'appointment-ingrid'); ?></h3>
                    <p><?php _e('Revisa que toda la información esté correcta antes de proceder', 'appointment-ingrid'); ?></p>
                </div>
                
                <div class="appointment-confirmation-summary">
                    <div class="appointment-summary">
                        <h4><?php _e('Resumen de tu cita', 'appointment-ingrid'); ?></h4>
                        <div class="appointment-summary-item">
                            <i class="bi bi-calendar-event"></i>
                            <span id="confirm-date-time"></span>
                        </div>
                        <div class="appointment-summary-item">
                            <i class="bi bi-clock"></i>
                            <span><?php _e('Duración: 45 minutos', 'appointment-ingrid'); ?></span>
                        </div>
                    </div>
                    
                    <div class="appointment-summary">
                        <h4><?php _e('Información de contacto', 'appointment-ingrid'); ?></h4>
                        <div class="appointment-summary-item">
                            <i class="bi bi-person-fill"></i>
                            <span id="confirm-name"></span>
                        </div>
                        <div class="appointment-summary-item">
                            <i class="bi bi-envelope-fill"></i>
                            <span id="confirm-email"></span>
                        </div>
                        <div class="appointment-summary-item">
                            <i class="bi bi-telephone-fill"></i>
                            <span id="confirm-phone"></span>
                        </div>
                        <div class="appointment-summary-item">
                            <i class="bi bi-geo-alt-fill"></i>
                            <span id="confirm-address"></span>
                        </div>
                        <div id="confirm-company-container" class="appointment-summary-item" style="display: none;">
                            <i class="bi bi-building"></i>
                            <span id="confirm-company"></span>
                        </div>
                        <div id="confirm-message-container" class="appointment-summary-item" style="display: none;">
                            <i class="bi bi-chat-text"></i>
                            <span id="confirm-message"></span>
                        </div>
                    </div>
                </div>
                
                <div class="appointment-step-actions">
                    <button id="back-step-3" class="appointment-btn appointment-btn-secondary">
                        <i class="bi bi-arrow-left"></i> <?php _e('Modificar Datos', 'appointment-ingrid'); ?>
                    </button>
                    <button id="confirm-appointment" class="appointment-btn appointment-btn-primary">
                        <?php _e('Confirmar y Guardar', 'appointment-ingrid'); ?> <i class="bi bi-check-lg"></i>
                    </button>
                </div>
            </div>
            
            <!-- Paso 4: Datos confirmados y pago -->
            <div id="step-4" class="appointment-step">
                <div class="appointment-confirmation-content">
                    <div class="appointment-success-icon">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h3><?php _e('¡Datos confirmados!', 'appointment-ingrid'); ?></h3>
                    <p><?php _e('Tus datos han sido registrados correctamente. Ahora procede con el pago para confirmar definitivamente tu cita.', 'appointment-ingrid'); ?></p>
                    
                    <div class="appointment-summary">
                        <h4><?php _e('Resumen de tu cita', 'appointment-ingrid'); ?></h4>
                        <div class="appointment-summary-item">
                            <i class="bi bi-calendar-event"></i>
                            <span id="summary-date-time"></span>
                        </div>
                        <div class="appointment-summary-item">
                            <i class="bi bi-person-fill"></i>
                            <span id="summary-name"></span>
                        </div>
                        <div class="appointment-summary-item">
                            <i class="bi bi-envelope-fill"></i>
                            <span id="summary-email"></span>
                        </div>
                    </div>
                    
                    <div class="appointment-payment-notice">
                        <div class="payment-icon">
                            <i class="bi bi-credit-card-fill"></i>
                        </div>
                        <h4><?php _e('Proceder al Pago', 'appointment-ingrid'); ?></h4>
                        <p><?php _e('Para completar tu reserva, debes realizar el pago correspondiente. Serás redirigido a nuestra pasarela de pago segura.', 'appointment-ingrid'); ?></p>
                        <div class="payment-warning">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span><?php _e('Importante: Si el monto pagado no es correcto, tu cita será automáticamente cancelada. Asegúrate de completar el pago por el valor exacto.', 'appointment-ingrid'); ?></span>
                        </div>
                    </div>
                    
                    <div class="appointment-step-actions">
                        <button id="proceed-to-payment" class="appointment-btn appointment-btn-primary appointment-btn-payment" style="color:#ffffff">
                            <i class="bi bi-credit-card"></i> <?php _e('Ir a Pagar', 'appointment-ingrid'); ?>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Paso 3: Confirmación y Pago (DUPLICADO - ELIMINAR) -->
            <div id="step-3-old" class="appointment-step" style="display: none !important;">
                <div class="appointment-confirmation-content">
                    <div class="appointment-success-icon">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h3><?php _e('¡Datos confirmados!', 'appointment-ingrid'); ?></h3>
                    <p><?php _e('Tus datos han sido registrados correctamente. Ahora procede con el pago para confirmar definitivamente tu cita.', 'appointment-ingrid'); ?></p>
                    
                    <div class="appointment-summary">
                        <h4><?php _e('Resumen de tu cita', 'appointment-ingrid'); ?></h4>
                        <div class="appointment-summary-item">
                            <i class="bi bi-calendar-event"></i>
                            <span id="summary-date-time"></span>
                        </div>
                        <div class="appointment-summary-item">
                            <i class="bi bi-person-fill"></i>
                            <span id="summary-name"></span>
                        </div>
                        <div class="appointment-summary-item">
                            <i class="bi bi-envelope-fill"></i>
                            <span id="summary-email"></span>
                        </div>
                    </div>
                    
                    <div class="appointment-payment-notice">
                        <div class="payment-icon">
                            <i class="bi bi-credit-card-fill"></i>
                        </div>
                        <h4><?php _e('Proceder al Pago', 'appointment-ingrid'); ?></h4>
                        <p><?php _e('Para completar tu reserva, debes realizar el pago correspondiente. Serás redirigido a nuestra pasarela de pago segura.', 'appointment-ingrid'); ?></p>
                        <div class="payment-warning">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span><?php _e('Importante: Si el monto pagado no es correcto, tu cita será automáticamente cancelada. Asegúrate de completar el pago por el valor exacto.', 'appointment-ingrid'); ?></span>
                        </div>
                    </div>
                    
                    <div class="appointment-step-actions">
                        <button id="back-to-form" class="appointment-btn appointment-btn-secondary">
                            <i class="bi bi-arrow-left"></i> <?php _e('Modificar Datos', 'appointment-ingrid'); ?>
                        </button>
                        <button id="proceed-to-payment" class="appointment-btn appointment-btn-primary appointment-btn-payment" style="color:#ffffff">
                            <i class="bi bi-credit-card"></i> <?php _e('Ir a Pagar', 'appointment-ingrid'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
