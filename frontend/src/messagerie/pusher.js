import Pusher from 'pusher-js'

// Connexion temps réel : on n'utilise que la clé publique, jamais le secret
export const pusher = new Pusher(import.meta.env.VITE_PUSHER_KEY, {
  cluster: import.meta.env.VITE_PUSHER_CLUSTER,
})
