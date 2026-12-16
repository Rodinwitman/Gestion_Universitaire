import { formatDateTime } from '../utils/formatDate'

const STYLES = {
  valid: { box: 'border-green-600 bg-green-100 text-green-900', title: 'Entrée autorisée' },
  already_used: { box: 'border-red-600 bg-red-100 text-red-900', title: 'Billet déjà utilisé' },
  wrong_event: { box: 'border-amber-600 bg-amber-100 text-amber-900', title: 'Mauvais événement' },
  invalid: { box: 'border-red-600 bg-red-100 text-red-900', title: 'QR code invalide' },
}

const TIME_LABELS = {
  valid: 'Entrée enregistrée le',
  already_used: 'Première entrée le',
}

export default function ScanResult({ result }) {
  const style = STYLES[result.status] ?? STYLES.invalid
  const timeLabel = TIME_LABELS[result.status]

  return (
    <div role="status" className={`rounded-xl border-2 p-4 ${style.box}`}>
      <p className="text-xl font-bold">{style.title}</p>
      <p className="mt-1">{result.message}</p>

      {result.student_name && (
        <dl className="mt-3 space-y-1 text-sm">
          <div>
            <dt className="inline font-medium">Étudiant : </dt>
            <dd className="inline">{result.student_name}</dd>
          </div>
          <div>
            <dt className="inline font-medium">Événement du billet : </dt>
            <dd className="inline">{result.event_title}</dd>
          </div>
          {timeLabel && result.checked_in_at && (
            <div>
              <dt className="inline font-medium">{timeLabel} : </dt>
              <dd className="inline">{formatDateTime(result.checked_in_at)}</dd>
            </div>
          )}
        </dl>
      )}
    </div>
  )
}

