// Petites fonctions de mise en forme partagées par les écrans de la messagerie

/** « Julie Lemoine » → « Julie L. » */
export function nomCourt(nomComplet = '') {
  const [prenom, ...reste] = (nomComplet ?? '').trim().split(/\s+/)
  return reste.length ? `${prenom} ${reste.join(' ')[0]}.` : prenom
}

/** « Équipe Seniors » → « ES », « Annonces » → « A » */
export function initiales(nom = '') {
  const sansAccents = nom.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
  return sansAccents.trim().split(/\s+/).slice(0, 2).map((mot) => mot[0]).join('').toUpperCase()
}

/** Date SQL « 2026-12-10 14:15:00 » → objet Date */
export function versDate(dateSql) {
  return dateSql ? new Date(dateSql.replace(' ', 'T')) : null
}

function memeJour(a, b) {
  return a.toDateString() === b.toDateString()
}

function veille() {
  const d = new Date()
  d.setDate(d.getDate() - 1)
  return d
}

/** Heure affichée sous un message : « 14:15 » */
export function heure(dateSql) {
  return dateSql?.slice(11, 16) ?? ''
}

/** Date courte de la liste : « 14:15 », « Hier », « Lun. », « 08/12 » */
export function dateCourte(dateSql) {
  const d = versDate(dateSql)
  if (!d) return ''
  const maintenant = new Date()
  if (memeJour(d, maintenant)) return heure(dateSql)
  if (memeJour(d, veille())) return 'Hier'
  if (maintenant - d < 6 * 24 * 3600 * 1000) {
    const jour = d.toLocaleDateString('fr-FR', { weekday: 'short' })
    return jour.charAt(0).toUpperCase() + jour.slice(1)
  }
  return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' })
}

/** Séparateur de jour dans une conversation : « Aujourd'hui », « Hier », « lundi 8 décembre » */
export function libelleJour(dateSql) {
  const d = versDate(dateSql)
  if (!d) return ''
  if (memeJour(d, new Date())) return "Aujourd'hui"
  if (memeJour(d, veille())) return 'Hier'
  return d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })
}

/** Copie un texte, y compris sur une page en http:// (où navigator.clipboard n'existe pas) */
export async function copierTexte(texte) {
  if (navigator.clipboard && window.isSecureContext) {
    await navigator.clipboard.writeText(texte)
    return
  }
  const zone = document.createElement('textarea')
  zone.value = texte
  zone.style.position = 'fixed'
  zone.style.opacity = '0'
  document.body.appendChild(zone)
  zone.select()
  document.execCommand('copy')
  zone.remove()
}

/** Vrai sur un écran tactile sans souris (téléphone, tablette) */
export function ecranTactile() {
  return window.matchMedia('(hover: none)').matches
}
