import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { parseApiError } from '../../api/errors'
import { deleteEvent, fetchAdminDashboard } from '../../api/events'
import { formatDateTime } from '../../utils/formatDate'

export default function AdminEventsPage() {
  const [events, setEvents] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [actionError, setActionError] = useState('')
  const [deletingId, setDeletingId] = useState(null)
  const [reloadKey, setReloadKey] = useState(0)

  useEffect(() => {
    let ignore = false

    fetchAdminDashboard()
      .then((data) => {
        if (!ignore) setEvents(data)
      })
      .catch((err) => {
        if (!ignore) setError(parseApiError(err).message)
      })
      .finally(() => {
        if (!ignore) setLoading(false)
      })

    return () => {
      ignore = true
    }
  }, [reloadKey])

  const handleDelete = async (event) => {
    const message =
      event.registered_count > 0
        ? `Supprimer « ${event.title} » ? Les ${event.registered_count} inscription(s) seront aussi supprimées.`
        : `Supprimer « ${event.title} » ?`

    if (!window.confirm(message)) {
      return
    }

    setActionError('')
    setDeletingId(event.id)

    try {
      await deleteEvent(event.id)
      setReloadKey((key) => key + 1)
    } catch (err) {
      setActionError(parseApiError(err).message)
    } finally {
      setDeletingId(null)
    }
  }

  if (loading) {
    return <p className="text-center text-slate-600">Chargement...</p>
  }

  if (error) {
    return <p className="rounded bg-red-50 p-3 text-red-700">{error}</p>
  }

  return (
    <div>
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-bold text-slate-900">Gestion des événements</h1>
        <Link
          to="/admin/events/new"
          className="w-full rounded-lg bg-indigo-600 px-4 py-2 text-center font-semibold text-white hover:bg-indigo-700 sm:w-auto"
        >
          Nouvel événement
        </Link>
      </div>

      {actionError && (
        <p className="mt-3 rounded bg-red-50 p-3 text-sm text-red-700">{actionError}</p>
      )}

      {events.length === 0 ? (
        <p className="mt-4 text-slate-600">Aucun événement. Créez-en un avec le bouton ci-dessus.</p>
      ) : (
        <div className="mt-4 space-y-4">
          {events.map((event) => (
            <article key={event.id} className="rounded-xl bg-white p-4 shadow">
              <h2 className="text-lg font-bold text-slate-900">{event.title}</h2>
              <p className="mt-1 text-sm font-medium text-indigo-700">
                {formatDateTime(event.event_date)}
              </p>
              <p className="text-sm text-slate-600">{event.location}</p>

              <dl className="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm text-slate-700">
                <div>
                  <dt className="inline font-medium">Inscrits : </dt>
                  <dd className="inline">
                    {event.registered_count} / {event.capacity}
                  </dd>
                </div>
                <div>
                  <dt className="inline font-medium">Entrées validées : </dt>
                  <dd className="inline">{event.checked_in_count}</dd>
                </div>
              </dl>

              <div className="mt-4 flex gap-2">
                <Link
                  to={`/admin/events/${event.id}/edit`}
                  className="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-center font-semibold text-slate-800 hover:bg-slate-50 sm:flex-none"
                >
                  Modifier
                </Link>
                <button
                  type="button"
                  onClick={() => handleDelete(event)}
                  disabled={deletingId === event.id}
                  className="flex-1 rounded-lg bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700 disabled:opacity-50 sm:flex-none"
                >
                  {deletingId === event.id ? 'Suppression...' : 'Supprimer'}
                </button>
              </div>
            </article>
          ))}
        </div>
      )}
    </div>
  )
}
