import Badges from './Badges.jsx'
import BarreResultat from './BarreResultat.jsx'
import { estClos, fraction, heure, jour, pourcentage } from './format'

/** Carte d'un vote dans la liste (en cours, à venir ou clôturé avec son résultat) */
export default function VoteCarte({ vote, ageMinimum, onVoir }) {
  const clos = estClos(vote)
  const part = pourcentage(vote.nbParticipants, vote.nbVotantsAutorises)
  const aVoteEnCours = vote.etat === 'ouvert' && vote.aVote && vote.dateMonVote

  const libelleBouton = clos
    ? 'Voir le résultat'
    : vote.etat === 'ouvert' && vote.peutVoter
      ? 'Voir et voter'
      : 'Voir le vote'

  return (
    <article className="vote-carte">
      <div className="vote-carte-haut">
        <Badges vote={vote} />
        <span className="vote-note vote-ordi-seulement">{clos ? `Clôturé le ${jour(vote.dateFin)}` : vote.creePar}</span>
      </div>

      <div>
        <h2 className="vote-titre-carte">{vote.titre}</h2>
        <p className="vote-note">
          {clos
            ? `Clôturé le ${jour(vote.dateFin)}`
            : `Du ${jour(vote.dateDebut)} au ${jour(vote.dateFin)} · ${heure(vote.dateFin)}`}
          {' · '}
          {vote.nbVotantsAutorises} votants autorisés{!clos && ` (${ageMinimum} ans et plus)`}
        </p>
      </div>

      {clos && vote.resultat ? (
        <BarreResultat pour={vote.resultat.pour} contre={vote.resultat.contre}>
          <span className="vote-texte-doux">
            Participation {vote.nbParticipants} sur {vote.nbVotantsAutorises} ({part} %)
          </span>
        </BarreResultat>
      ) : (
        <div className="vote-participation">
          <div className="vote-ligne-info">
            <strong>Participation</strong>
            <span>
              {vote.nbParticipants} sur {vote.nbVotantsAutorises} ({part} %)
            </span>
          </div>
          <div className="vote-jauge" role="progressbar" aria-label="Participation au vote" aria-valuenow={part} aria-valuemin={0} aria-valuemax={100}>
            <div style={{ width: `${part}%` }} />
          </div>
          <p className="vote-petit">
            Adoptée si au moins {fraction(vote.quorum)} des votants autorisés participent et si au moins{' '}
            {fraction(vote.majorite)} votent « pour ». Résultat visible à la clôture.
          </p>
        </div>
      )}

      {aVoteEnCours ? (
        <div className="vote-encadre vote-encadre-succes">
          <strong>Vote enregistré</strong>
          <p>
            Vous avez voté le {jour(vote.dateMonVote)} à {heure(vote.dateMonVote)}.
          </p>
        </div>
      ) : (
        <div>
          <button className={`vote-bouton vote-bouton-petit ${clos ? 'vote-bouton-contour' : ''}`} onClick={onVoir}>
            {libelleBouton}
          </button>
        </div>
      )}
    </article>
  )
}
