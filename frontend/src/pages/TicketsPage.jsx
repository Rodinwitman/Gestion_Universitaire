import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { parseApiError } from '../api/errors'
import { fetchMyRegistrations } from '../api/events'
import { formatDateTime } from '../utils/formatDate'

export default function TicketsPage() {
  const location = useLocation()
  const newId = location.state?.newId

  const [tickets, setTickets] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let ignore = false

    fetchMyRegistrations()
      .then((data) => {
        if (!ignore) setTickets(data)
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
  }, [])

  if (loading) {
    return <p className="text-center text-slate-600">Chargement de vos billets...</p>
  }

  if (error) {
    return <p className="rounded bg-red-50 p-3 text-red-700">{error}</p>
  }

  return (
    <div>
      <h1 className="text-2xl font-bold text-slate-900">Mes billets</h1>

      {newId && (
        <p className="mt-3 rounded bg-green-50 p-3 text-sm text-green-800">
          Inscription confirmée ! Voici votre QR code d'entrée. Une confirmation vous est aussi envoyée par e-mail.
        </p>
      )}

      {tickets.length === 0 ? (
        <p className="mt-4 text-slate-600">
          Vous n'avez pas encore de billet.{' '}
          <Link to="/" className="font-semibold text-indigo-700">
            Voir les événements
          </Link>
        </p>
      ) : (
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          {tickets.map((ticket) => (
            <article
              key={ticket.id}
              className={`rounded-xl bg-white p-4 text-center shadow ${
                ticket.id === newId ? 'ring-2 ring-indigo-500' : ''
              }`}
            >
              <h2 className="font-bold text-slate-900">{ticket.event.title}</h2>
              <p className="text-sm font-medium text-indigo-700">
                {formatDateTime(ticket.event.event_date)}
              </p>
              <p className="text-sm text-slate-600">{ticket.event.location}</p>

              <img
                src={ticket.qr_code}
                alt={`QR code d'entrée pour ${ticket.event.title}`}
                className={`mx-auto mt-3 h-56 w-56 max-w-full ${ticket.checked_in ? 'opacity-30' : ''}`}
              />

              {ticket.checked_in ? (
                <p className="mt-2 text-sm font-semibold text-slate-600">
                  Entrée validée le {formatDateTime(ticket.checked_in_at)}
                </p>
              ) : (
                <p className="mt-2 text-sm font-semibold text-green-700">
                  Billet valide : présentez ce QR code à l'entrée
                </p>
              )}
            </article>
          ))}
        </div>
      )}

      <p className="mt-4 text-center text-xs text-slate-500">
        Votre QR code est personnel : ne le partagez pas.
      </p>
    </div>
  )
}
