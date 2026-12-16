import { Html5Qrcode } from 'html5-qrcode'
import { useEffect, useRef, useState } from 'react'
import { parseApiError } from '../../api/errors'
import { checkInTicket, fetchEvents } from '../../api/events'
import ScanResult from '../../components/ScanResult'
import { formatDateTime } from '../../utils/formatDate'

const READER_ID = 'qr-reader'

// Arrête la caméra sans erreur si le scan n'était pas actif
async function stopQuietly(scanner) {
  try {
    await scanner.stop()
    scanner.clear()
  } catch {
    // le scan n'était pas en cours
  }
}

export default function ScanPage() {
  const [events, setEvents] = useState([])
  const [eventId, setEventId] = useState('')
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState('')
  const [scanning, setScanning] = useState(false)
  const [processing, setProcessing] = useState(false)
  const [result, setResult] = useState(null)
  const [error, setError] = useState('')
  const [manualToken, setManualToken] = useState('')

  const scannerRef = useRef(null)
  const lockedRef = useRef(false)

  // Charge la liste des événements pour le choix de l'événement contrôlé
  useEffect(() => {
    let ignore = false

    fetchEvents()
      .then((data) => {
        if (!ignore) setEvents(data)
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
  }, [])

  // Quand on quitte la page : coupe la caméra
  useEffect(() => {
    return () => {
      if (scannerRef.current) {
        stopQuietly(scannerRef.current)
      }
    }
  }, [])

  // Envoie le contenu du QR à l'API et affiche le résultat
  const verify = async (token, selectedEventId) => {
    lockedRef.current = true
    setError('')
    setProcessing(true)

    try {
      setResult(await checkInTicket(token, selectedEventId))
    } catch (err) {
      setError(parseApiError(err).message)
      lockedRef.current = false
    } finally {
      setProcessing(false)
    }
  }

  const startScan = async () => {
    setError('')
    setResult(null)
    lockedRef.current = false

    const selectedId = Number(eventId)

    try {
      const scanner = new Html5Qrcode(READER_ID)
      scannerRef.current = scanner

      await scanner.start(
        { facingMode: 'environment' }, // caméra arrière du téléphone
        { fps: 10, qrbox: { width: 250, height: 250 } },
        (decodedText) => {
          if (lockedRef.current) return
          verify(decodedText.trim(), selectedId)
        },
        () => {}, // appelé quand aucun QR n'est visible : on ignore
      )

      setScanning(true)
    } catch {
      setError(
        "Impossible d'accéder à la caméra. Autorisez-la dans le navigateur (HTTPS ou localhost requis), ou utilisez la saisie manuelle.",
      )
    }
  }

  const stopScan = async () => {
    if (scannerRef.current) {
      await stopQuietly(scannerRef.current)
    }
    setScanning(false)
  }

  const handleNext = () => {
    setResult(null)
    setError('')
    lockedRef.current = false
  }

  const handleManualSubmit = (event) => {
    event.preventDefault()

    if (!eventId || manualToken.trim() === '') {
      return
    }

    verify(manualToken.trim(), Number(eventId))
    setManualToken('')
  }

  if (loading) {
    return <p className="text-center text-slate-600">Chargement...</p>
  }

  if (loadError) {
    return <p className="rounded bg-red-50 p-3 text-red-700">{loadError}</p>
  }

  return (
    <div className="mx-auto w-full max-w-xl">
      <h1 className="text-2xl font-bold text-slate-900">Scanner les billets</h1>

      <div className="mt-4 rounded-xl bg-white p-4 shadow">
        <label htmlFor="event" className="block text-sm font-medium text-slate-700">
          Événement contrôlé
        </label>
        <select
          id="event"
          value={eventId}
          onChange={(event) => setEventId(event.target.value)}
          disabled={scanning}
          className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-base"
        >
          <option value="">Choisir un événement...</option>
          {events.map((event) => (
            <option key={event.id} value={event.id}>
              {event.title} ({formatDateTime(event.event_date)})
            </option>
          ))}
        </select>

        {scanning ? (
          <button
            type="button"
            onClick={stopScan}
            className="mt-3 w-full rounded-lg bg-slate-700 py-2 font-semibold text-white hover:bg-slate-800"
          >
            Arrêter le scan
          </button>
        ) : (
          <button
            type="button"
            onClick={startScan}
            disabled={!eventId}
            className="mt-3 w-full rounded-lg bg-indigo-600 py-2 font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
          >
            Démarrer le scan
          </button>
        )}
      </div>

      {processing && <p className="mt-4 text-center text-slate-600">Vérification...</p>}

      {error && <p className="mt-4 rounded bg-red-50 p-3 text-sm text-red-700">{error}</p>}

      {result && (
        <div className="mt-4">
          <ScanResult result={result} />
          <button
            type="button"
            onClick={handleNext}
            className="mt-3 w-full rounded-lg border border-slate-300 bg-white py-2 font-semibold text-slate-800 hover:bg-slate-50"
          >
            Scanner le suivant
          </button>
        </div>
      )}

      <div id={READER_ID} className="mt-4 w-full overflow-hidden rounded-xl" />

      <form onSubmit={handleManualSubmit} className="mt-4 rounded-xl bg-white p-4 shadow">
        <label htmlFor="token" className="block text-sm font-medium text-slate-700">
          Saisie manuelle du code (secours)
        </label>
        <input
          id="token"
          type="text"
          value={manualToken}
          onChange={(event) => setManualToken(event.target.value)}
          autoComplete="off"
          className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-base"
        />
        <button
          type="submit"
          disabled={!eventId || processing}
          className="mt-3 w-full rounded-lg bg-indigo-600 py-2 font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
        >
          Vérifier
        </button>
        {!eventId && (
          <p className="mt-2 text-sm text-slate-500">Choisissez d'abord un événement.</p>
        )}
      </form>
    </div>
  )
}
