// Plugin de Citas - Ingrid
class AppointmentPlugin {
    constructor() {
        this.currentDate = new Date();
        this.selectedDate = null;
        this.selectedTime = null;
        this.currentStep = 1;
        this.isProcessing = false; // Bandera para prevenir doble guardado
        
        // Horarios de trabajo
        this.workingHours = {
            // Lunes a Viernes: 9:00 - 18:00
            1: { start: 9, end: 18 }, // Lunes
            2: { start: 9, end: 18 }, // Martes
            3: { start: 9, end: 18 }, // Miércoles
            4: { start: 9, end: 18 }, // Jueves
            5: { start: 9, end: 18 }, // Viernes
            // Sábado: 9:00 - 15:00
            6: { start: 9, end: 15 }, // Sábado
            // Domingo: cerrado
            0: null
        };
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.renderCalendar();
        this.setupKeyboardShortcut();
    }
    
    bindEvents() {
        // Asegurar que el modal existe antes de agregar eventos
        this.ensureModalExists();
        
        // Eventos del modal
        const closeBtn = document.getElementById('close-modal');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.closeModal());
        }
        
        // Cualquier botón con clase "appointment-button" abre el modal
        this.setupGlobalTriggers();
        
        // También el botón específico del shortcode
        const triggerBtn = document.getElementById('appointment-trigger');
        if (triggerBtn) {
            triggerBtn.addEventListener('click', () => this.openModal());
        }
        
        // Eventos del calendario (con verificación)
        const prevBtn = document.getElementById('prev-month');
        const nextBtn = document.getElementById('next-month');
        if (prevBtn) prevBtn.addEventListener('click', () => this.previousMonth());
        if (nextBtn) nextBtn.addEventListener('click', () => this.nextMonth());
        
        // Eventos de navegación entre pasos (con verificación)
        const continueStep1 = document.getElementById('continue-step-1');
        const backStep2 = document.getElementById('back-step-2');
        const continueStep2 = document.getElementById('continue-step-2');
        const backStep3 = document.getElementById('back-step-3');
        const confirmBtn = document.getElementById('confirm-appointment');
        const paymentBtn = document.getElementById('proceed-to-payment');
        
        if (continueStep1) continueStep1.addEventListener('click', () => this.goToStep(2));
        if (backStep2) backStep2.addEventListener('click', () => this.goToStep(1));
        if (continueStep2) continueStep2.addEventListener('click', () => this.goToStep(3));
        if (backStep3) backStep3.addEventListener('click', () => this.goToStep(2));
        if (confirmBtn) {
            confirmBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (!confirmBtn.disabled) {
                    this.confirmAppointment();
                }
            });
        }
        if (paymentBtn) paymentBtn.addEventListener('click', () => this.proceedToPayment());
        
        // Cerrar modal al hacer clic fuera (con verificación)
        const overlay = document.getElementById('appointment-overlay');
        if (overlay) {
            overlay.addEventListener('click', (e) => {
                if (e.target.id === 'appointment-overlay') {
                    this.closeModal();
                }
            });
        }
        
        // Validación del formulario en tiempo real (con verificación)
        const form = document.getElementById('appointment-form');
        if (form) {
            form.addEventListener('input', () => this.validateForm());
        }
    }
    
    setupGlobalTriggers() {
        // Configurar triggers globales para cualquier botón con clase "appointment-button"
        const setupButtons = () => {
            document.querySelectorAll('.appointment-button').forEach(button => {
                if (!button.hasAttribute('data-appointment-listener')) {
                    button.addEventListener('click', (e) => {
                        e.preventDefault();
                        this.openModal();
                    });
                    button.setAttribute('data-appointment-listener', 'true');
                }
            });
        };
        
        // Configurar botones existentes
        setupButtons();
        
        // Observer para botones que se agreguen dinámicamente
        const observer = new MutationObserver(() => {
            setupButtons();
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
    
    ensureModalExists() {
        // Verificar si el modal ya existe
        if (document.getElementById('appointment-overlay')) {
            return;
        }
        
        // Si no existe, crear el modal dinámicamente
        const modalHTML = `
            <div id="appointment-overlay" class="appointment-overlay hidden">
                <div class="appointment-modal">
                    <div class="appointment-modal-header">
                        <h2><i class="bi bi-calendar-heart"></i> Reservar Cita</h2>
                        <button id="close-modal" class="appointment-close-btn">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="appointment-modal-content">
                        <div id="step-1" class="appointment-step active">
                            <div class="appointment-step-header">
                                <h3>Selecciona fecha y hora</h3>
                                <p>Elige un día y horario disponible para tu cita</p>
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
                                        <div>Dom</div><div>Lun</div><div>Mar</div><div>Mié</div><div>Jue</div><div>Vie</div><div>Sáb</div>
                                    </div>
                                    <div id="calendar-days" class="appointment-days"></div>
                                </div>
                            </div>
                            <div id="time-slots" class="appointment-time-slots hidden">
                                <h4>Horarios disponibles</h4>
                                <div id="slots-container" class="appointment-slots-container"></div>
                            </div>
                            <div class="appointment-step-actions">
                                <button id="continue-step-1" class="appointment-btn appointment-btn-primary" disabled>
                                    Continuar <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                        <div id="step-2" class="appointment-step">
                            <div class="appointment-step-header">
                                <h3>Información de contacto</h3>
                                <p>Completa tus datos para continuar con la reserva</p>
                            </div>
                            <div class="appointment-selected-appointment">
                                <i class="bi bi-calendar-check"></i>
                                <div>
                                    <strong id="selected-date-time"></strong>
                                    <span>45 minutos</span>
                                </div>
                            </div>
                            <form id="appointment-form" class="appointment-form">
                                <div class="appointment-form-row">
                                    <div class="appointment-form-group">
                                        <label for="fullName">Nombre completo *</label>
                                        <input type="text" id="fullName" name="fullName" required>
                                    </div>
                                </div>
                                <div class="appointment-form-row">
                                    <div class="appointment-form-group">
                                        <label for="email">Email *</label>
                                        <input type="email" id="email" name="email" required>
                                    </div>
                                    <div class="appointment-form-group">
                                        <label for="phone">Teléfono *</label>
                                        <input type="tel" id="phone" name="phone" required>
                                    </div>
                                </div>
                                <div class="appointment-form-section">
                                    <h4>Dirección</h4>
                                    <div class="appointment-form-row">
                                        <div class="appointment-form-group">
                                            <label for="street">Calle y número *</label>
                                            <input type="text" id="street" name="street" required>
                                        </div>
                                    </div>
                                    <div class="appointment-form-row">
                                        <div class="appointment-form-group">
                                            <label for="city">Ciudad *</label>
                                            <input type="text" id="city" name="city" required>
                                        </div>
                                        <div class="appointment-form-group">
                                            <label for="state">Estado/Provincia *</label>
                                            <input type="text" id="state" name="state" required>
                                        </div>
                                        <div class="appointment-form-group">
                                            <label for="zipCode">Código postal *</label>
                                            <input type="text" id="zipCode" name="zipCode" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="appointment-form-row">
                                    <div class="appointment-form-group">
                                        <label for="company">Nombre de empresa (opcional)</label>
                                        <input type="text" id="company" name="company">
                                    </div>
                                </div>
                                <div class="appointment-form-row">
                                    <div class="appointment-form-group">
                                        <label for="message">Mensaje (opcional)</label>
                                        <textarea id="message" name="message" rows="4" placeholder="Cuéntanos sobre tu proyecto o necesidades..."></textarea>
                                    </div>
                                </div>
                            </form>
                            <div class="appointment-step-actions">
                                <button id="back-step-2" class="appointment-btn appointment-btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Volver
                                </button>
                                <button id="continue-step-2" class="appointment-btn appointment-btn-primary" disabled>
                                    Continuar <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                        <div id="step-3" class="appointment-step">
                            <div class="appointment-step-header">
                                <h3>Confirmar información</h3>
                                <p>Revisa que toda la información esté correcta antes de proceder</p>
                            </div>
                            <div class="appointment-confirmation-summary">
                                <div class="appointment-summary">
                                    <h4>Resumen de tu cita</h4>
                                    <div class="appointment-summary-item">
                                        <i class="bi bi-calendar-event"></i>
                                        <span id="confirm-date-time"></span>
                                    </div>
                                    <div class="appointment-summary-item">
                                        <i class="bi bi-clock"></i>
                                        <span>Duración: 45 minutos</span>
                                    </div>
                                </div>
                                <div class="appointment-summary">
                                    <h4>Información de contacto</h4>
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
                                    <i class="bi bi-arrow-left"></i> Modificar Datos
                                </button>
                                <button id="confirm-appointment" class="appointment-btn appointment-btn-primary">
                                    Confirmar y Guardar <i class="bi bi-check-lg"></i>
                                </button>
                            </div>
                        </div>
                        <div id="step-4" class="appointment-step">
                            <div class="appointment-confirmation-content">
                                <div class="appointment-success-icon">
                                    <i class="bi bi-check-circle-fill"></i>
                                </div>
                                <h3>¡Datos confirmados!</h3>
                                <p>Tus datos han sido registrados correctamente. Ahora procede con el pago para confirmar definitivamente tu cita.</p>
                                <div class="appointment-summary">
                                    <h4>Resumen de tu cita</h4>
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
                                    <div class="appointment-summary-item">
                                        <i class="bi bi-cash-coin"></i>
                                        <span><strong>Costo: $100 USD</strong></span>
                                    </div>
                                </div>
                                <div class="appointment-payment-notice">
                                    <div class="payment-icon">
                                        <i class="bi bi-credit-card-fill"></i>
                                    </div>
                                    <h4>Proceder al Pago - $100 USD</h4>
                                    <p>Para completar tu reserva, debes realizar el pago de $100 USD. Serás redirigido a nuestra pasarela de pago segura.</p>
                                    <div class="payment-warning">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        <span>Importante: El monto a pagar es de $100 USD exactos. Si el monto pagado no es correcto, tu cita será automáticamente cancelada.</span>
                                    </div>
                                </div>
                                <div class="appointment-step-actions">
                                    <button id="proceed-to-payment" class="appointment-btn appointment-btn-primary appointment-btn-payment" style="color:#ffffff">
                                        <i class="bi bi-credit-card"></i> Pagar $100 USD
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Agregar el modal al final del body
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }
    
    setupKeyboardShortcut() {
        document.addEventListener('keydown', (e) => {
            // Ctrl + Shift + A para abrir el plugin
            if (e.ctrlKey && e.shiftKey && e.key === 'A') {
                e.preventDefault();
                this.openModal();
            }
            
            // Escape para cerrar el modal
            if (e.key === 'Escape') {
                this.closeModal();
            }
        });
    }
    
    openModal() {
        // Asegurar que el modal existe
        this.ensureModalExists();
        
        // Si el modal se creó dinámicamente, necesitamos reconfigurar eventos
        this.bindModalEvents();
        
        document.getElementById('appointment-overlay').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        this.goToStep(1);
        
        // Asegurar que el calendario muestre al menos el mes actual
        const today = new Date();
        if (this.currentDate < today) {
            this.currentDate = new Date(today.getFullYear(), today.getMonth(), 1);
        }
        
        this.renderCalendar();
    }
    
    bindModalEvents() {
        // Configurar eventos del modal si no están ya configurados
        const closeBtn = document.getElementById('close-modal');
        if (closeBtn && !closeBtn.hasAttribute('data-event-bound')) {
            closeBtn.addEventListener('click', () => this.closeModal());
            closeBtn.setAttribute('data-event-bound', 'true');
        }
        
        // Eventos del calendario
        const prevBtn = document.getElementById('prev-month');
        const nextBtn = document.getElementById('next-month');
        if (prevBtn && !prevBtn.hasAttribute('data-event-bound')) {
            prevBtn.addEventListener('click', () => this.previousMonth());
            prevBtn.setAttribute('data-event-bound', 'true');
        }
        if (nextBtn && !nextBtn.hasAttribute('data-event-bound')) {
            nextBtn.addEventListener('click', () => this.nextMonth());
            nextBtn.setAttribute('data-event-bound', 'true');
        }
        
        // Eventos de navegación entre pasos
        const continueStep1 = document.getElementById('continue-step-1');
        const backStep2 = document.getElementById('back-step-2');
        const continueStep2 = document.getElementById('continue-step-2');
        const backStep3 = document.getElementById('back-step-3');
        const confirmBtn = document.getElementById('confirm-appointment');
        const paymentBtn = document.getElementById('proceed-to-payment');
        
        if (continueStep1 && !continueStep1.hasAttribute('data-event-bound')) {
            continueStep1.addEventListener('click', () => this.goToStep(2));
            continueStep1.setAttribute('data-event-bound', 'true');
        }
        if (backStep2 && !backStep2.hasAttribute('data-event-bound')) {
            backStep2.addEventListener('click', () => this.goToStep(1));
            backStep2.setAttribute('data-event-bound', 'true');
        }
        if (continueStep2 && !continueStep2.hasAttribute('data-event-bound')) {
            continueStep2.addEventListener('click', () => this.goToStep(3));
            continueStep2.setAttribute('data-event-bound', 'true');
        }
        if (backStep3 && !backStep3.hasAttribute('data-event-bound')) {
            backStep3.addEventListener('click', () => this.goToStep(2));
            backStep3.setAttribute('data-event-bound', 'true');
        }
        if (confirmBtn && !confirmBtn.hasAttribute('data-event-bound')) {
            // Usar { once: true } para asegurar que solo se ejecute una vez
            confirmBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (!confirmBtn.disabled) {
                    this.confirmAppointment();
                }
            }, { once: false });
            confirmBtn.setAttribute('data-event-bound', 'true');
        }
        if (paymentBtn && !paymentBtn.hasAttribute('data-event-bound')) {
            paymentBtn.addEventListener('click', () => this.proceedToPayment());
            paymentBtn.setAttribute('data-event-bound', 'true');
        }
        
        // Cerrar modal al hacer clic fuera
        const overlay = document.getElementById('appointment-overlay');
        if (overlay && !overlay.hasAttribute('data-event-bound')) {
            overlay.addEventListener('click', (e) => {
                if (e.target.id === 'appointment-overlay') {
                    this.closeModal();
                }
            });
            overlay.setAttribute('data-event-bound', 'true');
        }
        
        // Validación del formulario en tiempo real
        const form = document.getElementById('appointment-form');
        if (form && !form.hasAttribute('data-event-bound')) {
            form.addEventListener('input', () => this.validateForm());
            form.setAttribute('data-event-bound', 'true');
        }
    }
    
    closeModal() {
        const overlay = document.getElementById('appointment-overlay');
        if (overlay) {
            overlay.classList.add('hidden');
            document.body.style.overflow = '';
            this.resetForm();
        }
    }
    
    resetForm() {
        this.selectedDate = null;
        this.selectedTime = null;
        this.currentStep = 1;
        this.isProcessing = false; // Resetear bandera de procesamiento
        
        const form = document.getElementById('appointment-form');
        const timeSlots = document.getElementById('time-slots');
        const continueBtn = document.getElementById('continue-step-1');
        
        if (form) form.reset();
        if (timeSlots) timeSlots.classList.add('hidden');
        if (continueBtn) continueBtn.disabled = true;
        
        this.renderCalendar();
    }
    
    goToStep(step) {
        // Ocultar todos los pasos
        document.querySelectorAll('.appointment-step').forEach(s => s.classList.remove('active'));
        
        // Mostrar el paso actual
        document.getElementById(`step-${step}`).classList.add('active');
        this.currentStep = step;
        
        if (step === 2) {
            this.displaySelectedAppointment();
        } else if (step === 3) {
            this.displayConfirmationData();
        }
    }
    
    previousMonth() {
        const today = new Date();
        const newDate = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth() - 1, 1);
        
        // No permitir navegar a meses anteriores al actual
        if (newDate >= new Date(today.getFullYear(), today.getMonth(), 1)) {
            this.currentDate = newDate;
            this.renderCalendar();
        }
    }
    
    nextMonth() {
        this.currentDate.setMonth(this.currentDate.getMonth() + 1);
        this.renderCalendar();
    }
    
    renderCalendar() {
        const monthNames = [
            'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
            'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
        ];
        
        const currentMonth = this.currentDate.getMonth();
        const currentYear = this.currentDate.getFullYear();
        
        // Actualizar título del mes
        document.getElementById('current-month').textContent = 
            `${monthNames[currentMonth]} ${currentYear}`;
        
        // Obtener primer día del mes y número de días
        const firstDay = new Date(currentYear, currentMonth, 1);
        const lastDay = new Date(currentYear, currentMonth + 1, 0);
        const daysInMonth = lastDay.getDate();
        const startingDayOfWeek = firstDay.getDay();
        
        // Limpiar días anteriores
        const daysContainer = document.getElementById('calendar-days');
        daysContainer.innerHTML = '';
        
        // Días del mes anterior (para completar la primera semana)
        const prevMonth = new Date(currentYear, currentMonth - 1, 0);
        const daysInPrevMonth = prevMonth.getDate();
        
        for (let i = startingDayOfWeek - 1; i >= 0; i--) {
            const dayElement = this.createDayElement(
                daysInPrevMonth - i, 
                true, // es del mes anterior
                new Date(currentYear, currentMonth - 1, daysInPrevMonth - i)
            );
            daysContainer.appendChild(dayElement);
        }
        
        // Días del mes actual
        for (let day = 1; day <= daysInMonth; day++) {
            const date = new Date(currentYear, currentMonth, day);
            const dayElement = this.createDayElement(day, false, date);
            daysContainer.appendChild(dayElement);
        }
        
        // Días del mes siguiente (para completar la última semana)
        const totalCells = daysContainer.children.length;
        const remainingCells = 42 - totalCells; // 6 semanas × 7 días
        
        for (let day = 1; day <= remainingCells; day++) {
            const dayElement = this.createDayElement(
                day, 
                true, // es del mes siguiente
                new Date(currentYear, currentMonth + 1, day)
            );
            daysContainer.appendChild(dayElement);
        }
    }
    
    createDayElement(day, isOtherMonth, date) {
        const dayElement = document.createElement('div');
        dayElement.className = 'appointment-day';
        dayElement.textContent = day;
        
        if (isOtherMonth) {
            dayElement.classList.add('other-month');
        }
        
        // Verificar si el día está disponible
        const isAvailable = this.isDayAvailable(date);
        const isPast = this.isPastDate(date);
        
        if (isPast || !isAvailable) {
            dayElement.classList.add('disabled');
        } else if (!isOtherMonth) {
            dayElement.classList.add('available');
            dayElement.addEventListener('click', () => this.selectDate(date));
        }
        
        // Marcar día seleccionado
        if (this.selectedDate && 
            date.toDateString() === this.selectedDate.toDateString()) {
            dayElement.classList.add('selected');
        }
        
        return dayElement;
    }
    
    isDayAvailable(date) {
        const dayOfWeek = date.getDay();
        return this.workingHours[dayOfWeek] !== null;
    }
    
    isPastDate(date) {
        const today = new Date();
        const tomorrow = new Date(today);
        tomorrow.setDate(today.getDate() + 1);
        tomorrow.setHours(0, 0, 0, 0);
        
        const checkDate = new Date(date);
        checkDate.setHours(0, 0, 0, 0);
        
        return checkDate < tomorrow;
    }
    
    selectDate(date) {
        this.selectedDate = date;
        this.selectedTime = null;
        this.renderCalendar();
        this.generateTimeSlots();
        document.getElementById('time-slots').classList.remove('hidden');
        this.updateContinueButton();
    }
    
    generateTimeSlots() {
        const dayOfWeek = this.selectedDate.getDay();
        const workingHours = this.workingHours[dayOfWeek];
        
        if (!workingHours) return;
        
        const slotsContainer = document.getElementById('slots-container');
        slotsContainer.innerHTML = '<div class="loading-slots"><i class="bi bi-arrow-clockwise"></i> Verificando disponibilidad...</div>';
        
        // Generar slots de 45 minutos
        const slots = [];
        for (let hour = workingHours.start; hour < workingHours.end; hour++) {
            // Slot cada hora (45 min de cita + 15 min de descanso)
            const timeSlot = this.createTimeSlot(hour, 0);
            slots.push(timeSlot);
        }
        
        // Limpiar container y agregar slots
        slotsContainer.innerHTML = '';
        slots.forEach(slot => slotsContainer.appendChild(slot));
        
        // Agregar mensaje de carga
        const loadingMsg = document.createElement('div');
        loadingMsg.className = 'loading-slots';
        loadingMsg.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Verificando disponibilidad...';
        slotsContainer.appendChild(loadingMsg);
        
        // Verificar disponibilidad de cada slot
        this.checkSlotsAvailability();
    }
    
    createTimeSlot(hour, minute) {
        const slotElement = document.createElement('div');
        slotElement.className = 'appointment-time-slot';
        
        const timeString = `${hour.toString().padStart(2, '0')}:${minute.toString().padStart(2, '0')}`;
        const endHour = minute === 15 ? hour + 1 : hour;
        const endMinute = minute === 15 ? 0 : 45;
        const endTimeString = `${endHour.toString().padStart(2, '0')}:${endMinute.toString().padStart(2, '0')}`;
        
        slotElement.innerHTML = `
            <div>${timeString}</div>
            <small>45 min</small>
        `;
        
        // Agregar atributo de tiempo para verificación posterior
        slotElement.setAttribute('data-time', timeString);
        slotElement.addEventListener('click', () => this.selectTimeSlot(timeString, slotElement));
        
        return slotElement;
    }
    
    checkSlotsAvailability() {
        const slots = document.querySelectorAll('.appointment-time-slot');
        const ajaxUrl = (typeof appointment_ajax !== 'undefined') ? appointment_ajax.ajax_url : '/wp-admin/admin-ajax.php';
        const nonce = (typeof appointment_ajax !== 'undefined') ? appointment_ajax.nonce : '';
        
        if (!nonce) {
            console.warn('No se puede verificar disponibilidad: nonce no disponible');
            // Remover mensaje de carga si no hay nonce
            const loadingMsg = document.querySelector('.loading-slots');
            if (loadingMsg) loadingMsg.remove();
            return;
        }
        
        const dateString = this.selectedDate.toISOString().split('T')[0];
        let checkedSlots = 0;
        const totalSlots = slots.length;
        
        slots.forEach(slot => {
            const time = slot.getAttribute('data-time');
            
            const formData = new FormData();
            formData.append('action', 'check_slot_availability');
            formData.append('nonce', nonce);
            formData.append('date', dateString);
            formData.append('time', time);
            
            fetch(ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && !data.data.available) {
                    slot.classList.add('unavailable');
                    slot.innerHTML = `
                        <div>${time}</div>
                        <small>No disponible</small>
                    `;
                    // Remover el event listener
                    slot.onclick = null;
                    slot.style.cursor = 'not-allowed';
                }
            })
            .catch(error => {
                console.error('Error checking slot availability:', error);
            })
            .finally(() => {
                checkedSlots++;
                if (checkedSlots === totalSlots) {
                    // Remover mensaje de carga cuando todos los slots estén verificados
                    const loadingMsg = document.querySelector('.loading-slots');
                    if (loadingMsg) loadingMsg.remove();
                }
            });
        });
    }
    
    selectTimeSlot(time, element) {
        // No permitir selección si el slot no está disponible
        if (element.classList.contains('unavailable')) {
            return;
        }
        
        // Remover selección anterior
        document.querySelectorAll('.appointment-time-slot').forEach(slot => {
            slot.classList.remove('selected');
        });
        
        // Seleccionar nuevo slot
        element.classList.add('selected');
        this.selectedTime = time;
        this.updateContinueButton();
    }
    
    updateContinueButton() {
        const continueBtn = document.getElementById('continue-step-1');
        continueBtn.disabled = !(this.selectedDate && this.selectedTime);
    }
    
    displaySelectedAppointment() {
        if (!this.selectedDate || !this.selectedTime) return;
        
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        };
        
        const dateString = this.selectedDate.toLocaleDateString('es-ES', options);
        const displayText = `${dateString} a las ${this.selectedTime}`;
        
        document.getElementById('selected-date-time').textContent = displayText;
    }
    
    validateForm() {
        const form = document.getElementById('appointment-form');
        const requiredFields = form.querySelectorAll('input[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
            }
        });
        
        document.getElementById('continue-step-2').disabled = !isValid;
    }
    
    displayConfirmationData() {
        if (!this.selectedDate || !this.selectedTime) return;
        
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        };
        
        const dateString = this.selectedDate.toLocaleDateString('es-ES', options);
        const displayText = `${dateString} a las ${this.selectedTime}`;
        
        // Mostrar fecha y hora
        document.getElementById('confirm-date-time').textContent = displayText;
        
        // Obtener datos del formulario
        const form = document.getElementById('appointment-form');
        const formData = new FormData(form);
        
        // Mostrar datos personales
        document.getElementById('confirm-name').textContent = formData.get('fullName');
        document.getElementById('confirm-email').textContent = formData.get('email');
        document.getElementById('confirm-phone').textContent = formData.get('phone');
        
        // Mostrar dirección
        const address = `${formData.get('street')}, ${formData.get('city')}, ${formData.get('state')} ${formData.get('zipCode')}`;
        document.getElementById('confirm-address').textContent = address;
        
        // Mostrar empresa si existe
        const company = formData.get('company');
        if (company && company.trim()) {
            document.getElementById('confirm-company').textContent = company;
            document.getElementById('confirm-company-container').style.display = 'flex';
        } else {
            document.getElementById('confirm-company-container').style.display = 'none';
        }
        
        // Mostrar mensaje si existe
        const message = formData.get('message');
        if (message && message.trim()) {
            document.getElementById('confirm-message').textContent = message;
            document.getElementById('confirm-message-container').style.display = 'flex';
        } else {
            document.getElementById('confirm-message-container').style.display = 'none';
        }
    }
    
    confirmAppointment() {
        // Prevenir múltiples ejecuciones simultáneas
        if (this.isProcessing) {
            console.warn('Ya se está procesando una cita, ignorando click duplicado');
            return;
        }
        
        this.isProcessing = true;
        
        // Verificar si tenemos los datos de AJAX de WordPress
        const ajaxUrl = (typeof appointment_ajax !== 'undefined') ? appointment_ajax.ajax_url : '/wp-admin/admin-ajax.php';
        const nonce = (typeof appointment_ajax !== 'undefined') ? appointment_ajax.nonce : '';
        
        if (!nonce) {
            alert('Error: No se puede procesar la solicitud. Asegúrate de que el plugin esté correctamente activado.');
            this.isProcessing = false;
            return;
        }
        
        const form = document.getElementById('appointment-form');
        if (!form) {
            alert('Error: No se puede encontrar el formulario. Recarga la página e inténtalo de nuevo.');
            this.isProcessing = false;
            return;
        }
        
        // Deshabilitar botón mientras se procesa
        const confirmBtn = document.getElementById('confirm-appointment');
        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Guardando...';
        }
        
        // Preparar datos del formulario
        const formData = new FormData(form);
        
        // Agregar datos de fecha y hora
        formData.append('date', this.selectedDate.toISOString().split('T')[0]);
        formData.append('time', this.selectedTime);
        formData.append('nonce', nonce);
        formData.append('action', 'save_appointment');
        
        // Enviar via AJAX a WordPress
        // El backend verificará disponibilidad antes de guardar
        fetch(ajaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Cita guardada exitosamente
                const appointmentData = {
                    fullName: form.fullName.value,
                    email: form.email.value,
                    phone: form.phone.value
                };
                
                this.showConfirmation(appointmentData);
                this.goToStep(4);
            } else {
                // Error al guardar
                const errorMsg = (typeof appointment_ajax !== 'undefined') ? 
                    (data.data || appointment_ajax.strings.error_saving) : 
                    'Error al guardar la cita. Inténtalo de nuevo.';
                alert(errorMsg);
                
                // Si el error es por slot no disponible o bloqueado, volver al paso 1
                if (data.data && (data.data.includes('disponible') || data.data.includes('bloqueado'))) {
                    this.goToStep(1);
                    this.selectedTime = null;
                    this.selectedDate = null;
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            const errorMsg = (typeof appointment_ajax !== 'undefined') ? 
                appointment_ajax.strings.error_saving : 
                'Error al guardar la cita. Inténtalo de nuevo.';
            alert(errorMsg);
        })
        .finally(() => {
            // Restaurar botón y liberar bandera de procesamiento
            this.isProcessing = false;
            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = 'Confirmar y Guardar <i class="bi bi-check-lg"></i>';
            }
        });
    }
    
    proceedToPayment() {
        // Redirigir a SepPay
        const paymentUrl = 'https://seppay.com/s/al?a=MUs0BS9x2a27XL3%2Bs77HOQ&lang=es';
        
        // Abrir en nueva ventana/pestaña directamente
        window.open(paymentUrl, '_blank');
        
        // Cerrar el modal después de un momento
        setTimeout(() => {
            this.closeModal();
        }, 1000);
    }
    
    showConfirmation(data) {
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        };
        
        const dateString = this.selectedDate.toLocaleDateString('es-ES', options);
        const displayText = `${dateString} a las ${this.selectedTime}`;
        
        document.getElementById('summary-date-time').textContent = displayText;
        document.getElementById('summary-name').textContent = data.fullName;
        document.getElementById('summary-email').textContent = data.email;
    }
}

// Inicializar el plugin cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    new AppointmentPlugin();
});

// Exportar para uso en otros módulos si es necesario
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AppointmentPlugin;
}
