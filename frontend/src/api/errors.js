// Transforme une erreur Axios en { message, fields } affichables
export function parseApiError(error) {
  if (error.response?.data) {
    const { error: message, fields } = error.response.data

    return {
      message: message ?? 'Une erreur est survenue.',
      fields: fields ?? {},
    }
  }

  return { message: 'Impossible de joindre le serveur.', fields: {} }
}
