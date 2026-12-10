// Notifications push : abonnement du navigateur et envoi de cet abonnement à l'API
import { abonnerPush, getClePubliquePush } from './api'

const estIOS = () => /iPhone|iPad|iPod/.test(navigator.userAgent)
const estInstallee = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true

// Raison pour laquelle ce navigateur ne peut pas recevoir de notifications (null si tout va bien)
export function raisonIndisponible() {
  if (!window.isSecureContext) return 'Les notifications demandent une adresse https (tunnel Cloudflare).'
  if (estIOS() && !estInstallee()) return "Sur iPhone : Partager → « Sur l'écran d'accueil », puis ouvrez l'appli installée."
  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
    return 'Ce navigateur ne gère pas les notifications.'
  }
  return null
}

export const permissionPush = () => (raisonIndisponible() ? 'indisponible' : Notification.permission)

// La clé VAPID arrive en base64url ; pushManager.subscribe attend des octets
function versOctets(base64url) {
  const base64 = (base64url + '='.repeat((4 - (base64url.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/')
  return Uint8Array.from(atob(base64), (c) => c.charCodeAt(0))
}

// Demande la permission si besoin, abonne le navigateur et le rattache à l'adhérent·e connecté·e.
// Changer de compte de démo rattache le même navigateur au nouveau compte.
export async function activerPush(idAdherent) {
  if (Notification.permission !== 'granted' && (await Notification.requestPermission()) !== 'granted') {
    return { ok: false, erreurs: [{ detail: 'Notifications refusées dans le navigateur.' }] }
  }
  const { cle } = await getClePubliquePush()
  if (!cle) return { ok: false, erreurs: [{ detail: 'Clés VAPID absentes du serveur (backend/.env).' }] }

  try {
    const enregistrement = await navigator.serviceWorker.ready
    let abonnement = await enregistrement.pushManager.getSubscription()
    if (!abonnement) {
      abonnement = await enregistrement.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: versOctets(cle) })
    }
    return abonnerPush(idAdherent, abonnement.toJSON())
  } catch (erreur) {
    return { ok: false, erreurs: [{ detail: `Abonnement impossible : ${erreur.message}` }] }
  }
}
