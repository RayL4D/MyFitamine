import { useEffect } from 'react'

/* Petites aides partagées par les écrans de la partie Documents */

export const FORMATS = ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'jpg', 'jpeg', 'png']
export const TAILLE_MAX = 20 * 1024 * 1024 // 20 Mo
export const TYPES_OFFICIELS = ['Statuts', 'Règlement intérieur', "Procès-verbal d'AG", 'Compte-rendu', 'Autre']

export const MOTIFS = {
  erreur: 'Document erroné',
  obsolete: 'Document obsolète',
  donnees_personnelles: 'Contient mes données personnelles',
  image: "Problème de droit à l'image",
  autre: 'Autre',
}

export const STATUTS = {
  en_attente: { texte: 'En attente', type: 'attente' },
  refusee: { texte: 'Refusée', type: 'danger' },
  acceptee: { texte: 'Acceptée', type: 'ok' },
  corrigee: { texte: 'Corrigée', type: 'info' },
  cloturee: { texte: 'Clôturée', type: 'neutre' },
}

/** Titre affiché devant la réponse du bureau, selon le statut */
export function libelleReponse(statut) {
  return {
    acceptee: 'Document supprimé par le bureau — motif :',
    refusee: 'Demande refusée par le bureau — explication :',
    corrigee: 'Version corrigée :',
    cloturee: 'Clôturée :',
  }[statut] ?? 'Réponse :'
}

export function estImage(fichier) {
  return !!fichier && /\.(jpe?g|png)$/i.test(fichier.name ?? fichier)
}

/** Vérification rapide dans le navigateur (le serveur revérifie tout) */
export function verifierFichier(fichier) {
  if (!fichier) return 'Choisissez un fichier.'
  const extension = fichier.name.split('.').pop().toLowerCase()
  if (!FORMATS.includes(extension)) return 'Format refusé : PDF, Word, ODT, Excel, JPG ou PNG uniquement.'
  if (fichier.size > TAILLE_MAX) return 'Fichier trop lourd : 20 Mo maximum.'
  return null
}

/** 2026-11-25 -> 25/11/2026 */
export function formatDate(iso) {
  if (!iso) return ''
  const [a, m, j] = iso.slice(0, 10).split('-')
  return `${j}/${m}/${a}`
}

export const nomComplet = (a) => (a ? `${a.prenom} ${a.nom}` : '')

export function libelleRole(a) {
  if (!a) return ''
  if (a.estBureau) return 'Bureau'
  if (a.responsableDe.length > 0) return 'Responsable'
  return 'Adhérent·e'
}

/** Groupes où l'adhérent peut déposer (le bureau : tous) */
export function mesGroupes(moi, groupes) {
  if (!moi) return []
  return moi.estBureau ? groupes : groupes.filter((g) => moi.groupes.includes(g.id) || moi.responsableDe.includes(g.id))
}

export function libellePortee(doc, groupes) {
  if (doc.portee === 'club') return 'Tout le club'
  if (doc.portee === 'groupe') return groupes.find((g) => g.id === doc.groupe)?.nom ?? 'Groupe'
  return 'Bureau'
}

/** Appelle « charger » tout de suite puis toutes les 3 s : les changements des autres apparaissent seuls */
export function useRafraichir(charger, deps = [], ms = 3000) {
  useEffect(() => {
    charger()
    const id = setInterval(charger, ms)
    return () => clearInterval(id)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, deps)
}
