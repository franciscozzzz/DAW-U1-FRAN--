<script setup>
import '../assets/solicitudes.css'
import RequestStatusBadge from './RequestStatusBadge.vue'

defineProps({
  items: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  error: { type: String, default: '' },
  folio: { type: [Number, String], default: '' }
})

const emit = defineEmits(['close'])

function formatearFecha(valor) {
  if (!valor) return ''
  return new Date(String(valor).replace(' ', 'T')).toLocaleString('es-MX')
}
</script>

<template>
  <div class="modal-backdrop" @click.self="emit('close')">
    <div class="modal-box" role="dialog" aria-modal="true">
      <h2>Historial de la solicitud #{{ folio }}</h2>

      <p v-if="loading" class="modal-info">Cargando historial...</p>
      <p v-else-if="error" class="modal-error" role="alert">{{ error }}</p>
      <p v-else-if="items.length === 0" class="modal-info">Esta solicitud no tiene movimientos.</p>

      <div v-else class="timeline">
        <div v-for="item in items" :key="item.id" class="timeline-item">
          <div class="timeline-head">
            <RequestStatusBadge :status="item.estado_nuevo" />
            <span class="timeline-date">{{ formatearFecha(item.fecha) }}</span>
          </div>
          <p v-if="item.comentario" class="timeline-text">{{ item.comentario }}</p>
          <p class="timeline-user">
            {{ item.usuario }}<span v-if="item.estado_anterior"> · antes: {{ item.estado_anterior }}</span>
          </p>
        </div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-cancel" @click="emit('close')">Cerrar</button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.modal-backdrop { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; padding: 1rem; background: rgba(15, 23, 42, 0.55); }
.modal-box { width: min(520px, 100%); max-height: 85vh; overflow-y: auto; padding: 1.6rem; border-radius: 1rem; background: white; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.3); }
.modal-box h2 { margin: 0 0 1rem; color: #0f172a; font-size: 1.25rem; }
.modal-info { color: #64748b; }
.modal-error { color: #991b1b; font-weight: 600; }
.modal-actions { display: flex; justify-content: flex-end; margin-top: 1.2rem; }
.btn-cancel { padding: 0.7rem 1.1rem; border: 0; border-radius: 0.6rem; font-weight: 700; color: #334155; background: #e2e8f0; cursor: pointer; }
</style>