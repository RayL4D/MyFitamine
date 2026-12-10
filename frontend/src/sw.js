/* Service worker de MyFitamine : cache hors ligne (PWA) + notifications push de la messagerie.
   Une notification par conversation ; elle ne montre jamais le texte des messages. */
import { clientsClaim } from 'workbox-core'
import { cleanupOutdatedCaches, precacheAndRoute } from 'workbox-precaching'

self.skipWaiting()
clientsClaim()
cleanupOutdatedCaches()
precacheAndRoute(self.__WB_MANIFEST)

// Texte affiché : « Équipe Seniors : Nouveau message de Julie L. » ou « … : 5 nouveaux messages »
function texte(conversation, messages) {
  const suite = messages.length === 1
    ? `Nouveau message de ${messages[0].auteur}`
    : `${messages.length} nouveaux messages`
  return `${conversation} : ${suite}`
}

async function afficher(conversation, idConversation, messages, alerter) {
  return self.registration.showNotification('MyFitamine', {
    body: texte(conversation, messages),
    tag: `conversation-${idConversation}`, // remplace la notification déjà affichée pour cette conversation
    renotify: alerter,
    silent: !alerter,
    icon: '/pwa-192.png',
    badge: '/badge-notification.png', // petite icône blanche de la barre d'état (Android)
    data: { conversation, idConversation, messages },
  })
}

async function surPush(donnees) {
  const tag = `conversation-${donnees.conversation_id}`
  const [ancienne] = await self.registration.getNotifications({ tag })
  const messages = ancienne?.data?.messages ?? []

  if (donnees.type === 'nouveau-message') {
    messages.push({ id: donnees.message_id, auteur: donnees.auteur })
    return afficher(donnees.conversation, donnees.conversation_id, messages, true)
  }

  // message-supprime : on retire le message du compteur, ou la notification s'il n'en reste aucun
  const restants = messages.filter((m) => m.id !== donnees.message_id)
  if (restants.length === messages.length) return undefined
  if (restants.length === 0) return ancienne.close()
  return afficher(donnees.conversation, donnees.conversation_id, restants, false)
}

// Les push sont traités l'un après l'autre : deux messages arrivés ensemble doivent compter pour 2
let file = Promise.resolve()
self.addEventListener('push', (evenement) => {
  if (!evenement.data) return
  const donnees = evenement.data.json()
  file = file.then(() => surPush(donnees)).catch(() => {})
  evenement.waitUntil(file)
})

// Toucher la notification ouvre (ou ramène au premier plan) l'application
self.addEventListener('notificationclick', (evenement) => {
  evenement.notification.close()
  evenement.waitUntil((async () => {
    const fenetres = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    if (fenetres.length > 0) return fenetres[0].focus()
    return self.clients.openWindow('/')
  })())
})
