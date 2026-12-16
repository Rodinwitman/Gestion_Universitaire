import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { parseApiError } from '../api/errors'
import { fetchEvents, fetchMyRegistrations, registerToEvent } from '../api/events'
import EventCard from '../components/EventCard'
import useAuth from '../context/useAuth'

export default function EventsPage() {
  const { user } = useAuth()
  const navigate = useNavigate()
  const isStudent = user.role === 'student'

  const [events, setEvents] = useState([])
  const [registeredIds, setRegisteredIds] = useState(new Set())
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [pendingId, setPendingId] = useState(null)
  const [actionError, setActionError] = useState('')
  const [reloadKey, setReloadKey] = useState(0)

  // Charge les événements (et, pour un étudiant, ses inscriptions)
  useEffect(() => {
    let ignore = false

    async function load() {
      try {
        const requests = [fetchEvents()]
        if (isStudent) {
          requests.push(fetchMyRegistrations())
        }

        const [eventsData, registrationsData] = await Promise.all(requests)

        if (ignore) return

        setEvents(eventsData)
        if (registrationsData) {
          setRegisteredIds(new Set(registrationsData.map((registration) => registration.event.id)))
        }
      } catch (err) {
        if (!ignore) setError(parseApiError(err).message)
      } finally {
        if (!ignore) setLoading(false)
      }
    }

    load()

    return () => {
      ignore = true
    }
  }, [isStudent, reloadKey])

  const handleRegister = async (eventId) => {
    setActionError('')
    setPendingId(eventId)

    try {
      const registration = await registerToEvent(eventId)
      navigate('/my-tickets', { state: { newId: registration.id } })
    } catch (err) {
      setActionError(parseApiError(err).message)
      // La situation a pu changer (événement complet...) : on recharge la liste
      setReloadKey((key) => key + 1)
    } finally {
      setPendingId(null)
    }
  }

  if (loading) {
    return <p className="text-center text-slate-600">Chargement des événements...</p>
  }

  if (error) {
    return <p className="rounded bg-red-50 p-3 text-red-700">{error}</p>
  }

  return (
    <div>
      <h1 className="text-2xl font-bold text-slate-900">Événements</h1>

      {actionError && (
        <p className="mt-3 rounded bg-red-50 p-3 text-sm text-red-700">{actionError}</p>
      )}

      {events.length === 0 ? (
        <p className="mt-4 text-slate-600">Aucun événement pour le moment.</p>
      ) : (
        <div className="mt-4 space-y-4">
          {events.map((event) => (
            <EventCard
              key={event.id}
              event={event}
              isStudent={isStudent}
              registered={registeredIds.has(event.id)}
              pending={pendingId === event.id}
              onRegister={handleRegister}
            />
          ))}
        </div>
      )}
    </div>
  )
}
