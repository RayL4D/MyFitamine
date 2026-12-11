// Appels à l'API CodeIgniter (le proxy de Vite redirige /api vers le port 8080)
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

export const getConversations = (idAdherent) => lire(`/adherents/${idAdherent}/conversations`)
export const getMessages = (idConversation) => lire(`/conversations/${idConversation}/messages`)
export const publierMessage = (idConversation, corps) => poster(`/conversations/${idConversation}/messages`, corps)
export const supprimerMessage = (idMessage, idDemandeur) => poster(`/messages/${idMessage}/supprimer`, { demandeur_id: idDemandeur })

// Notifications push
export const getClePubliquePush = () => lire('/push/cle-publique')
export const abonnerPush = (idAdherent, abonnement) => poster(`/adherents/${idAdherent}/abonnements-push`, abonnement)
export const getAdherentsMessagerie = () => lire('/messagerie/adherents')
export const creerGroupe = (idCreateur, nom, membres) => poster('/conversations', { createur_id: idCreateur, nom, membres })
export const getGroupesDuClub = () => lire('/messagerie/groupes')
export const getMembres = (idConversation) => lire(`/conversations/${idConversation}/membres`)
export const creerCanal = (idCreateur, nom, membres, moderateurs, idGroupe) =>
  poster('/canaux', { createur_id: idCreateur, nom, membres, moderateurs, groupe_id: idGroupe })
export const nommerModerateur = (idConversation, idDemandeur, idAdherent) =>
  poster(`/conversations/${idConversation}/moderateurs`, { demandeur_id: idDemandeur, adherent_id: idAdherent })
export const ajouterMembre = (idConversation, idDemandeur, idAdherent) =>
  poster(`/conversations/${idConversation}/membres`, { demandeur_id: idDemandeur, adherent_id: idAdherent })
export const retirerMembre = (idConversation, idDemandeur, idAdherent) =>
  poster(`/conversations/${idConversation}/membres/${idAdherent}/retirer`, { demandeur_id: idDemandeur })
export const quitterConversation = (idConversation, idAdherent) =>
  poster(`/conversations/${idConversation}/quitter`, { adherent_id: idAdherent })
export const marquerLu = (idConversation, idAdherent) => poster(`/conversations/${idConversation}/lu`, { adherent_id: idAdherent })
export const changerNotifications = (idConversation, idAdherent, actives) =>
  poster(`/conversations/${idConversation}/notifications`, { adherent_id: idAdherent, actives })
