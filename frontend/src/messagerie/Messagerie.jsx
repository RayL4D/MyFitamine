import { useEffect, useRef, useState } from 'react'
import { getConversations, getMessages, publierMessage, supprimerMessage } from './api'
import { pusher } from './pusher'
import './Messagerie.css'
// Sondages (partie de François SINER, voir docs/INTERFACE-SONDAGES.md)
import CarteSondage from '../sondages/CarteSondage'
import CreerSondage from '../sondages/CreerSondage'
import { useSondages } from '../sondages/useSondages'
import { melanger } from '../sondages/fil'

// Comptes de démo (mêmes id que les seeders DemoSocle, DemoMessagerie et DemoSondages)
const ADHERENTS = [
  { id: 2, nom: 'Julie Lemoine', role: 'Modératrice du canal Équipe Seniors' },
  { id: 3, nom: 'Kevin Simon', role: 'Adhérent' },
  // Ajoutés pour les sondages (canal Équipe U15 de DemoSondages)
  { id: 1, nom: 'Marc Dupont', role: 'Modérateur du canal Équipe U15' },
  { id: 7, nom: 'Léa Martin', role: 'Joueuse U15 (14 ans)' },
  { id: 8, nom: 'Nathan Moreau', role: 'Joueur U15 (15 ans)' },
]

const estModerateur = (conv) => Number(conv.est_moderateur) === 1

/* Point d'entrée de la partie Messagerie (déclaré dans src/parties.js) */
export default function PartieMessagerie() {
  const [moi, setMoi] = useState(null)
  return moi ? <Messagerie moi={moi} onChanger={() => setMoi(null)} /> : <ChoixAdherent onChoisir={setMoi} />
}

/* ---------- Écran de choix du compte (remplace la connexion pour la démo) ---------- */
function ChoixAdherent({ onChoisir }) {
  return (
    <main className="choix">
      <img src="/favicon.svg" alt="" className="choix-logo" />
      <h1>Messagerie</h1>
      <p>Démo de la messagerie : qui êtes-vous ?</p>
      {ADHERENTS.map((a) => (
        <button key={a.id} className="carte-adherent" onClick={() => onChoisir(a)}>
          <span className="avatar">{a.nom[0]}</span>
          <span><strong>{a.nom}</strong><small>{a.role}</small></span>
        </button>
      ))}
    </main>
  )
}

/* ---------- Messagerie : liste des conversations + conversation ouverte ---------- */
function Messagerie({ moi, onChanger }) {
  const [conversations, setConversations] = useState([])
  const [idActive, setIdActive] = useState(null)

  useEffect(() => {
    getConversations(moi.id).then(setConversations)
  }, [moi.id])

  const active = conversations.find((c) => Number(c.id) === idActive) ?? null
  const canaux = conversations.filter((c) => c.type === 'canal')
  const groupes = conversations.filter((c) => c.type === 'groupe')

  return (
    <div className={`appli ${active ? 'avec-conversation' : ''}`}>
      <aside className="liste">
        <div className="compte">
          <span>Connecté·e : <strong>{moi.nom}</strong></span>
          <button className="bouton-lien" onClick={onChanger}>Changer</button>
        </div>
        <h2>Messagerie</h2>
        <ListeConversations titre="Canaux" items={canaux} idActive={idActive} onOuvrir={setIdActive} />
        <ListeConversations titre="Groupes de discussion" items={groupes} idActive={idActive} onOuvrir={setIdActive} />
      </aside>

      <section className="zone">
        {active
          ? <Conversation key={active.id} conv={active} moi={moi} onRetour={() => setIdActive(null)} />
          : <p className="vide">Choisissez une conversation.</p>}
      </section>
    </div>
  )
}

function ListeConversations({ titre, items, idActive, onOuvrir }) {
  return (
    <>
      <h3>{titre}</h3>
      {items.map((c) => (
        <button key={c.id} className={`ligne ${Number(c.id) === idActive ? 'active' : ''}`} onClick={() => onOuvrir(Number(c.id))}>
          <span className="avatar">{c.nom[0]}</span>
          <span className="ligne-texte">
            <strong>{c.nom}</strong>
            <small>{c.type === 'canal' ? (estModerateur(c) ? 'Vous êtes modérateur·rice' : 'Lecture seule') : 'Tout le monde écrit'}</small>
          </span>
        </button>
      ))}
    </>
  )
}

