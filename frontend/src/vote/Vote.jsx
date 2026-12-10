import { useEffect, useRef, useState } from 'react'
import { creerVote, getAdherentsDemo, getMesGroupes, getParametres, getVotes, modifierParametres, voter } from './api'
import { estClos, horloge } from './format'
import CreerVoteForm from './CreerVoteForm.jsx'
import ReglesForm from './ReglesForm.jsx'
import ReglesValidation from './ReglesValidation.jsx'
import VoteCarte from './VoteCarte.jsx'
import VoteDetail from './VoteDetail.jsx'
import VoteResultat from './VoteResultat.jsx'
import './Vote.css'

// Délai de rafraîchissement : chaque appareil relit l'API toutes les 3 s (synchronisation)
const RAFRAICHISSEMENT_MS = 3000
const CLE_ADHERENT = 'myfitamine.vote.adherentId'
const ADHERENT_PAR_DEFAUT = 3 // Kevin Simon, simple membre des Seniors (DemoSocle)

// Onglets de la liste : quels états de vote chaque onglet affiche
const ONGLETS = [
  { id: 'en-cours', libelle: 'En cours', filtre: (v) => v.etat === 'ouvert' },
  { id: 'a-venir', libelle: 'À venir', filtre: (v) => v.etat === 'a_venir' },
  { id: 'clotures', libelle: 'Clôturés', filtre: estClos },
]

// Adhérent·e mémorisé·e sur cet appareil
function adherentInitial() {
  try {
    return Number(localStorage.getItem(CLE_ADHERENT)) || ADHERENT_PAR_DEFAUT
  } catch {
    return ADHERENT_PAR_DEFAUT
  }
}

