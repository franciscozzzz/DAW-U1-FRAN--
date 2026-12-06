const API_URL = '/api'

async function request(path, { method = 'GET', body } = {}) {
  const response = await fetch(`${API_URL}${path}`, {
    method,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      ...(body !== undefined ? { 'Content-Type': 'application/json' } : {})
    },
    body: body !== undefined ? JSON.stringify(body) : undefined
  })

  const contentType = response.headers.get('content-type') || ''
  if (!contentType.includes('application/json')) {
    throw new Error('El servidor no devolvió JSON.')
  }

  const data = await response.json()

  if (response.status === 401) {
    throw new Error('La sesión no es válida.')
  }

  if (!response.ok) {
    throw new Error(data.message || 'Ocurrió un error en la solicitud.')
  }

  return data
}

export async function listarMisSolicitudes() {
  const r = await request('/solicitudes/mine.php')
  return r.data
}

export async function listarSolicitudes() {
  const r = await request('/solicitudes/index.php')
  return r.data
}

export function crearSolicitud(data) {
  return request('/solicitudes/store.php', { method: 'POST', body: data })
}

export const autorizarSolicitud = id =>
  request(`/solicitudes/authorize.php?id=${id}`, { method: 'PATCH' })

export const rechazarSolicitud = (id, observaciones) =>
  request(`/solicitudes/reject.php?id=${id}`, {
    method: 'PATCH',
    body: { observaciones }
  })

export const programarSolicitud = (id, data) =>
  request(`/solicitudes/schedule.php?id=${id}`, {
    method: 'PATCH',
    body: data
  })

export const iniciarSolicitud = id =>
  request(`/solicitudes/start.php?id=${id}`, { method: 'PATCH' })

export const completarSolicitud = (id, observaciones = '') =>
  request(`/solicitudes/complete.php?id=${id}`, {
    method: 'PATCH',
    body: { observaciones }
  })

export const cancelarSolicitud = (id, observaciones = '') =>
  request(`/solicitudes/cancel.php?id=${id}`, {
    method: 'PATCH',
    body: { observaciones }
  })

export async function obtenerHistorial(id) {
  const r = await request(`/solicitudes/history.php?id=${id}`)
  return r.data
}