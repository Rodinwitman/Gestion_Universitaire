import axios from 'axios'

export const TOKEN_KEY = 'token'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
  timeout: 10000, // 10 secondes maximum par requête
})

// Avant chaque requête : ajoute le jeton s'il existe
api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

// Après chaque réponse : un jeton refusé (401) renvoie à la page de connexion
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const url = error.config?.url ?? ''
    const isAuthForm = url.endsWith('/api/login') || url.endsWith('/api/register')

    // Sur les formulaires de connexion/inscription, un 401 est une simple erreur d'identifiants
    if (error.response?.status === 401 && !isAuthForm && localStorage.getItem(TOKEN_KEY)) {
      localStorage.removeItem(TOKEN_KEY)
      window.location.assign('/login')
    }

    return Promise.reject(error)
  },
)

export default api
