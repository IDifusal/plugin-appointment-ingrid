// Plugin de Citas - Ingrid
class AppointmentPlugin {
    constructor() {
        this.currentDate = new Date();
        this.selectedDate = null;
        this.selectedTime = null;
        this.currentStep = 1;
        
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
        // Eventos del modal
        document.getElementById('close-modal').addEventListener('click', () => this.closeModal());
        document.getElementById('demo-trigger').addEventListener('click', () => this.openModal());
        
        // Eventos del calendario
        document.getElementById('prev-month').addEventListener('click', () => this.previousMonth());
        document.getElementById('next-month').addEventListener('click', () => this.nextMonth());
        
        // Eventos de navegación entre pasos
        document.getElementById('continue-step-1').addEventListener('click', () => this.goToStep(2));
        document.getElementById('back-step-2').addEventListener('click', () => this.goToStep(1));
        document.getElementById('confirm-appointment').addEventListener('click', () => this.confirmAppointment());
        document.getElementById('close-confirmation').addEventListener('click', () => this.closeModal());
        
        // Cerrar modal al hacer clic fuera
        document.getElementById('appointment-overlay').addEventListener('click', (e) => {
            if (e.target.id === 'appointment-overlay') {
                this.closeModal();
            }
        });
        
        // Validación del formulario en tiempo real
        const form = document.getElementById('appointment-form');
        form.addEventListener('input', () => this.validateForm());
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
        document.getElementById('appointment-overlay').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        this.goToStep(1);
        this.renderCalendar();
    }
    
    closeModal() {
        document.getElementById('appointment-overlay').classList.add('hidden');
        document.body.style.overflow = '';
        this.resetForm();
    }
    
    resetForm() {
        this.selectedDate = null;
        this.selectedTime = null;
        this.currentStep = 1;
        document.getElementById('appointment-form').reset();
        document.getElementById('time-slots').classList.add('hidden');
        document.getElementById('continue-step-1').disabled = true;
        this.renderCalendar();
    }
    
    goToStep(step) {
        // Ocultar todos los pasos
        document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
        
        // Mostrar el paso actual
        document.getElementById(`step-${step}`).classList.add('active');
        this.currentStep = step;
        
        if (step === 2) {
            this.displaySelectedAppointment();
        }
    }
    
    previousMonth() {
        this.currentDate.setMonth(this.currentDate.getMonth() - 1);
        this.renderCalendar();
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
        dayElement.className = 'day';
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
        slotsContainer.innerHTML = '';
        
        // Generar slots de 45 minutos
        for (let hour = workingHours.start; hour < workingHours.end; hour++) {
            // Slot cada hora (45 min de cita + 15 min de descanso)
            const timeSlot = this.createTimeSlot(hour, 0);
            slotsContainer.appendChild(timeSlot);
        }
    }
    
    createTimeSlot(hour, minute) {
        const slotElement = document.createElement('div');
        slotElement.className = 'time-slot';
        
        const timeString = `${hour.toString().padStart(2, '0')}:${minute.toString().padStart(2, '0')}`;
        const endHour = minute === 15 ? hour + 1 : hour;
        const endMinute = minute === 15 ? 0 : 45;
        const endTimeString = `${endHour.toString().padStart(2, '0')}:${endMinute.toString().padStart(2, '0')}`;
        
        slotElement.innerHTML = `
            <div>${timeString}</div>
            <small>45 min</small>
        `;
        
        slotElement.addEventListener('click', () => this.selectTimeSlot(timeString, slotElement));
        
        return slotElement;
    }
    
    selectTimeSlot(time, element) {
        // Remover selección anterior
        document.querySelectorAll('.time-slot').forEach(slot => {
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
        
        document.getElementById('confirm-appointment').disabled = !isValid;
    }
    
    confirmAppointment() {
        const form = document.getElementById('appointment-form');
        const formData = new FormData(form);
        
        // Agregar datos de fecha y hora
        formData.append('date', this.selectedDate.toISOString().split('T')[0]);
        formData.append('time', this.selectedTime);
        formData.append('nonce', appointment_ajax.nonce);
        formData.append('action', 'save_appointment');
        
        // Deshabilitar botón mientras se procesa
        const confirmBtn = document.getElementById('confirm-appointment');
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
        
        // Enviar via AJAX a WordPress
        fetch(appointment_ajax.ajax_url, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Recopilar datos para mostrar confirmación
                const appointmentData = {
                    fullName: formData.get('fullName'),
                    email: formData.get('email'),
                    phone: formData.get('phone')
                };
                
                this.showConfirmation(appointmentData);
                this.goToStep(3);
            } else {
                alert(data.data || appointment_ajax.strings.error_saving);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert(appointment_ajax.strings.error_saving);
        })
        .finally(() => {
            // Restaurar botón
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = 'Confirmar Cita <i class="fas fa-check"></i>';
        });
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
