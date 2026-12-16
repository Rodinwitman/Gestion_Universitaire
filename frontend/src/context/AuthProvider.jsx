import { useEffect, useState } from 'react'
import api, { TOKEN_KEY } from '../api/client'
import { AuthContext } from './AuthContext'

export default function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // Si un jeton est déjà mémorisé, on attend de savoir à qui il appartient
  const [loading, setLoading] = useState(() => localStorage.getItem(TOKEN_KEY) !== null)

  // Au chargement : retrouve l'utilisateur à partir du jeton mémorisé
  useEffect(() => {
    if (localStorage.getItem(TOKEN_KEY) === null) {
      return
    }

    api
      .get('/api/me')
      .then((response) => setUser(response.data.user))
      .catch(() => localStorage.removeItem(TOKEN_KEY))
      .finally(() => setLoading(false))
  }, [])

  const login = async (email, password) => {
    const response = await api.post('/api/login', { email, password })
    localStorage.setItem(TOKEN_KEY, response.data.token)
    setUser(response.data.user)
  }

  const register = async (name, email, password) => {
    const response = await api.post('/api/register', { name, email, password })
    localStorage.setItem(TOKEN_KEY, response.data.token)
    setUser(response.data.user)
  }

  const logout = () => {
    localStorage.removeItem(TOKEN_KEY)
    setUser(null)
  }

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  )
}
