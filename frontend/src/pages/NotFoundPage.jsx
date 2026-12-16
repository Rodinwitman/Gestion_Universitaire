import { Link } from 'react-router-dom'

export default function NotFoundPage() {
  return (
    <div className="rounded-xl bg-white p-6 text-center shadow">
      <h1 className="text-2xl font-bold text-slate-900">Page introuvable</h1>
      <Link to="/" className="mt-4 inline-block font-semibold text-indigo-700">
        Retour à l'accueil
      </Link>
    </div>
  )
}
