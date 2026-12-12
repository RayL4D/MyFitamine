import { useEffect, useRef, useState } from 'react'
import Badges from './Badges.jsx'
import { fraction, heure, jour, jourHeure, pourcentage } from './format'

/** Détail d'un vote en cours ou à venir, avec les boutons « pour » / « contre » (EX-VOT-02) */
export default function VoteDetail({ vote, adherent, ageMinimum, onRetour, onVoter }) {
  const [choixEnAttente, setChoixEnAttente] = useState(null) // 'pour' | 'contre' | null
  const [envoiEnCours, setEnvoiEnCours] = useState(false)
  const [erreur, setErreur] = useState(null)
  const fenetre = useRef(null)

  const part = pourcentage(vote.nbParticipants, vote.nbVotantsAutorises)
  const tropJeune = adherent && adherent.age < ageMinimum

  // Fenêtre de confirmation native (<dialog>) : ouverte dès qu'un choix est en attente
  useEffect(() => {
    if (choixEnAttente && !fenetre.current.open) fenetre.current.showModal()
    if (!choixEnAttente && fenetre.current.open) fenetre.current.close()
  }, [choixEnAttente])

  async function confirmerVote() {
    setEnvoiEnCours(true)
    setErreur(null)
    try {
      await onVoter(choixEnAttente)
    } catch (e) {
      setErreur(e.message)
    } finally {
      setChoixEnAttente(null)
      setEnvoiEnCours(false)
    }
  }

  function zoneAction() {
    if (vote.aVote && vote.dateMonVote) {
      return (
        <div className="vote-encadre vote-encadre-succes">
          <strong>Vote enregistré</strong>
          <p>
            Vous avez voté le {jour(vote.dateMonVote)} à {heure(vote.dateMonVote)}. Le résultat sera visible le{' '}
            {jour(vote.dateFin)} après la clôture.
          </p>
        </div>
      )
    }
    if (!vote.peutVoter) {
      return (
        <div className="vote-encadre vote-encadre-attention">
          <strong>Vous ne pouvez pas voter</strong>
          <p>
            {tropJeune
              ? `Il faut avoir au moins ${ageMinimum} ans à la date de début du vote.`
              : 'Vous ne faites pas partie des votants autorisés de ce vote.'}{' '}
            Vous pouvez consulter la proposition et son résultat après la clôture.
          </p>
        </div>
      )
    }
    if (vote.etat !== 'ouvert') {
      return <p className="vote-note">Ce vote n'est pas encore ouvert : il commence le {jourHeure(vote.dateDebut)}.</p>
    }
    return (
      <div className="vote-boutons-vote">
        <button className="vote-bouton" onClick={() => setChoixEnAttente('pour')}>
          Voter pour
        </button>
        <button className="vote-bouton vote-bouton-contour" onClick={() => setChoixEnAttente('contre')}>
          Voter contre
        </button>
        <span className="vote-petit">Un seul vote possible, non modifiable.</span>
      </div>
    )
  }

  const informations = [
    ['Début', jourHeure(vote.dateDebut)],
    ['Fin', jourHeure(vote.dateFin)],
    ['Votants autorisés', `${vote.nbVotantsAutorises} (${ageMinimum} ans et plus)`],
    ['Participation', `${vote.nbParticipants} sur ${vote.nbVotantsAutorises}`],
  ]

  return (
    <div>
      <button className="vote-lien-retour" onClick={onRetour}>
        ‹ Retour aux votes
      </button>

      <div className="vote-colonnes">
        <article className="vote-carte vote-principal vote-carte-large">
          <Badges vote={vote} />
          <div>
            <h1 className="vote-titre-detail">{vote.titre}</h1>
            <p className="vote-note">
              {vote.creePar} · ouvert jusqu'au {jour(vote.dateFin)} à {heure(vote.dateFin)}
            </p>
          </div>

          {vote.description && (
            <div className="vote-proposition">
              <strong>Proposition soumise au vote</strong>
              <p>{vote.description}</p>
            </div>
          )}

          <p className="vote-petit">
            Adoptée si au moins {fraction(vote.quorum)} des votants autorisés participent et si au moins{' '}
            {fraction(vote.majorite)} votent « pour ».
          </p>

          {zoneAction()}
          {erreur && <p className="vote-texte-danger">{erreur}</p>}
        </article>

        <aside className="vote-carte vote-lateral">
          <h2 className="vote-titre-encart">Informations</h2>
          <dl className="vote-infos">
            {informations.map(([libelle, valeur]) => (
              <div key={libelle}>
                <dt>{libelle}</dt>
                <dd>{valeur}</dd>
              </div>
            ))}
          </dl>
          <div className="vote-jauge" role="progressbar" aria-label="Participation au vote" aria-valuenow={part} aria-valuemin={0} aria-valuemax={100}>
            <div style={{ width: `${part}%` }} />
          </div>
          <p className="vote-petit">
            Participation : {vote.nbParticipants} sur {vote.nbVotantsAutorises} ({part} %)
          </p>
        </aside>
      </div>

      {/* Confirmation avant le vote (action irréversible) */}
      <dialog
        ref={fenetre}
        className="vote-fenetre"
        aria-labelledby="vote-fenetre-titre"
        onCancel={(e) => {
          e.preventDefault()
          if (!envoiEnCours) setChoixEnAttente(null)
        }}
      >
        <h2 id="vote-fenetre-titre">Confirmer votre vote « {choixEnAttente} » ?</h2>
        <p>Vous ne pourrez plus modifier votre vote pour « {vote.titre} ».</p>
        <div className="vote-fenetre-boutons">
          <button className="vote-bouton vote-bouton-discret" disabled={envoiEnCours} onClick={() => setChoixEnAttente(null)}>
            Annuler
          </button>
          <button className="vote-bouton" disabled={envoiEnCours} onClick={confirmerVote}>
            {envoiEnCours ? 'Envoi…' : 'Confirmer mon vote'}
          </button>
        </div>
      </dialog>
    </div>
  )
}
