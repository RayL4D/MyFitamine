/* Petites fonctions d'affichage partagées par les écrans du Vote (dates à la française, fractions) */

/** « mer. 10 déc. » */
export function jour(iso) {
  return new Date(iso).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' })
}

/** « 18 h 30 » (charte : « Mer. 10 déc. · 18 h 30 ») */
export function heure(iso) {
  const d = new Date(iso)
  return `${d.getHours()} h ${String(d.getMinutes()).padStart(2, '0')}`
}

/** « Mer. 10 déc. · 18 h 30 » */
export function jourHeure(iso) {
  const j = jour(iso)
  return `${j.charAt(0).toUpperCase()}${j.slice(1)} · ${heure(iso)}`
}

/** « 18:30:05 » */
export function horloge(date) {
  return date.toLocaleTimeString('fr-FR')
}

/** Valeur d'un champ <input type="datetime-local"> : « 2026-12-14T08:00 » (heure locale) */
export function valeurChamp(date) {
  const deux = (n) => String(n).padStart(2, '0')
  return `${date.getFullYear()}-${deux(date.getMonth() + 1)}-${deux(date.getDate())}T${deux(date.getHours())}:${deux(date.getMinutes())}`
}

/** { num: 2, den: 3 } → « 2/3 » */
export const fraction = (f) => `${f.num}/${f.den}`

/** Participation en pourcentage entier */
export function pourcentage(partie, total) {
  return total === 0 ? 0 : Math.round((partie / total) * 100)
}

export const estClos = (vote) => vote.etat === 'valide' || vote.etat === 'rejete'

/** « Vote de l'association » ou « Vote du groupe Seniors » */
export function libellePortee(vote) {
  return vote.portee === 'association' ? "Vote de l'association" : `Vote du groupe ${vote.groupeNom}`
}