/* ---------- Une conversation : messages en temps réel, envoi, réponse, suppression ---------- */
function Conversation({ conv, moi, onRetour }) {
  const [messages, setMessages] = useState([])
  const [texte, setTexte] = useState('')
  const [cite, setCite] = useState(null)
  const [erreurs, setErreurs] = useState([])
  const fin = useRef(null)
  // Sondages : liste tenue à jour + fenêtre de création ouverte ou non
  const { sondages, repondre, rafraichir } = useSondages(Number(conv.id), moi.id)
  const [creationSondage, setCreationSondage] = useState(false)

  const idConv = Number(conv.id)
  const moderateur = conv.type === 'canal' && estModerateur(conv)
  const peutEcrire = conv.type === 'groupe' || moderateur

  useEffect(() => {
    let actif = true
    getMessages(idConv).then((liste) => { if (actif) setMessages(liste) })

    // Temps réel : on écoute la chaîne Pusher de cette conversation
    const chaine = pusher.subscribe(`conversation-${idConv}`)
    chaine.bind('nouveau-message', (m) => {
      if (!m.id) return // ignore les événements de test sans message enregistré
      setMessages((avant) => (avant.some((x) => Number(x.id) === Number(m.id)) ? avant : [...avant, m]))
    })
    chaine.bind('message-supprime', ({ id }) =>
      setMessages((avant) => avant.map((x) => {
        if (Number(x.id) === Number(id)) return { ...x, supprime: '1', texte: 'Message supprimé' }
        if (Number(x.message_cite_id) === Number(id)) return { ...x, texte_cite: 'Message supprimé' }
        return x
      })))

    return () => {
      actif = false
      chaine.unbind_all()
      pusher.unsubscribe(`conversation-${idConv}`)
    }
  }, [idConv])

  useEffect(() => {
    fin.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages.length, sondages.length])

  async function envoyer(e) {
    e.preventDefault()
    const reponse = await publierMessage(idConv, { auteur_id: moi.id, texte, message_cite_id: cite ? Number(cite.id) : null })
    setErreurs(reponse.erreurs ?? [])
    if (reponse.ok) { setTexte(''); setCite(null) }
  }

  async function supprimer(m) {
    const reponse = await supprimerMessage(Number(m.id), moi.id)
    setErreurs(reponse.erreurs ?? [])
  }

  const peutSupprimer = (m) => Number(m.supprime) !== 1 && (Number(m.auteur_id) === moi.id || moderateur)

  return (
    <div className="conversation">
      <header className="conv-entete">
        <button className="bouton-retour" onClick={onRetour} aria-label="Retour aux conversations">‹</button>
        <span className="avatar">{conv.nom[0]}</span>
        <div>
          <strong>{conv.nom}</strong>
          <small>{conv.type === 'canal' ? 'Canal' : 'Groupe de discussion'}</small>
        </div>
      </header>

      <div className="messages">
        {messages.length === 0 && sondages.length === 0 && <p className="vide">Aucun message pour l'instant.</p>}
        {melanger(messages, sondages).map((element) => {
          if (element.sondage) {
            return (
              <CarteSondage key={element.cle} sondage={element.sondage} moi={moi} typeConversation={conv.type}
                onRepondre={async (idSondage, idOption) => setErreurs(await repondre(idSondage, idOption))} />
            )
          }
          const m = element.message
          const moiAuteur = Number(m.auteur_id) === moi.id
          const supprime = Number(m.supprime) === 1
          return (
            <div key={m.id} className={`message-ligne ${moiAuteur ? 'a-droite' : ''}`}>
              <div className={`bulle ${moiAuteur ? 'envoyee' : 'recue'} ${supprime ? 'supprimee' : ''}`}>
                {!moiAuteur && !supprime && <span className="auteur">{m.auteur}</span>}
                {m.message_cite_id && !supprime && (
                  <span className="citation"><strong>{m.auteur_cite}</strong>{m.texte_cite}</span>
                )}
                <span className="texte">{m.texte}</span>
                {!supprime && <span className="heure">{m.date_envoi?.slice(11, 16)}</span>}
              </div>
              {!supprime && (
                <div className="actions">
                  <button onClick={() => setCite(m)}>Répondre</button>
                  {peutSupprimer(m) && <button className="danger" onClick={() => supprimer(m)}>Supprimer</button>}
                </div>
              )}
            </div>
          )
        })}
        <div ref={fin} />
      </div>

      {erreurs.length > 0 && (
        <div className="erreurs" role="alert">
          {erreurs.map((er, i) => <p key={i}>{er.detail}</p>)}
        </div>
      )}

      {peutEcrire ? (
        <form className="saisie" onSubmit={envoyer}>
          {cite && (
            <div className="reponse-en-cours">
              <span><strong>Répondre à {cite.auteur}</strong>{cite.texte}</span>
              <button type="button" onClick={() => setCite(null)} aria-label="Annuler la réponse">×</button>
            </div>
          )}
          <div className="saisie-ligne">
            <button type="button" className="sondage-bouton-creer" onClick={() => setCreationSondage(true)} aria-label="Créer un sondage">
              <span className="sondage-texte-long">Créer un sondage</span><span className="sondage-texte-court">+ Sondage</span>
            </button>
            <input value={texte} onChange={(e) => setTexte(e.target.value)} placeholder={conv.type === 'canal' ? 'Publier dans le canal' : 'Écrire un message'} />
            <button type="submit" className="bouton-envoyer">Envoyer</button>
          </div>
        </form>
      ) : (
        <p className="lecture-seule">Seul·es les modérateur·rices du canal peuvent publier.</p>
      )}

      {creationSondage && (
        <CreerSondage conv={conv} moi={moi} onFermer={() => setCreationSondage(false)}
          onPublie={() => { setCreationSondage(false); rafraichir() }} />
      )}
    </div>
  )
}
