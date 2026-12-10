import { Server } from '@hocuspocus/server'
import * as Y from 'yjs'

const API = process.env.API_URL || 'http://127.0.0.1:8082/api/proposition'

const server = new Server({
  port: 1234,

  // Quand quelqu'un ouvre la proposition : on relit le texte enregistré en base
  async onLoadDocument({ document, documentName }) {
    const r = await fetch(`${API}/yjs/${documentName}`)
    const donnees = await r.json()
    if (donnees.yjs) Y.applyUpdate(document, Buffer.from(donnees.yjs, 'base64'))
    console.log('texte chargé depuis la base, proposition', documentName)
  },

  // Quelques secondes après la dernière frappe : on enregistre dans la base
  async onStoreDocument({ document, documentName }) {
    const etat = Buffer.from(Y.encodeStateAsUpdate(document)).toString('base64')
    const r = await fetch(`${API}/sauvegarde/${documentName}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ yjs: etat, texte: document.getXmlFragment('default').toString() }),
    })
    console.log('sauvegardé en base, proposition', documentName, '- réponse', r.status)
  },
})

server.listen()