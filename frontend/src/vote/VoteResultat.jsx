import Badges from './Badges.jsx'
import BarreResultat from './BarreResultat.jsx'
import { fraction, heure, jour, pourcentage } from './format'

/** Écran « Résultat » d'un vote clôturé (EX-VOT-03) */
export default function VoteResultat({ vote, onRetour }) {
  const r = vote.resultat
  const adopte = vote.etat === 'valide'
  const participation = pourcentage(vote.nbParticipants, vote.nbVotantsAutorises)
  const partPour = r ? pourcentage(r.pour, r.pour + r.contre) : 0

  // Ex. : « Quorum 3/4 atteint (7 sur 8) et majorité 2/3 atteinte (71 % de « pour »). La proposition est adoptée. »
  const explication = r
    ? `Quorum ${fraction(vote.quorum)} ${r.quorumAtteint ? 'atteint' : 'non atteint'} ` +
      `(${vote.nbParticipants} sur ${vote.nbVotantsAutorises}) et majorité ${fraction(vote.majorite)} ` +
      `${r.majoriteAtteinte ? 'atteinte' : 'non atteinte'} (${partPour} % de « pour »). ` +
      `La proposition est ${adopte ? 'adoptée' : 'rejetée'}.`
    : ''

  const atteint = (ok, feminin) => (
    <span className={ok ? 'vote-texte-succes' : 'vote-texte-danger'}>
      {ok ? '' : 'non '}
      {feminin ? 'atteinte' : 'atteint'}
    </span>
  )

  return (
    <div>
      <button className="vote-lien-retour" onClick={onRetour}>
        ‹ Retour aux votes
      </button>

      <div className="vote-colonnes">
        <article className="vote-carte vote-principal vote-carte-large">
          <Badges vote={vote} avecClos />
          <div>
            <h1 className="vote-titre-detail">{vote.titre}</h1>
            <p className="vote-note">
              Vote clôturé automatiquement le {jour(vote.dateFin)} à {heure(vote.dateFin)}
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

          <div className="vote-pile-serree">
            <h2 className="vote-titre-encart">Résultat</h2>
            {r ? (
              <>
                <BarreResultat pour={r.pour} contre={r.contre} />
                <p className="vote-petit">{explication}</p>
              </>
            ) : (
              <p className="vote-note">Résultat indisponible.</p>
            )}
          </div>
        </article>

        <aside className="vote-carte vote-lateral">
          <h2 className="vote-titre-encart">Informations</h2>
          <dl className="vote-infos">
            <div>
              <dt>Votants autorisés</dt>
              <dd>{vote.nbVotantsAutorises}</dd>
            </div>
            <div>
              <dt>Participation</dt>
              <dd>
                {vote.nbParticipants} sur {vote.nbVotantsAutorises} ({participation} %)
              </dd>
            </div>
            <div>
              <dt>Quorum demandé</dt>
              <dd>
                {fraction(vote.quorum)} · {r && atteint(r.quorumAtteint, false)}
              </dd>
            </div>
            <div>
              <dt>Majorité demandée</dt>
              <dd>
                {fraction(vote.majorite)} · {r && atteint(r.majoriteAtteinte, true)}
              </dd>
            </div>
          </dl>
        </aside>
      </div>
    </div>
  )
}
