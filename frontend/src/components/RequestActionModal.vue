<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  type: { type: String, required: true },
  request: { type: Object, required: true },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' }
})

const emit = defineEmits(['confirm', 'cancel'])

const options = {
  AUTHORIZE: { title: 'Autorizar solicitud', button: 'Autorizar' },
  REJECT: { title: 'Rechazar solicitud', button: 'Rechazar', comment: true, commentRequired: true },
  SCHEDULE: { title: 'Programar servicio', button: 'Programar', date: true, comment: true },
  START: { title: 'Iniciar servicio', button: 'Iniciar' },
  COMPLETE: { title: 'Completar servicio', button: 'Completar', comment: true },
  CANCEL: { title: 'Cancelar solicitud', button: 'Cancelar solicitud', comment: true }
}

const config = computed(() => options[props.type] || { title: 'Confirmar', button: 'Confirmar' })

const observaciones = ref('')
const fecha = ref('')
const errorLocal = ref('')

watch(() => [props.type, props.request], () => {
  observaciones.value = ''
  fecha.value = ''
  errorLocal.value = ''
}, { immediate: true })

function confirmar() {
  errorLocal.value = ''

  if (config.value.commentRequired && !observaciones.value.trim()) {
    errorLocal.value = 'Debes escribir el motivo.'
    return
  }
  if (config.value.date && !fecha.value) {
    errorLocal.value = 'Debes elegir la fecha y hora de atención.'
    return
  }

  emit('confirm', {
    action: props.type,
    id: props.request.id,
    observaciones: observaciones.value.trim(),
    fecha_programada: fecha.value
  })
}
</script>

<template>
  <div class="modal-backdrop" @click.self="emit('cancel')">
    <div class="modal-box" role="dialog" aria-modal="true">
      <h2>{{ config.title }}</h2>
      <p class="modal-service">
        Solicitud #{{ request.id }} · {{ request.servicio }}
        <span v-if="request.cliente"> · {{ request.cliente }}</span>
      </p>

      <label v-if="config.date" class="modal-field">
        <span>Fecha y hora de atención</span>
        <input v-model="fecha" type="datetime-local">
      </label>

      <label v-if="config.comment" class="modal-field">
        <span>{{ config.commentRequired ? 'Motivo' : 'Comentario (opcional)' }}</span>
        <textarea v-model="observaciones" rows="3"></textarea>
      </label>

      <p v-if="!config.comment && !config.date" class="modal-info">
        ¿Confirmas esta acción?
      </p>

      <p v-if="errorLocal || error" class="modal-error" role="alert">{{ errorLocal || error }}</p>

      <div class="modal-actions">
        <button type="button" class="btn-cancel" :disabled="loading" @click="emit('cancel')">Volver</button>
        <button type="button" class="btn-confirm" :disabled="loading" @click="confirmar">
          {{ loading ? 'Procesando...' : config.button }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.modal-backdrop { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; padding: 1rem; background: rgba(15, 23, 42, 0.55); }
.modal-box { width: min(480px, 100%); padding: 1.6rem; border-radius: 1rem; background: white; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.3); }
.modal-box h2 { margin: 0 0 0.4rem; color: #0f172a; }
.modal-service { margin: 0 0 1rem; color: #475569; }
.modal-info { color: #475569; }
.modal-field { display: grid; gap: 0.4rem; margin-bottom: 0.9rem; color: #334155; font-weight: 600; }
.modal-field input, .modal-field textarea { width: 100%; box-sizing: border-box; padding: 0.7rem; border: 1px solid #cbd5e1; border-radius: 0.65rem; font: inherit; }
.modal-field input:focus, .modal-field textarea:focus { outline: 3px solid rgba(79, 70, 229, 0.15); border-color: #6366f1; }
.modal-error { margin: 0.4rem 0 0; color: #991b1b; font-weight: 600; }
.modal-actions { display: flex; justify-content: flex-end; gap: 0.7rem; margin-top: 1.2rem; }
.btn-cancel, .btn-confirm { padding: 0.7rem 1.1rem; border: 0; border-radius: 0.6rem; font-weight: 700; cursor: pointer; }
.btn-cancel { color: #334155; background: #e2e8f0; }
.btn-confirm { color: white; background: #4f46e5; }
.btn-cancel:disabled, .btn-confirm:disabled { opacity: 0.6; cursor: not-allowed; }
</style>