/* Point d'entrée de la partie Vote (déclaré dans src/parties.js) */
export default function Vote() {
  const [adherents, setAdherents] = useState([])
  const [idAdherent, setIdAdherent] = useState(adherentInitial)
  const [parametres, setParametres] = useState(null)
  const [votes, setVotes] = useState([])
  const [mesGroupes, setMesGroupes] = useState([])
  const [chargement, setChargement] = useState(true)
  const [erreur, setErreur] = useState(null)
  const [message, setMessage] = useState(null)
  const [derniereMaj, setDerniereMaj] = useState(null)
  const [ecran, setEcran] = useState('liste') // liste | regles | creer
  const [idVoteOuvert, setIdVoteOuvert] = useState(null)
  const [onglet, setOnglet] = useState('en-cours')
  const haut = useRef(null)

  const connecte = adherents.find((a) => a.id === idAdherent)
  const estBureau = connecte?.estBureau ?? false
  const peutCreer = estBureau || mesGroupes.length > 0
  const voteOuvert = votes.find((v) => v.id === idVoteOuvert)

  // Personnes proposées dans « Connecté en tant que » (chargées une fois)
  useEffect(() => {
    getAdherentsDemo().then(setAdherents).catch((e) => setErreur(e.message))
  }, [])

  // Groupes dont l'adhérent·e connecté·e est responsable
  useEffect(() => {
    let actif = true
    getMesGroupes(idAdherent)
      .then((groupes) => actif && setMesGroupes(groupes))
      .catch(() => actif && setMesGroupes([]))
    return () => {
      actif = false
    }
  }, [idAdherent])

  // Changement d'écran : on revient en haut de la partie
  useEffect(() => {
    haut.current?.scrollIntoView({ block: 'start' })
  }, [ecran, idVoteOuvert])

  // Synchronisation : votes et règles relus toutes les 3 secondes
  useEffect(() => {
    let actif = true
    const rafraichir = () =>
      Promise.all([getVotes(idAdherent), getParametres()])
        .then(([donnees, regles]) => {
          if (!actif) return
          setVotes(donnees)
          setParametres(regles)
          setDerniereMaj(new Date())
          setErreur(null)
          setChargement(false)
        })
        .catch((e) => actif && setErreur(e.message))

    rafraichir()
    const minuteur = setInterval(rafraichir, RAFRAICHISSEMENT_MS)
    return () => {
      actif = false
      clearInterval(minuteur)
    }
  }, [idAdherent])

  function changerAdherent(id) {
    try {
      localStorage.setItem(CLE_ADHERENT, String(id))
    } catch {
      // stockage indisponible : le choix ne sera simplement pas mémorisé
    }
    setChargement(true)
    setVotes([])
    setMesGroupes([])
    setMessage(null)
    setIdVoteOuvert(null)
    setEcran('liste')
    setIdAdherent(id)
  }

  function retourListe() {
    setMessage(null)
    setIdVoteOuvert(null)
    setEcran('liste')
  }

  // Après une action, on relit tout de suite (sans attendre les 3 s)
  async function recharger() {
    const [donnees, regles] = await Promise.all([getVotes(idAdherent), getParametres()])
    setVotes(donnees)
    setParametres(regles)
    setDerniereMaj(new Date())
  }

  async function gererVote(idVote, choix) {
    await voter(idAdherent, idVote, choix)
    await recharger()
  }

  async function gererRegles(quorum, majorite) {
    await modifierParametres(idAdherent, quorum, majorite)
    await recharger()
  }

  async function gererCreation(nouveau) {
    await creerVote(idAdherent, nouveau)
    await recharger()
    const ouvertMaintenant = new Date(nouveau.date_debut) <= new Date()
    setMessage(
      `Vote « ${nouveau.titre} » créé : ` +
        (ouvertMaintenant ? 'ouvert dès maintenant (onglet « En cours »).' : "visible dans l'onglet « À venir »."),
    )
    setOnglet(ouvertMaintenant ? 'en-cours' : 'a-venir')
    setEcran('liste')
  }

  function contenu() {
    if (ecran === 'regles' && parametres && estBureau) {
      return <ReglesForm parametres={parametres} onEnregistrer={gererRegles} onRetour={retourListe} />
    }
    if (ecran === 'creer' && parametres && peutCreer) {
      return (
        <CreerVoteForm
          estBureau={estBureau}
          groupes={mesGroupes}
          parametres={parametres}
          onCreer={gererCreation}
          onAnnuler={retourListe}
        />
      )
    }
    if (voteOuvert && estClos(voteOuvert)) {
      return <VoteResultat vote={voteOuvert} onRetour={retourListe} />
    }
    if (voteOuvert) {
      return (
        <VoteDetail
          vote={voteOuvert}
          adherent={connecte}
          ageMinimum={parametres?.ageMinimumVote ?? 16}
          onRetour={retourListe}
          onVoter={(choix) => gererVote(voteOuvert.id, choix)}
        />
      )
    }

    // Liste des votes
    return (
      <>
        <div className="vote-entete">
          <div>
            <h1 className="vote-titre-page">Votes</h1>
            {derniereMaj && <p className="vote-note">Synchronisé avec le serveur · {horloge(derniereMaj)}</p>}
          </div>
          <div className="vote-actions-entete">
            {peutCreer && (
              <button className="vote-bouton" onClick={() => setEcran('creer')}>
                Créer un vote
              </button>
            )}
            {estBureau && (
              <button className="vote-bouton vote-bouton-contour vote-mobile-seulement" onClick={() => setEcran('regles')}>
                Règles de validation
              </button>
            )}
          </div>
        </div>

        {message && <p className="vote-bandeau vote-bandeau-succes">{message}</p>}

        {chargement ? (
          <p className="vote-note">Chargement des votes…</p>
        ) : (
          <>
            <div className="vote-onglets" role="tablist" aria-label="Votes par état">
              {ONGLETS.map((o) => (
                <button
                  key={o.id}
                  role="tab"
                  aria-selected={onglet === o.id}
                  className={onglet === o.id ? 'actif' : ''}
                  onClick={() => setOnglet(o.id)}
                >
                  {o.libelle} ({votes.filter(o.filtre).length})
                </button>
              ))}
            </div>

            <div className="vote-colonnes">
              <div className="vote-principal vote-pile" role="tabpanel">
                {votes.filter(ONGLETS.find((o) => o.id === onglet).filtre).map((vote) => (
                  <VoteCarte
                    key={vote.id}
                    vote={vote}
                    ageMinimum={parametres?.ageMinimumVote ?? 16}
                    onVoir={() => setIdVoteOuvert(vote.id)}
                  />
                ))}
                {votes.filter(ONGLETS.find((o) => o.id === onglet).filtre).length === 0 && (
                  <p className="vote-note">Aucun vote pour le moment.</p>
                )}
              </div>
              <aside className="vote-lateral">
                {parametres && (
                  <ReglesValidation parametres={parametres} onModifier={estBureau ? () => setEcran('regles') : null} />
                )}
              </aside>
            </div>
          </>
        )}
      </>
    )
  }

  return (
    <div className="vote" ref={haut}>
      {/* Connexion simulée pour la démo (en production : compte Shield de la partie Adhésions) */}
      <div className="vote-compte">
        <label htmlFor="vote-adherent">Connecté en tant que</label>
        <select id="vote-adherent" value={idAdherent} onChange={(e) => changerAdherent(Number(e.target.value))}>
          {adherents.map((a) => (
            <option key={a.id} value={a.id}>
              {a.prenom} {a.nom} ({a.age} ans{a.estBureau ? ', bureau' : ''}
              {a.estResponsable ? ', responsable' : ''})
            </option>
          ))}
        </select>
      </div>

      <div className="vote-page">
        {erreur && <p className="vote-bandeau vote-bandeau-danger">Impossible de joindre le serveur : {erreur}</p>}
        {contenu()}
      </div>
    </div>
  )
}
