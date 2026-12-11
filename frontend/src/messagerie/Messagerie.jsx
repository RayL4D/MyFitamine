import { useEffect, useRef, useState } from 'react'
import { Bell, BellOff, Plus, RefreshCw } from 'lucide-react'
import { getAdherentsMessagerie, getConversations, marquerLu } from './api'
import { pusher } from './pusher'
import Conversation from './Conversation'
import NouveauGroupe from './NouveauGroupe'
import NouveauCanal from './NouveauCanal'
import { dateCourte, initiales, nomCourt } from './outils'
import { activerPush, permissionPush, raisonIndisponible } from './notifications'
import './Messagerie.css'

// Comptes de démo (mêmes id que les seeders DemoSocle, DemoMessagerie et DemoSondages)
const ADHERENTS = [
  { id: 2, nom: 'Julie Lemoine', role: 'Bureau · Modératrice du canal Équipe Seniors' },
  { id: 3, nom: 'Kevin Simon', role: 'Adhérent' },
  { id: 6, nom: 'Hugo Dubois', role: 'Adhérent' },
  // Ajoutés pour les sondages (canal Équipe U15 de DemoSondages)
  { id: 1, nom: 'Marc Dupont', role: 'Bureau · Modérateur du canal Équipe U15' },
  { id: 7, nom: 'Léa Martin', role: 'Joueuse U15 (14 ans)' },
  { id: 8, nom: 'Nathan Moreau', role: 'Joueur U15 (15 ans)' },
]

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
          <span className="avatar">{initiales(a.nom)}</span>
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
  const idActiveRef = useRef(null) // conversation ouverte, lue par les écouteurs Pusher
  const [permission, setPermission] = useState(permissionPush)
  const [erreurPush, setErreurPush] = useState('')
  const [creation, setCreation] = useState(false)
  const [creationCanal, setCreationCanal] = useState(false)
  const [estBureau, setEstBureau] = useState(false) // seul le bureau crée des canaux (EX-MSG-01)

  useEffect(() => {
    getAdherentsMessagerie().then((liste) => setEstBureau(liste.some((a) => Number(a.id) === moi.id && Number(a.est_bureau) === 1)))
  }, [moi.id])

  useEffect(() => {
    getConversations(moi.id).then(setConversations)
  }, [moi.id])

  // Temps réel : quand quelqu'un nous ajoute à un nouveau groupe, la liste se recharge
  useEffect(() => {
    const nom = `adherent-${moi.id}`
    const chaine = pusher.subscribe(nom)
    const surNouvelle = () => getConversations(moi.id).then(setConversations)
    chaine.bind('nouvelle-conversation', surNouvelle)
    return () => { chaine.unbind('nouvelle-conversation', surNouvelle); pusher.unsubscribe(nom) }
  }, [moi.id])

  // Groupe créé : on recharge la liste et on l'ouvre
  const recharger = () => getConversations(moi.id).then(setConversations)

  // Après avoir quitté une conversation : on revient à la liste
  function conversationQuittee() {
    fermer()
    recharger()
  }

  async function groupeCree(idConv) {
    setCreation(false)
    setCreationCanal(false)
    const liste = await getConversations(moi.id)
    setConversations(liste)
    // On l'ouvre si on en fait partie (un membre du bureau peut créer un canal sans en être membre)
    if (liste.some((c) => Number(c.id) === idConv)) ouvrir(idConv)
  }

  // Notifications déjà autorisées : on rattache ce navigateur au compte choisi
  useEffect(() => {
    if (permission !== 'granted') return
    activerPush(moi.id).then((reponse) => setErreurPush(reponse.ok ? '' : reponse.erreurs.map((e) => e.detail).join(' ')))
  }, [moi.id, permission])

  async function activerNotifications() {
    const reponse = await activerPush(moi.id)
    setPermission(permissionPush())
    setErreurPush(reponse.ok ? '' : reponse.erreurs.map((e) => e.detail).join(' '))
  }

  // Cloche d'une conversation : la liste garde le même réglage que l'en-tête
  const surNotifications = (idConv, actives) => setConversations((avant) => avant.map((c) => (
    Number(c.id) === idConv ? { ...c, notifications_actives: actives ? '1' : '0' } : c)))

  // Temps réel : l'aperçu du dernier message de chaque conversation se met à jour
  const ids = conversations.map((c) => c.id).join(',')
  useEffect(() => {
    const abonnements = ids.split(',').filter(Boolean).map((id) => {
      const nom = `conversation-${id}`
      const chaine = pusher.subscribe(nom)
      const surNouveau = (m) => {
        if (!m.id) return
        // Message d'un·e autre : lu tout de suite si la conversation est ouverte, sinon +1 non lu
        const deQuelquUn = Number(m.auteur_id) !== moi.id
        const ouverte = Number(id) === idActiveRef.current
        if (deQuelquUn && ouverte) marquerLu(Number(id), moi.id)
        const enPlus = deQuelquUn && !ouverte ? 1 : 0
        setConversations((avant) => avant.map((c) => (c.id === id
          ? { ...c, dernier_id: m.id, dernier_auteur_id: m.auteur_id, dernier_auteur: m.auteur, dernier_texte: m.texte, dernier_date: m.date_envoi,
              non_lus: Number(c.non_lus ?? 0) + enPlus }
          : c)))
      }
      const surSupprime = ({ id: idMessage }) => {
        setConversations((avant) => avant.map((c) => (Number(c.dernier_id) === Number(idMessage)
          ? { ...c, dernier_texte: 'Message supprimé' }
          : c)))
        getConversations(moi.id).then(setConversations) // un message non lu supprimé ne compte plus
      }
      chaine.bind('nouveau-message', surNouveau)
      chaine.bind('message-supprime', surSupprime)
      return { nom, chaine, surNouveau, surSupprime }
    })
    return () => abonnements.forEach(({ nom, chaine, surNouveau, surSupprime }) => {
      chaine.unbind('nouveau-message', surNouveau)
      chaine.unbind('message-supprime', surSupprime)
      pusher.unsubscribe(nom)
    })
  }, [ids, moi.id])

  // Ouvrir une conversation la marque comme lue
  function ouvrir(idConv) {
    idActiveRef.current = idConv
    setIdActive(idConv)
    setConversations((avant) => avant.map((c) => (Number(c.id) === idConv ? { ...c, non_lus: 0 } : c)))
    marquerLu(idConv, moi.id)
  }

  function fermer() {
    idActiveRef.current = null
    setIdActive(null)
  }

  const active = conversations.find((c) => Number(c.id) === idActive) ?? null
  const canaux = conversations.filter((c) => c.type === 'canal')
  const groupes = conversations.filter((c) => c.type === 'groupe')

  return (
    <div className={`appli ${active ? 'avec-conversation' : ''}`}>
      <aside className="liste">
        <div className="compte">
          <span>Connecté·e : <strong>{moi.nom}</strong></span>
          <button className="bouton-lien" onClick={onChanger}><RefreshCw size={14} />Changer</button>
        </div>
        <h2>Messagerie</h2>
        <BandeauNotifications permission={permission} erreur={erreurPush} onActiver={activerNotifications} />
        <div className="titre-section">
          <h3>Canaux</h3>
          {estBureau && <button className="bouton-icone bouton-nouveau" onClick={() => setCreationCanal(true)} aria-label="Nouveau canal" title="Nouveau canal"><Plus size={20} /></button>}
        </div>
        <ListeConversations items={canaux} idActive={idActive} moi={moi} onOuvrir={ouvrir} />
        <p className="aide">Chaque groupe du club a son canal, et le canal Annonces est réservé au bureau. Seul·es les modérateur·rices y publient.</p>
        <div className="titre-section">
          <h3>Groupes de discussion</h3>
          <button className="bouton-icone bouton-nouveau" onClick={() => setCreation(true)} aria-label="Nouveau groupe" title="Nouveau groupe"><Plus size={20} /></button>
        </div>
        <ListeConversations items={groupes} idActive={idActive} moi={moi} onOuvrir={ouvrir} />
        {groupes.length === 0 && <p className="aide">Aucun groupe pour l'instant. Créez-en un pour discuter avec d'autres adhérent·es.</p>}
      </aside>

      <section className="zone">
        {active
          ? <Conversation key={active.id} conv={active} moi={moi} onRetour={fermer} onNotifications={surNotifications} onModifie={recharger} onQuitte={conversationQuittee} />
          : <p className="vide">Choisissez une conversation.</p>}
      </section>
      {creation && <NouveauGroupe moi={moi} onFermer={() => setCreation(false)} onCree={groupeCree} />}
      {creationCanal && <NouveauCanal moi={moi} onFermer={() => setCreationCanal(false)} onCree={groupeCree} />}
    </div>
  )
}

