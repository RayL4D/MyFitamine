/*
 * Appels à l'API de la partie Vote (le proxy de Vite redirige /api vers CodeIgniter).
 * Connexion simulée pour la démo : l'adhérent·e est envoyé·e dans l'en-tête X-Adherent-Id.
 * En cas de refus, l'API répond 403 avec { ok: false, erreurs: [{ type, contexte, detail }] }.
 */
const BASE = '/api/votes'

async function appeler(url, idAdherent, options = {}) {
  const entetes = { Accept: 'application/json' }
  if (idAdherent) entetes['X-Adherent-Id'] = String(idAdherent)
  if (options.body) entetes['Content-Type'] = 'application/json'

  const reponse = await fetch(BASE + url, { ...options, headers: entetes })
  const donnees = await reponse.json().catch(() => null)

  if (!reponse.ok) {
    // Ex. « Vous avez déjà voté. » ; plusieurs erreurs possibles en même temps
    const details = donnees?.erreurs?.map((e) => e.detail).join(' ')
    throw new Error(details || `Erreur ${reponse.status} : le serveur ne répond pas correctement.`)
  }
  return donnees
}

const envoyer = (methode, url, idAdherent, corps) =>
  appeler(url, idAdherent, { method: methode, body: JSON.stringify(corps) })

// ----- Consultation -----
export const getAdherentsDemo = () => appeler('/adherents-demo')
export const getParametres = () => appeler('/parametres')
export const getVotes = (idAdherent) => appeler('', idAdherent)
export const getMesGroupes = (idAdherent) => appeler('/mes-groupes', idAdherent)

export function getApercuVotants(portee, idGroupe, dateDebut) {
  const parametres = new URLSearchParams({ portee, date_debut: dateDebut })
  if (idGroupe !== null) parametres.set('groupe_id', String(idGroupe))
  return appeler(`/apercu-votants?${parametres}`)
}

// ----- Actions -----
export const voter = (idAdherent, idVote, choix) => envoyer('POST', `/${idVote}/bulletins`, idAdherent, { choix })

/** nouveau = { portee, groupe_id, titre, description, date_debut, date_fin } */
export const creerVote = (idAdherent, nouveau) => envoyer('POST', '', idAdherent, nouveau)

/** quorum et majorite = { num, den } */
export const modifierParametres = (idAdherent, quorum, majorite) =>
  envoyer('PUT', '/parametres', idAdherent, { quorum, majorite })
