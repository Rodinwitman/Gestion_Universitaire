import api from './client'

export async function fetchEvents() {
  const response = await api.get('/api/events')
  return response.data.events
}

export async function fetchEvent(id) {
  const response = await api.get(`/api/events/${id}`)
  return response.data.event
}

export async function createEvent(data) {
  const response = await api.post('/api/events', data)
  return response.data.event
}

export async function updateEvent(id, data) {
  const response = await api.put(`/api/events/${id}`, data)
  return response.data.event
}

export async function deleteEvent(id) {
  await api.delete(`/api/events/${id}`)
}

export async function fetchAdminDashboard() {
  const response = await api.get('/api/admin/dashboard')
  return response.data.events
}

export async function fetchMyRegistrations() {
  const response = await api.get('/api/my-registrations')
  return response.data.registrations
}

export async function registerToEvent(eventId) {
  const response = await api.post(`/api/events/${eventId}/register`)
  return response.data.registration
}

// L'API répond 409 ou 404 pour "déjà utilisé", "mauvais événement" ou "invalide" :
// ce sont des résultats normaux d'un scan, pas des pannes. On les renvoie tels quels.
export async function checkInTicket(token, eventId) {
  try {
    const response = await api.post('/api/checkin', { token, event_id: eventId })
    return response.data
  } catch (error) {
    if (error.response?.data?.status) {
      return error.response.data
    }
    throw error
  }
}

