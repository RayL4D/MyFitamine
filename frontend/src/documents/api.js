/*
 * Appels à l'API de la partie Documents (le proxy de Vite redirige /api vers CodeIgniter).
 * Connexion simulée pour la démo : l'adhérent·e est envoyé·e dans l'en-tête X-Adherent-Id.
 * En cas de refus, l'API répond 403 avec { ok: false, erreurs: [{ type, contexte, detail }] }.
 */
const BASE = '/api/documents'

let idAdherent = null

/** Profil choisi dans « Connecté en tant que » (envoyé avec chaque appel) */
export function choisirAdherent(id) {
  idAdherent = id
}

async function appeler(url, options = {}) {
  const entetes = { Accept: 'application/json', ...(options.headers ?? {}) }
  if (idAdherent) entetes['X-Adherent-Id'] = String(idAdherent)

  const reponse = await fetch(BASE + url, { ...options, headers: entetes })

  if (!reponse.ok) {
    const donnees = await reponse.json().catch(() => null)
    const details = donnees?.erreurs?.map((e) => e.detail).join(' ')
    const erreur = new Error(details || `Erreur ${reponse.status} : le serveur ne répond pas correctement.`)
    erreur.statut = reponse.status
    erreur.types = donnees?.erreurs?.map((e) => e.type) ?? []
    throw erreur
  }
  return options.blob ? reponse.blob() : reponse.json()
}

const envoyerJson = (url, corps = {}) =>
  appeler(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corps) })

const envoyerFormulaire = (url, champs) => {
  const fd = new FormData()
  Object.entries(champs).forEach(([cle, valeur]) => valeur !== null && valeur !== undefined && fd.append(cle, valeur))
  return appeler(url, { method: 'POST', body: fd })
}

// ----- Consultation -----
export const getAdherentsDemo = () => appeler('/adherents-demo') // { adherents, groupes }
export const getDocuments = () => appeler('')
export const getDocument = (idDocument) => appeler(`/${idDocument}`)
export const getMesDemandes = () => appeler('/mes-demandes')
export const getSansDroitImage = (portee, idGroupe) =>
  appeler(`/sans-droit-image?${new URLSearchParams({ portee, groupe_id: idGroupe ?? '' })}`)

// ----- Bureau -----
export const getDemandesBureau = () => appeler('/bureau/demandes')
export const getCorbeille = () => appeler('/bureau/corbeille')
export const getJournal = () => appeler('/bureau/journal')

// ----- Actions -----
/** d = { titre, portee, groupeId, fichier, officiel, typeOfficiel, sansSante, confirmationImage } */
export const deposer = (d) =>
  envoyerFormulaire('', {
    titre: d.titre,
    portee: d.portee,
    groupe_id: d.portee === 'groupe' ? d.groupeId : null,
    fichier: d.fichier,
    officiel: d.officiel ? '1' : '0',
    type_officiel: d.officiel ? d.typeOfficiel : null,
    sans_sante: d.sansSante ? '1' : '0',
    confirmation_image: d.confirmationImage ? '1' : '0',
  })

/** v = { fichier, commentaire, sansSante, confirmationImage } */
export const publierVersion = (idDocument, v) =>
  envoyerFormulaire(`/${idDocument}/versions`, {
    fichier: v.fichier,
    commentaire: v.commentaire,
    sans_sante: v.sansSante ? '1' : '0',
    confirmation_image: v.confirmationImage ? '1' : '0',
  })

export const demanderSuppression = (idDocument, motif, explication) => envoyerJson(`/${idDocument}/demandes`, { motif, explication })
export const supprimerDocument = (idDocument, motif) => envoyerJson(`/${idDocument}/supprimer`, { motif })
export const restaurerDocument = (idDocument) => envoyerJson(`/${idDocument}/restaurer`)
export const refuserDemande = (idDemande, reponse) => envoyerJson(`/demandes/${idDemande}/refuser`, { reponse })
export const accepterDemande = (idDemande, reponse) => envoyerJson(`/demandes/${idDemande}/accepter`, { reponse })
export const cloturerDemande = (idDemande) => envoyerJson(`/demandes/${idDemande}/cloturer`)

/** Vrai téléchargement : le serveur déchiffre le fichier et l'envoie */
export async function telecharger(idDocument, version) {
  const blob = await appeler(`/${idDocument}/telecharger?version=${version.numero}`, { blob: true })
  const url = URL.createObjectURL(blob)
  const lien = document.createElement('a')
  lien.href = url
  lien.download = version.nom
  document.body.appendChild(lien)
  lien.click()
  lien.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
