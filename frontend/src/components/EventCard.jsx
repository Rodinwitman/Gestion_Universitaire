import { Link } from 'react-router-dom'
import { formatDateTime } from '../utils/formatDate'

export default function EventCard({ event, isStudent, registered, pending, onRegister }) {
  const full = event.places_left === 0
  const plural = event.places_left > 1 ? 's' : ''

  return (
    <article className="rounded-xl bg-white p-4 shadow">
      <h2 className="text-lg font-bold text-slate-900">{event.title}</h2>
      <p className="mt-1 text-sm font-medium text-indigo-700">{formatDateTime(event.event_date)}</p>
      <p className="text-sm text-slate-600">{event.location}</p>
      <p className="mt-2 whitespace-pre-line text-slate-700">{event.description}</p>

      <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
        {full ? (
          <span className="rounded-full bg-red-100 px-3 py-1 text-sm font-semibold text-red-800">
            Complet
          </span>
        ) : (
          <span className="text-sm text-slate-600">
            {event.places_left} place{plural} restante{plural} sur {event.capacity}
          </span>
        )}

        {isStudent && registered && (
          <div className="flex items-center gap-3">
            <span className="rounded-full bg-green-100 px-3 py-1 text-sm font-semibold text-green-800">
              Inscrit
            </span>
            <Link to="/my-tickets" className="text-sm font-semibold text-indigo-700">
              Voir mon QR code
            </Link>
          </div>
        )}

        {isStudent && !registered && (
          <button
            type="button"
            onClick={() => onRegister(event.id)}
            disabled={pending || full}
            className="w-full rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
          >
            {pending ? 'Inscription...' : "S'inscrire"}
          </button>
        )}
      </div>
    </article>
  )
}
