import { useEffect, useRef, useState } from 'react'
import { Bell, BellOff, ChevronLeft, Copy, Lock, Plus, Reply, SendHorizontal, Trash2, Users, X } from 'lucide-react'
import PanneauMembres from './PanneauMembres'
import { changerNotifications, getMessages, publierMessage, supprimerMessage } from './api'
import { pusher } from './pusher'
import { copierTexte, ecranTactile, heure, initiales, libelleJour, nomCourt } from './outils'
// Sondages (partie de François SINER, voir docs/INTERFACE-SONDAGES.md)
import CarteSondage from '../sondages/CarteSondage'
import CreerSondage from '../sondages/CreerSondage'
import { useSondages } from '../sondages/useSondages'
import { melanger } from '../sondages/fil'

const estVrai = (valeur) => Number(valeur) === 1

/* ---------- Une conversation : messages en temps réel, envoi, réponse, suppression ---------- */
export default function Conversation({ conv, moi, onRetour, onNotifications, onModifie, onQuitte }) {
  const [panneau, setPanneau] = useState(false)
  const [messages, setMessages] = useState([])
  const [texte, setTexte] = useState('')
  const [cite, setCite] = useState(null)
  const [erreurs, setErreurs] = useState([])
  const [feuille, setFeuille] = useState(null) // message dont on affiche les actions (mobile)
  const [aSupprimer, setASupprimer] = useState(null) // message en attente de confirmation (web)
  const [info, setInfo] = useState('')
  const fin = useRef(null)
  // Sondages : liste tenue à jour + fenêtre de création ouverte ou non
  const { sondages, repondre: repondreSondage, rafraichir } = useSondages(Number(conv.id), moi.id)
  const [creationSondage, setCreationSondage] = useState(false)

  const idConv = Number(conv.id)
  const estCanal = conv.type === 'canal'
  const moderateur = estCanal && estVrai(conv.est_moderateur)
  const peutEcrire = !estCanal || moderateur

  useEffect(() => {
    let actif = true
    getMessages(idConv).then((liste) => { if (actif) setMessages(liste) })

    // Temps réel : on écoute la chaîne Pusher de cette conversation.
    // La liste des conversations est aussi abonnée : on retire seulement nos écouteurs en partant.
    const chaine = pusher.subscribe(`conversation-${idConv}`)
    const surNouveau = (m) => {
      if (!m.id) return // ignore les événements de test sans message enregistré
      setMessages((avant) => (avant.some((x) => Number(x.id) === Number(m.id)) ? avant : [...avant, m]))
    }
    const surSupprime = ({ id }) =>
      setMessages((avant) => avant.map((x) => {
        if (Number(x.id) === Number(id)) return { ...x, supprime: '1', texte: 'Message supprimé' }
        if (Number(x.message_cite_id) === Number(id)) return { ...x, texte_cite: 'Message supprimé' }
        return x
      }))
    chaine.bind('nouveau-message', surNouveau)
    chaine.bind('message-supprime', surSupprime)

    return () => {
      actif = false
      chaine.unbind('nouveau-message', surNouveau)
      chaine.unbind('message-supprime', surSupprime)
    }
  }, [idConv])

  useEffect(() => {
    fin.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages.length, sondages.length])

  useEffect(() => {
    if (!info) return undefined
    const minuteur = setTimeout(() => setInfo(''), 2000)
    return () => clearTimeout(minuteur)
  }, [info])

  async function envoyer(e) {
    e.preventDefault()
    const reponse = await publierMessage(idConv, { auteur_id: moi.id, texte, message_cite_id: cite ? Number(cite.id) : null })
    setErreurs(reponse.erreurs ?? [])
    if (reponse.ok) { setTexte(''); setCite(null) }
  }

  async function supprimer(m) {
    setASupprimer(null)
    setFeuille(null)
    const reponse = await supprimerMessage(Number(m.id), moi.id)
    setErreurs(reponse.erreurs ?? [])
  }

  function repondre(m) {
    setFeuille(null)
    setCite(m)
  }

  async function copier(m) {
    setFeuille(null)
    await copierTexte(m.texte)
    setInfo('Texte copié')
  }

  // Couper ou réactiver les notifications de cette conversation (pour moi seulement)
  const notifsActives = estVrai(conv.notifications_actives ?? 1)
  async function basculerNotifications() {
    const reponse = await changerNotifications(idConv, moi.id, !notifsActives)
    setErreurs(reponse.erreurs ?? [])
    if (reponse.ok) {
      onNotifications?.(idConv, !notifsActives)
      setInfo(notifsActives ? 'Notifications coupées' : 'Notifications réactivées')
    }
  }

  const peutSupprimer = (m) => !estVrai(m.supprime) && (Number(m.auteur_id) === moi.id || moderateur)

  // Sur téléphone, toucher un message ouvre ses actions en bas de l'écran
  const ouvrirActions = (m) => { if (!estVrai(m.supprime) && ecranTactile()) setFeuille(m) }

  const sousTitre = estCanal
    ? `Canal · ${conv.nb_membres} membres · ${conv.nb_moderateurs} modérateur·rice${Number(conv.nb_moderateurs) > 1 ? 's' : ''}`
    : `Groupe de discussion · ${conv.nb_membres} membres`

  return (
    <div className="conversation">
      <header className="conv-entete">
        <button className="bouton-icone bouton-retour" onClick={onRetour} aria-label="Retour aux conversations">
          <ChevronLeft size={26} />
        </button>
        <span className="avatar" aria-hidden="true">{initiales(conv.nom)}</span>
        <div className="conv-titres">
          <strong>{conv.nom}</strong>
          <small>{sousTitre}</small>
        </div>
        <button className="bouton-icone bouton-membres" onClick={() => setPanneau(true)} aria-label="Membres" title="Membres">
          <Users size={22} />
        </button>
        <button className="bouton-icone bouton-cloche" onClick={basculerNotifications}
          aria-label={notifsActives ? 'Couper les notifications' : 'Réactiver les notifications'}
          title={notifsActives ? 'Couper les notifications' : 'Réactiver les notifications'}>
          {notifsActives ? <Bell size={22} /> : <BellOff size={22} />}
        </button>
      </header>

      <div className="messages">
        {messages.length === 0 && sondages.length === 0 && <p className="vide">Aucun message pour l'instant.</p>}
        {melanger(messages, sondages).map((element, i, elements) => {
          const nouveauJour = i === 0 || elements[i - 1].date.slice(0, 10) !== element.date.slice(0, 10)
          const separateur = nouveauJour && <div className="jour"><span>{libelleJour(element.date)}</span></div>
          if (element.sondage) {
            return (
              <div key={element.cle} className="message-bloc">
                {separateur}
                <CarteSondage sondage={element.sondage} moi={moi} typeConversation={conv.type}
                  onRepondre={async (idSondage, idOption) => setErreurs(await repondreSondage(idSondage, idOption))} />
              </div>
            )
          }
          const m = element.message
          const moiAuteur = Number(m.auteur_id) === moi.id
          const supprime = estVrai(m.supprime)
          return (
            <div key={element.cle} className="message-bloc">
              {separateur}
              <div className={`message-ligne ${moiAuteur ? 'a-droite' : ''}`}>
                <div
                  className={`bulle ${moiAuteur ? 'envoyee' : 'recue'} ${supprime ? 'supprimee' : ''}`}
                  onClick={() => ouvrirActions(m)}
                >
                  {!moiAuteur && !supprime && (
                    <span className="auteur">
                      {nomCourt(m.auteur)}
                      {estCanal && estVrai(m.auteur_moderateur) && <span className="role"> · Modérateur·rice</span>}
                    </span>
                  )}
                  {m.message_cite_id && !supprime && (
                    <span className="citation"><strong>{nomCourt(m.auteur_cite)}</strong>{m.texte_cite}</span>
                  )}
                  <span className="texte">{m.texte}</span>
                  {!supprime && <span className="heure">{heure(m.date_envoi)}</span>}
                </div>
                {!supprime && (
                  <div className="actions" role="group" aria-label="Actions du message">
                    {peutEcrire && (
                      <button onClick={() => repondre(m)} title="Répondre">
                        <Reply size={16} /><span>Répondre</span>
                      </button>
                    )}
                    {peutSupprimer(m) && (
                      <button className="danger" onClick={() => setASupprimer(m)} title="Supprimer pour tout le monde" aria-label="Supprimer pour tout le monde">
                        <Trash2 size={16} />
                      </button>
                    )}
                  </div>
                )}
              </div>
            </div>
          )
        })}
        <div ref={fin} />
      </div>

      {info && <p className="info-flash" role="status">{info}</p>}

      {erreurs.length > 0 && (
        <div className="erreurs" role="alert">
          {erreurs.map((er, i) => <p key={i}>{er.detail}</p>)}
        </div>
      )}

      {peutEcrire ? (
        <form className="saisie" onSubmit={envoyer}>
          {cite && (
            <div className="reponse-en-cours">
              <Reply size={18} className="reponse-icone" />
              <span className="reponse-texte"><strong>Répondre à {nomCourt(cite.auteur)}</strong>{cite.texte}</span>
              <button type="button" className="bouton-icone" onClick={() => setCite(null)} aria-label="Annuler la réponse">
                <X size={18} />
              </button>
            </div>
          )}
          <div className="saisie-ligne">
            <button type="button" className="bouton-plus" onClick={() => setCreationSondage(true)} aria-label="Créer un sondage" title="Créer un sondage">
              <Plus size={22} />
            </button>
            <input
              value={texte}
              onChange={(e) => setTexte(e.target.value)}
              placeholder={estCanal ? 'Publier dans le canal' : 'Écrire un message'}
              aria-label="Message"
            />
            <button type="submit" className="bouton-envoyer" aria-label="Envoyer">
              <SendHorizontal size={20} /><span>Envoyer</span>
            </button>
          </div>
        </form>
      ) : (
        <p className="lecture-seule"><Lock size={18} />{estVrai(conv.est_annonces) ? 'Seul le bureau publie dans le canal Annonces.' : 'Seul·es les modérateur·rices du canal peuvent publier.'}</p>
      )}

      {feuille && (
        <FeuilleActions
          message={feuille}
          moi={moi}
          peutRepondre={peutEcrire}
          peutSupprimer={peutSupprimer(feuille)}
          onRepondre={() => repondre(feuille)}
          onCopier={() => copier(feuille)}
          onSupprimer={() => supprimer(feuille)}
          onFermer={() => setFeuille(null)}
        />
      )}

      {creationSondage && (
        <CreerSondage conv={conv} moi={moi} onFermer={() => setCreationSondage(false)}
          onPublie={() => { setCreationSondage(false); rafraichir() }} />
      )}

      {aSupprimer && (
        <ConfirmationSuppression message={aSupprimer} onConfirmer={() => supprimer(aSupprimer)} onAnnuler={() => setASupprimer(null)} />
      )}
      {panneau && <PanneauMembres conv={conv} moi={moi} onFermer={() => setPanneau(false)} onModifie={() => onModifie?.()} onQuitte={() => onQuitte?.()} />}
    </div>
  )
}

/* Ferme une fenêtre avec la touche Échap */
function useEchap(onFermer) {
  useEffect(() => {
    const surTouche = (e) => { if (e.key === 'Escape') onFermer() }
    window.addEventListener('keydown', surTouche)
    return () => window.removeEventListener('keydown', surTouche)
  }, [onFermer])
}

/* ---------- Mobile : actions d'un message dans un panneau en bas de l'écran ---------- */
function FeuilleActions({ message, moi, peutRepondre, peutSupprimer, onRepondre, onCopier, onSupprimer, onFermer }) {
  useEchap(onFermer)
  const deMoi = Number(message.auteur_id) === moi.id
  return (
    <div className="voile" onClick={onFermer}>
      <div className="feuille" role="dialog" aria-modal="true" aria-label="Actions du message" onClick={(e) => e.stopPropagation()}>
        <span className="poignee" aria-hidden="true" />
        <p className="feuille-titre">{deMoi ? 'Votre message' : `Message de ${nomCourt(message.auteur)}`}</p>
        {peutRepondre && <button className="feuille-action" onClick={onRepondre}><Reply size={22} />Répondre</button>}
        <button className="feuille-action" onClick={onCopier}><Copy size={22} />Copier le texte</button>
        {peutSupprimer && (
          <>
            <button className="feuille-action danger" onClick={onSupprimer}><Trash2 size={22} />Supprimer pour tout le monde</button>
            <p className="feuille-note">Le message sera remplacé par « Message supprimé » pour tout le monde, y compris dans les réponses qui le citent.</p>
          </>
        )}
        <button className="bouton-secondaire" onClick={onFermer}>Annuler</button>
      </div>
    </div>
  )
}

/* ---------- Web : confirmation avant de supprimer un message ---------- */
function ConfirmationSuppression({ message, onConfirmer, onAnnuler }) {
  useEchap(onAnnuler)
  return (
    <div className="voile voile-centre" onClick={onAnnuler}>
      <div className="modale" role="alertdialog" aria-modal="true" aria-labelledby="titre-suppression" onClick={(e) => e.stopPropagation()}>
        <h2 id="titre-suppression">Supprimer ce message ?</h2>
        <p className="citation"><strong>{nomCourt(message.auteur)} · {heure(message.date_envoi)}</strong>{message.texte}</p>
        <p>Il sera remplacé par « Message supprimé » pour l'ensemble des membres, y compris dans les réponses qui le citent.</p>
        <div className="modale-boutons">
          <button className="bouton-secondaire" onClick={onAnnuler}>Annuler</button>
          <button className="bouton-danger" onClick={onConfirmer} autoFocus>Supprimer pour tout le monde</button>
        </div>
      </div>
    </div>
  )
}
