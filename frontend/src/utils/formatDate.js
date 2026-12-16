const formatter = new Intl.DateTimeFormat('fr-FR', {
  dateStyle: 'full',
  timeStyle: 'short',
})

// Les dates de l'API ont la forme "2026-12-20 09:30:00" (heure locale, sans fuseau)
export function formatDateTime(value) {
  return formatter.format(new Date(value.replace(' ', 'T')))
}

