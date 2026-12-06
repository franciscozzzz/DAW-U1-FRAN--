<script setup>
import { onMounted, ref } from 'vue'
import DataGrid from '../../components/DataGrid.vue'
import RequestStatusBadge from '../../components/RequestStatusBadge.vue'
import RequestActionModal from '../../components/RequestActionModal.vue'
import RequestHistoryModal from '../../components/RequestHistoryModal.vue'
import {
  listarSolicitudes,
  autorizarSolicitud,
  rechazarSolicitud,
  programarSolicitud,
  iniciarSolicitud,
  completarSolicitud,
  cancelarSolicitud,
  obtenerHistorial
} from '../../services/requestsApi'

const solicitudes = ref([])
const loading = ref(false)
const error = ref('')
const mensaje = ref('')

const accionActual = ref(null)
const procesando = ref(false)
const errorAccion = ref('')

const historialAbierto = ref(false)
const historialItems = ref([])
const historialLoading = ref(false)
const historialError = ref('')
const historialFolio = ref('')

function formatearFecha(valor) {
  if (!valor) return '—'
  return new Date(String(valor).replace(' ', 'T')).toLocaleString('es-MX')
}

function formatearPrecio(valor) {
  const numero = Number(valor)
  if (Number.isNaN(numero)) return '$0.00'
  return numero.toLocaleString('es-MX', { style: 'currency', currency: 'MXN' })
}

const columns = [
  { key: 'id', label: 'Folio' },
  { key: 'cliente', label: 'Cliente' },
  { key: 'servicio', label: 'Servicio' },
  { key: 'precio_contratado', label: 'Precio', formatter: formatearPrecio },
  { key: 'fecha_solicitud', label: 'Fecha de solicitud', formatter: formatearFecha },
  { key: 'fecha_programada', label: 'Programación', formatter: formatearFecha },
  { key: 'estado', label: 'Estado' },
  { key: 'administrador', label: 'Administrador', formatter: v => v || '—' },
  { key: 'actions', label: 'Acciones' }
]

const accionesPorEstado = {
  SOLICITADA: [
    { type: 'AUTHORIZE', label: 'Autorizar' },
    { type: 'REJECT', label: 'Rechazar', danger: true }
  ],
  AUTORIZADA: [
    { type: 'SCHEDULE', label: 'Programar' },
    { type: 'CANCEL', label: 'Cancelar', danger: true }
  ],
  PROGRAMADA: [
    { type: 'START', label: 'Iniciar' },
    { type: 'CANCEL', label: 'Cancelar', danger: true }
  ],
  EN_PROCESO: [
    { type: 'COMPLETE', label: 'Completar' }
  ]
}

function accionesDe(row) {
  return accionesPorEstado[row.estado] || []
}

async function cargar() {
  loading.value = true
  error.value = ''
  try {
    solicitudes.value = await listarSolicitudes()
  } catch (e) {
    error.value = e.message || 'No fue posible consultar las solicitudes'
  } finally {
    loading.value = false
  }
}

function abrirAccion(type, request) {
  errorAccion.value = ''
  accionActual.value = { type, request }
}

async function procesar(payload) {
  procesando.value = true
  errorAccion.value = ''
  try {
    switch (payload.action) {
      case 'AUTHORIZE':
        await autorizarSolicitud(payload.id)
        break
      case 'REJECT':
        await rechazarSolicitud(payload.id, payload.observaciones)
        break
      case 'SCHEDULE':
        await programarSolicitud(payload.id, {
          fecha_programada: payload.fecha_programada,
          observaciones: payload.observaciones
        })
        break
      case 'START':
        await iniciarSolicitud(payload.id)
        break
      case 'COMPLETE':
        await completarSolicitud(payload.id, payload.observaciones)
        break
      case 'CANCEL':
        await cancelarSolicitud(payload.id, payload.observaciones)
        break
    }
    accionActual.value = null
    mensaje.value = 'La solicitud se actualizó correctamente.'
    await cargar()
  } catch (e) {
    errorAccion.value = e.message || 'No fue posible completar la acción'
  } finally {
    procesando.value = false
  }
}

