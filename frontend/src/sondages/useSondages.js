import { useCallback, useEffect, useState } from 'react'
import { getSondages, repondreSondage } from './api'
import { pusher } from '../messagerie/pusher'

/*
 * Sondages d'une conversation, tenus à jour :
 *  - en temps réel avec Pusher (événements « nouveau-sondage » et « sondage-mis-a-jour »
 *    sur la chaîne de la messagerie « conversation-{id} ») ;
 *  - et en relisant le serveur toutes les 3 secondes (utile sans clés Pusher, et pour voir un sondage se terminer).
 */
export function useSondages(idConversation, idAdherent) {
  const [sondages, setSondages] = useState([])

  const rafraichir = useCallback(
    () => getSondages(idConversation, idAdherent).then(setSondages).catch(() => {}),
    [idConversation, idAdherent]
  )

  useEffect(() => {
    let actif = true
    const charger = () => getSondages(idConversation, idAdherent)
      .then((liste) => { if (actif) setSondages(liste) })
      .catch(() => {})

    charger()
    const minuterie = setInterval(charger, 3000)

    // Pusher envoie le sondage sans « ma_reponse » (elle est propre à chaque personne) : on garde la nôtre
    const mettreAJour = (s) => {
      if (!actif || !s?.id) return
      setSondages((avant) => (avant.some((x) => x.id === s.id)
        ? avant.map((x) => (x.id === s.id ? { ...x, ...s } : x))
        : [...avant, { ...s, ma_reponse: null }]))
    }
    // Même chaîne que la messagerie : subscribe() renvoie la chaîne déjà ouverte par la conversation
    const chaine = pusher.subscribe(`conversation-${idConversation}`)
    chaine.bind('nouveau-sondage', mettreAJour)
    chaine.bind('sondage-mis-a-jour', mettreAJour)

    return () => {
      actif = false
      clearInterval(minuterie)
      chaine.unbind('nouveau-sondage', mettreAJour)
      chaine.unbind('sondage-mis-a-jour', mettreAJour)
    }
  }, [idConversation, idAdherent])

  // Répond, relit les sondages et renvoie la liste des erreurs (vide si tout va bien)
  const repondre = useCallback(async (idSondage, idOption) => {
    const reponse = await repondreSondage(idSondage, idAdherent, idOption)
    await rafraichir()
    return reponse.erreurs ?? []
  }, [idAdherent, rafraichir])

  return { sondages, repondre, rafraichir }
}