// Propose d'activer les notifications, ou explique pourquoi c'est impossible ici
function BandeauNotifications({ permission, erreur, onActiver }) {
  if (permission === 'granted' && !erreur) return null
  let contenu
  if (permission === 'indisponible') contenu = <span>{raisonIndisponible()}</span>
  else if (permission === 'denied') contenu = <span>Notifications bloquées : autorisez-les dans les réglages du site.</span>
  else contenu = <button className="bouton-lien" onClick={onActiver}><Bell size={14} />Activer les notifications</button>
  return (
    <div className="bandeau-notifs">
      <BellOff size={16} className="cloche" aria-hidden="true" />
      {contenu}
      {erreur && <small className="erreur-notifs">{erreur}</small>}
    </div>
  )
}

function ListeConversations({ titre, items, idActive, moi, onOuvrir }) {
  if (items.length === 0) return null
  return (
    <>
      {titre && <h3>{titre}</h3>}
      <div className="carte-liste">
        {items.map((c) => {
          const auteur = Number(c.dernier_auteur_id) === moi.id ? 'Vous' : nomCourt(c.dernier_auteur)
          const nonLus = Number(c.non_lus ?? 0)
          return (
            <button key={c.id} className={`ligne ${Number(c.id) === idActive ? 'active' : ''} ${nonLus > 0 ? 'non-lue' : ''}`} onClick={() => onOuvrir(Number(c.id))}>
              <span className="avatar" aria-hidden="true">{initiales(c.nom)}</span>
              <span className="ligne-texte">
                <span className="ligne-haut">
                  <strong>{c.nom}</strong>
                  <small className="ligne-date">{dateCourte(c.dernier_date)}</small>
                </span>
                <span className="ligne-bas">
                  <small className="apercu">{c.dernier_texte ? `${auteur} : ${c.dernier_texte}` : 'Aucun message'}</small>
                  {Number(c.notifications_actives) === 0 && <BellOff size={16} aria-label="Notifications coupées" className="cloche" />}
                  {nonLus > 0 && <span className="pastille" aria-label={`${nonLus} message${nonLus > 1 ? 's' : ''} non lu${nonLus > 1 ? 's' : ''}`}>{nonLus > 99 ? '99+' : nonLus}</span>}
                </span>
              </span>
            </button>
          )
        })}
      </div>
    </>
  )
}
