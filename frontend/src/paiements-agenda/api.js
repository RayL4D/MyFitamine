/*
 * Appels à l'API des parties Paiements et Agenda (le proxy de Vite redirige /api vers CodeIgniter).
 * Connexion simulée pour la démo : sans en-tête X-Adherent-Id, le serveur prend Marc (1, bureau).
 * En cas de refus, l'API répond 403 avec { ok: false, erreurs: [{ type, contexte, detail }] }.
 */

// Appel JSON : renvoie la réponse, ou lève { erreurs: [...] } si le serveur refuse
export async function api(url, methode = 'GET', corps) {
  const reponse = await fetch(url, {
    method: methode,
    headers: corps ? { 'Content-Type': 'application/json', Accept: 'application/json' } : { Accept: 'application/json' },
    body: corps && JSON.stringify(corps),
  })
  const donnees = await reponse.json().catch(() => ({}))
  if (!reponse.ok) throw donnees
  return donnees
}

const HORS_LIGNE = 'Le serveur ne répond pas. Vérifiez que l\'API est lancée (php spark serve ou Docker).'

/**
 * Transforme les erreurs du serveur en { champ: message } pour le formulaire.
 * champs : { TYPE_ERREUR: 'nom_du_champ' } ; les autres erreurs vont dans « general ».
 */
export function erreursDe(e, champs = {}) {
  const liste = e?.erreurs ?? []
  if (liste.length === 0) return { general: HORS_LIGNE }
  return liste.reduce((acc, { type, detail }) => {
    const champ = champs[type] ?? 'general'
    return { ...acc, [champ]: acc[champ] ? `${acc[champ]} ${detail}` : detail }
  }, {})
}
