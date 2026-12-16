import { useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { parseApiError } from '../api/errors'
import FormField from '../components/FormField'
import useAuth from '../context/useAuth'

export default function LoginPage() {
  const { user, login } = useAuth()
  const navigate = useNavigate()
  const [form, setForm] = useState({ email: '', password: '' })
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)

  // Déjà connecté : inutile de rester sur la page de connexion
  if (user) {
    return <Navigate to="/" replace />
  }

  const handleChange = (event) => {
    setForm({ ...form, [event.target.name]: event.target.value })
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setError('')
    setSubmitting(true)

    try {
      await login(form.email, form.password)
      navigate('/')
    } catch (err) {
      setError(parseApiError(err).message)
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="mx-auto mt-6 w-full max-w-md rounded-xl bg-white p-6 shadow">
      <h1 className="text-2xl font-bold text-slate-900">Connexion</h1>

      <form onSubmit={handleSubmit} className="mt-4 space-y-4">
        <FormField
          label="Adresse e-mail"
          name="email"
          type="email"
          autoComplete="email"
          value={form.email}
          onChange={handleChange}
        />
        <FormField
          label="Mot de passe"
          name="password"
          type="password"
          autoComplete="current-password"
          value={form.password}
          onChange={handleChange}
        />

        {error && <p className="rounded bg-red-50 p-2 text-sm text-red-700">{error}</p>}

        <button
          type="submit"
          disabled={submitting}
          className="w-full rounded-lg bg-indigo-600 py-2 font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
        >
          {submitting ? 'Connexion...' : 'Se connecter'}
        </button>
      </form>

      <p className="mt-4 text-center text-sm text-slate-600">
        Pas de compte ?{' '}
        <Link to="/register" className="font-semibold text-indigo-700">
          Créer un compte
        </Link>
      </p>
    </div>
  )
}
