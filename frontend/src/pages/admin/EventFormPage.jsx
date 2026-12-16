import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { parseApiError } from '../../api/errors'
import { createEvent, fetchEvent, updateEvent } from '../../api/events'
import FormField from '../../components/FormField'

const EMPTY_FORM = {
  title: '',
  event_date: '',
  location: '',
  description: '',
  capacity: '',
}

export default function EventFormPage() {
  const { id } = useParams()
  const isEdit = id !== undefined
  const navigate = useNavigate()

  const [form, setForm] = useState(EMPTY_FORM)
  const [loading, setLoading] = useState(isEdit)
  const [loadError, setLoadError] = useState('')
  const [error, setError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [submitting, setSubmitting] = useState(false)

  // En modification : charge l'événement pour préremplir le formulaire
  useEffect(() => {
    if (!isEdit) {
      return
    }

    let ignore = false

    fetchEvent(id)
      .then((event) => {
        if (ignore) return

        setForm({
          title: event.title,
          // "2026-12-20 09:30:00" -> "2026-12-20T09:30" (format du champ datetime-local)
          event_date: event.event_date.replace(' ', 'T').slice(0, 16),
          location: event.location,
          description: event.description,
          capacity: String(event.capacity),
        })
      })
      .catch((err) => {
        if (!ignore) setLoadError(parseApiError(err).message)
      })
      .finally(() => {
        if (!ignore) setLoading(false)
      })

    return () => {
      ignore = true
    }
  }, [id, isEdit])

  const handleChange = (event) => {
    setForm({ ...form, [event.target.name]: event.target.value })
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setError('')
    setFieldErrors({})
    setSubmitting(true)

    const payload = {
      title: form.title,
      event_date: form.event_date,
      location: form.location,
      description: form.description,
      capacity: Number(form.capacity),
    }

    try {
      if (isEdit) {
        await updateEvent(id, payload)
      } else {
        await createEvent(payload)
      }
      navigate('/admin/events')
    } catch (err) {
      const parsed = parseApiError(err)
      setError(parsed.message)
      setFieldErrors(parsed.fields)
    } finally {
      setSubmitting(false)
    }
  }

  if (loading) {
    return <p className="text-center text-slate-600">Chargement...</p>
  }

  if (loadError) {
    return (
      <div>
        <p className="rounded bg-red-50 p-3 text-red-700">{loadError}</p>
        <Link to="/admin/events" className="mt-3 inline-block font-semibold text-indigo-700">
          Retour à la liste
        </Link>
      </div>
    )
  }

  return (
    <div className="mx-auto w-full max-w-xl rounded-xl bg-white p-6 shadow">
      <h1 className="text-2xl font-bold text-slate-900">
        {isEdit ? "Modifier l'événement" : 'Nouvel événement'}
      </h1>

      <form onSubmit={handleSubmit} className="mt-4 space-y-4">
        <FormField
          label="Titre"
          name="title"
          value={form.title}
          onChange={handleChange}
          error={fieldErrors.title}
        />
        <FormField
          label="Date et heure"
          name="event_date"
          type="datetime-local"
          value={form.event_date}
          onChange={handleChange}
          error={fieldErrors.event_date}
        />
        <FormField
          label="Lieu"
          name="location"
          value={form.location}
          onChange={handleChange}
          error={fieldErrors.location}
        />
        <FormField
          label="Description"
          name="description"
          as="textarea"
          value={form.description}
          onChange={handleChange}
          error={fieldErrors.description}
        />
        <FormField
          label="Nombre de places"
          name="capacity"
          type="number"
          min="1"
          value={form.capacity}
          onChange={handleChange}
          error={fieldErrors.capacity}
        />

        {error && <p className="rounded bg-red-50 p-2 text-sm text-red-700">{error}</p>}

        <div className="flex gap-2">
          <Link
            to="/admin/events"
            className="flex-1 rounded-lg border border-slate-300 py-2 text-center font-semibold text-slate-800 hover:bg-slate-50"
          >
            Annuler
          </Link>
          <button
            type="submit"
            disabled={submitting}
            className="flex-1 rounded-lg bg-indigo-600 py-2 font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
          >
            {submitting ? 'Enregistrement...' : 'Enregistrer'}
          </button>
        </div>
      </form>
    </div>
  )
}
