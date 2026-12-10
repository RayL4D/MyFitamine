// Mélange les messages et les sondages d'une conversation, triés par date (format MySQL, donc triable comme du texte).
// À date égale, le message passe avant le sondage (le tri de JavaScript garde l'ordre d'origine).
export function melanger(messages, sondages) {
  const elements = [
    ...messages.map((m) => ({ cle: `m${m.id}`, date: m.date_envoi ?? '', message: m })),
    ...sondages.map((s) => ({ cle: `s${s.id}`, date: s.created_at, sondage: s })),
  ]
  return elements.sort((a, b) => a.date.localeCompare(b.date))
}
