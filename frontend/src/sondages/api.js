// Appels à l'API des sondages (le proxy de Vite redirige /api vers CodeIgniter)
const BASE = '/api'

async function lire(url) {
  const reponse = await fetch(BASE + url)
  return reponse.json()
}

async function poster(url, corps) {
  const reponse = await fetch(BASE + url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(corps),
  })
  return reponse.json() // { ok: true/false, erreurs: [...] }
}

export const getSondages = (idConversation, idAdherent) =>
  lire(`/conversations/${idConversation}/sondages?adherent_id=${idAdherent}`)

// corps : { auteur_id, question, options: ['...', '...'], date_fin: '2026-12-11T20:00' }
export const creerSondage = (idConversation, corps) => poster(`/conversations/${idConversation}/sondages`, corps)

export const repondreSondage = (idSondage, idAdherent, idOption) =>
  poster(`/sondages/${idSondage}/reponses`, { adherent_id: idAdherent, option_id: idOption })