async function verHistorial(row) {
  historialFolio.value = row.id
  historialItems.value = []
  historialError.value = ''
  historialLoading.value = true
  historialAbierto.value = true
  try {
    historialItems.value = await obtenerHistorial(row.id)
  } catch (e) {
    historialError.value = e.message || 'No fue posible consultar el historial'
  } finally {
    historialLoading.value = false
  }
}

onMounted(cargar)
</script>

<template>
  <section class="requests-page">
    <header class="page-head">
      <h1>Solicitudes de servicio</h1>
      <p>Autoriza, programa y da seguimiento a las solicitudes de los clientes.</p>
    </header>

    <div v-if="mensaje" class="success-box" role="status">
      <span>{{ mensaje }}</span>
      <button type="button" class="success-close" @click="mensaje = ''">×</button>
    </div>

    <div v-if="loading" class="state-box">Consultando solicitudes...</div>

    <div v-else-if="error" class="state-box error-box" role="alert">
      <p>{{ error }}</p>
      <button type="button" class="btn-retry" @click="cargar">Intentar nuevamente</button>
    </div>

    <DataGrid
      v-else
      :rows="solicitudes"
      :columns="columns"
      title="Solicitudes de servicio"
      file-name="solicitudes"
    >
      <template #cell-estado="{ row }">
        <RequestStatusBadge :status="row.estado" />
      </template>

      <template #cell-actions="{ row }">
        <div class="row-actions">
          <button
            v-for="accion in accionesDe(row)"
            :key="accion.type"
            type="button"
            class="btn-row"
            :class="{ 'btn-row-danger': accion.danger }"
            @click="abrirAccion(accion.type, row)"
          >
            {{ accion.label }}
          </button>
          <button type="button" class="btn-row btn-row-soft" @click="verHistorial(row)">Historial</button>
        </div>
      </template>
    </DataGrid>

    <RequestActionModal
      v-if="accionActual"
      :type="accionActual.type"
      :request="accionActual.request"
      :loading="procesando"
      :error="errorAccion"
      @confirm="procesar"
      @cancel="accionActual = null"
    />

    <RequestHistoryModal
      v-if="historialAbierto"
      :items="historialItems"
      :loading="historialLoading"
      :error="historialError"
      :folio="historialFolio"
      @close="historialAbierto = false"
    />
  </section>
</template>

<style scoped>
.requests-page { display: grid; gap: 1.5rem; }
.page-head h1 { margin: 0 0 0.3rem; color: #0f172a; }
.page-head p { margin: 0; color: #64748b; }
.state-box { display: grid; place-items: center; gap: 0.75rem; min-height: 160px; padding: 2rem; text-align: center; border-radius: 1rem; background: white; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.07); }
.error-box { color: #991b1b; }
.btn-retry { padding: 0.65rem 1rem; border: 0; border-radius: 0.6rem; color: white; background: #4f46e5; cursor: pointer; }
.success-box { display: flex; align-items: center; gap: 1rem; padding: 0.9rem 1.1rem; border-radius: 0.8rem; color: #166534; background: #dcfce7; font-weight: 600; }
.success-close { margin-left: auto; border: 0; background: transparent; color: #166534; font-size: 1.4rem; line-height: 1; cursor: pointer; }
.row-actions { display: flex; flex-wrap: wrap; gap: 0.4rem; }
.btn-row { padding: 0.4rem 0.7rem; border: 0; border-radius: 0.5rem; font-size: 0.82rem; color: white; background: #4f46e5; cursor: pointer; }
.btn-row-danger { color: #991b1b; background: #fee2e2; }
.btn-row-soft { color: #1e293b; background: #e2e8f0; }
</style>