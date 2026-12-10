import './Editeur.css'
import { useEffect, useState } from 'react'
import { useEditor, EditorContent } from '@tiptap/react'
import StarterKit from '@tiptap/starter-kit'
import Collaboration from '@tiptap/extension-collaboration'
import CollaborationCaret from '@tiptap/extension-collaboration-caret'
import { HocuspocusProvider } from '@hocuspocus/provider'
import * as Y from 'yjs'

export default function Editeur({ propositionId, pseudo, couleur, etatInitial, estResponsable }) {
  const [session, setSession] = useState(null)
  const [bloque, setBloque] = useState(etatInitial === 'bloquee')

  useEffect(() => {
    const ydoc = new Y.Doc()
    const meta = ydoc.getMap('meta')   // petit espace partagé pour prévenir les autres connectés
    let observe = false
    const provider = new HocuspocusProvider({
      url: 'ws://localhost:1235',
      name: String(propositionId),
      document: ydoc,
      onSynced: () => {
        if (observe) return
        observe = true
        meta.observe((e, t) => { if (!t.local) setBloque(meta.get('bloquee')) })
      },
    })
    setSession({ ydoc, provider, meta })
    return () => { provider.destroy(); ydoc.destroy() }
  }, [propositionId])

  async function basculer() {
    const r = await fetch(`/api/proposition/etat/${propositionId}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ etat: bloque ? 'en_edition' : 'bloquee' }),
    })
    if (!r.ok) return
    session.meta.set('bloquee', !bloque)
    setBloque(!bloque)
  }

  return (
    <>
      <p>État : {bloque ? 'bloqué' : 'en édition'}</p>
      {estResponsable && (
        <button onClick={basculer}>{bloque ? 'Débloquer' : 'Bloquer'} la proposition</button>
      )}
      {session && <ZoneEdition session={session} pseudo={pseudo} couleur={couleur} editable={!bloque} />}
    </>
  )
}

function ZoneEdition({ session, pseudo, couleur, editable }) {
  const editor = useEditor({
    editable,
    extensions: [
      StarterKit.configure({ undoRedo: false }),
      Collaboration.configure({ document: session.ydoc }),
      CollaborationCaret.configure({ provider: session.provider, user: { name: pseudo, color: couleur } }),
    ],
  }, [session])

  useEffect(() => { if (editor) editor.setEditable(editable) }, [editor, editable])

  return <EditorContent editor={editor} />
}