# 📧 Sistema de Notificaciones - Appointment Ingrid

## Resumen de Cambios Realizados

### ✅ **Confirmado: Solo se envían notificaciones a ADMINS (NO a usuarios/clientes)**

El sistema está correctamente configurado para enviar notificaciones **únicamente a los administradores**, no a los usuarios que reservan citas.

---

## 🔧 Mejoras Implementadas

### 1. **Función de Notificación Mejorada** (`appointment-ingrid.php`)

Se mejoró la función `send_admin_notification()` con:

- ✅ Uso correcto del campo "Emails de notificación" del dashboard
- ✅ Validación mejorada de emails
- ✅ Logging detallado para debugging
- ✅ Manejo de errores con contador de envíos exitosos/fallidos
- ✅ Headers optimizados para compatibilidad con SMTP/Mailgun

**Logs agregados:**
```
- "Appointment Ingrid: Enviando notificación a: email1@ejemplo.com, email2@ejemplo.com"
- "Appointment Ingrid: Email enviado exitosamente a email@ejemplo.com"
- "Appointment Ingrid: Error al enviar email a email@ejemplo.com"
- "Appointment Ingrid: X notificación(es) enviada(s) exitosamente"
```

### 2. **Herramienta de Prueba de Email** (`admin/settings.php`)

Se agregó una sección completa en la página de Configuración que incluye:

#### 🧪 **Prueba de Envío de Email**
- Formulario para enviar un email de prueba
- Pre-rellena automáticamente con los emails de notificación configurados
- Muestra resultado del envío (exitoso o error)
- Incluye instrucciones y notas importantes

#### 📋 **Panel de Debugging**
Muestra información útil:
- Email del administrador de WordPress
- Emails configurados para notificaciones
- Nombre del sitio
- Estado de la función wp_mail()
- Instrucciones para ver logs detallados

#### ⚠️ **Texto Aclaratorio Mejorado**
El campo "Emails de notificación" ahora incluye:
- Advertencia clara de que estos emails reciben notificaciones
- Ejemplo de formato (separados por comas)
- **Confirmación explícita: "NO se envían emails a los usuarios/clientes"**

---

## 📝 Cómo Usar

### Paso 1: Configurar Emails de Notificación
1. Ve a **Citas > Configuración** en el dashboard de WordPress
2. Busca el campo **"Emails de notificación"**
3. Ingresa los emails separados por comas, ejemplo:
   ```
   admin@ejemplo.com, gerente@ejemplo.com, ventas@ejemplo.com
   ```
4. Haz clic en **"Guardar configuración"**

### Paso 2: Probar el Envío de Email
1. En la misma página de Configuración, baja hasta **"🧪 Prueba de Envío de Email"**
2. Verifica que el email esté correcto (se auto-rellena con tus emails de notificación)
3. Haz clic en **"📧 Enviar Email de Prueba"**
4. Espera el mensaje de confirmación:
   - ✅ **Éxito**: El email fue enviado. Revisa tu bandeja de entrada y spam.
   - ❌ **Error**: Hay un problema con la configuración SMTP/Mailgun.

### Paso 3: Verificar Logs (si hay problemas)
Si los emails no llegan, revisa los logs:

1. **En el servidor:**
   - Los logs se guardan en el error log de PHP
   - Busca líneas que empiecen con `"Appointment Ingrid:"`

2. **En WordPress (si tienes WP_DEBUG activado):**
   - Revisa `wp-content/debug.log`
   - Busca mensajes del plugin

---

## 🐛 Solución de Problemas

### ❌ Los emails no llegan

**Posibles causas:**

1. **Plugin SMTP no configurado correctamente**
   - Verifica tu plugin SMTP (WP Mail SMTP, Post SMTP, etc.)
   - Confirma que las credenciales de Mailgun sean correctas
   - Verifica el dominio autorizado en Mailgun

2. **Emails en spam**
   - Revisa la carpeta de spam/correo no deseado
   - Marca el email como "no es spam" para futuros emails

3. **Emails inválidos**
   - Verifica que los emails en el campo estén bien escritos
   - No debe haber espacios extra ni caracteres especiales

4. **Límites de Mailgun**
   - Verifica que no hayas alcanzado el límite de tu plan de Mailgun
   - Revisa el dashboard de Mailgun para ver logs de envío

### ✅ Cómo verificar que wp_mail() funciona

Ve a la sección de **"📋 Información de Debugging"** en la página de Configuración:
- Debe mostrar: `✅ wp_mail() disponible`
- Si muestra `❌`, hay un problema con WordPress o tu servidor

---

## 📊 Flujo de Notificaciones

```
1. Usuario completa el formulario de cita
   ↓
2. Datos se guardan en la base de datos
   ↓
3. Plugin obtiene los emails del campo "Emails de notificación"
   ↓
4. Se validan los emails (solo emails válidos)
   ↓
5. Se envía email HTML a cada administrador
   ↓
6. Se registra en logs el resultado (exitoso o error)
   ↓
7. Usuario NO recibe ningún email (por diseño)
```

---

## 🔒 Seguridad

- ✅ Los emails son sanitizados antes de guardarse
- ✅ Se valida que sean emails válidos con `is_email()`
- ✅ Se usa wp_nonce para seguridad en formularios
- ✅ No se expone información sensible en los logs

---

## 📧 Formato del Email de Notificación

El email que reciben los administradores incluye:

- 🎉 Encabezado: "Nueva Cita Recibida"
- 📅 Fecha y hora de la cita
- 👤 Información completa del cliente:
  - Nombre
  - Email
  - Teléfono
  - Empresa (si se proporcionó)
- 📍 Dirección completa
- 💬 Mensaje del cliente (si se proporcionó)
- 📋 Botón para ver el panel de citas en WordPress
- ⚠️ Alerta: "Esta cita necesita confirmación"

---

## 🛠️ Soporte Técnico

Si después de seguir estos pasos los emails aún no llegan:

1. Usa la herramienta de prueba de email en Configuración
2. Revisa los logs con las instrucciones arriba
3. Verifica la configuración de tu plugin SMTP
4. Confirma que Mailgun esté funcionando (revisa su dashboard)
5. Contacta al soporte de tu hosting si el problema persiste

---

**Última actualización:** Octubre 3, 2025  
**Versión del plugin:** 1.0.16

