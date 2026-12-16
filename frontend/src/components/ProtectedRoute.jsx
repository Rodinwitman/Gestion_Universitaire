import { Navigate } from 'react-router-dom'
import useAuth from '../context/useAuth'

// role (optionnel) : "admin" ou "student" pour restreindre une page à un rôle
export default function ProtectedRoute({ children, role }) {
  const { user, loading } = useAuth()

  if (loading) {
    return <p className="p-4 text-center text-slate-600">Chargement...</p>
  }

  if (!user) {
    return <Navigate to="/login" replace />
  }

  if (role && user.role !== role) {
    return <Navigate to="/" replace />
  }

  return children
}
