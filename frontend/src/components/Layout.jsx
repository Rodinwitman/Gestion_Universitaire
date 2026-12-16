import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import useAuth from '../context/useAuth'

// Style d'un lien du menu : plus clair quand il correspond à la page affichée
const linkClass = ({ isActive }) =>
  `rounded px-3 py-1 text-sm font-medium ${isActive ? 'bg-white/25' : 'hover:bg-white/15'}`

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()

  const handleLogout = () => {
    logout()
    navigate('/login')
  }

  return (
    <div className="min-h-screen bg-slate-100">
      <header className="bg-indigo-700 text-white">
        <div className="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-2 px-4 py-3">
          <Link to="/" className="text-lg font-bold">
            Événements univ.
          </Link>

          {user && (
            <div className="flex items-center gap-3 text-sm">
              <span>{user.name}</span>
              <button
                onClick={handleLogout}
                className="rounded bg-white/20 px-3 py-1 hover:bg-white/30"
              >
                Déconnexion
              </button>
            </div>
          )}
        </div>

        {user && (
          <nav className="mx-auto flex max-w-4xl flex-wrap gap-2 px-4 pb-3">
            <NavLink to="/" end className={linkClass}>
              Événements
            </NavLink>
            {user.role === 'student' && (
              <NavLink to="/my-tickets" className={linkClass}>
                Mes billets
              </NavLink>
            )}
            {user.role === 'admin' && (
              <>
                <NavLink to="/admin/events" className={linkClass}>
                  Gérer les événements
                </NavLink>
                <NavLink to="/admin/scan" className={linkClass}>
                  Scanner
                </NavLink>
              </>
            )}
          </nav>
        )}
      </header>

      <main className="mx-auto max-w-4xl p-4">
        <Outlet />
      </main>
    </div>
  )
}

