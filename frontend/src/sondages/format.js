// Petites fonctions d'affichage des sondages (dates à la française, pourcentages)
const JOURS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.']
const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.']

const deuxChiffres = (n) => String(n).padStart(2, '0')

// '2026-12-11 20:00:00' (format MySQL) → objet Date
export const versDate = (sql) => new Date(sql.replace(' ', 'T'))

// '2026-12-11 20:00:00' → '20 h 00'
export function heure(sql) {
  const d = versDate(sql)
  return `${d.getHours()} h ${deuxChiffres(d.getMinutes())}`
}

// '2026-12-11 20:00:00' → 'ven. 11 déc. à 20 h 00'
export function jourHeure(sql) {
  const d = versDate(sql)
  return `${JOURS[d.getDay()]} ${d.getDate()} ${MOIS[d.getMonth()]} à ${heure(sql)}`
}

// 3 réponses sur 7 → 43
export const pourcentage = (n, total) => (total > 0 ? Math.round((n * 100) / total) : 0)

// 0 → '0 réponse', 2 → '2 réponses'
export const pluriel = (n, mot) => `${n} ${mot}${n > 1 ? 's' : ''}`

// Date → valeur d'un champ <input type="datetime-local"> : '2026-12-11T20:00'
export function valeurChamp(d) {
  return `${d.getFullYear()}-${deuxChiffres(d.getMonth() + 1)}-${deuxChiffres(d.getDate())}T${deuxChiffres(d.getHours())}:${deuxChiffres(d.getMinutes())}`
}

// Valeur proposée par défaut pour la fin du sondage : demain à 20 h 00
export function demainSoir() {
  const d = new Date()
  d.setDate(d.getDate() + 1)
  d.setHours(20, 0, 0, 0)
  return valeurChamp(d)
}
