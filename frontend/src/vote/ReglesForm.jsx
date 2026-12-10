import { useState } from 'react'

// Mêmes valeurs que VerificateurVote::FRACTIONS_AUTORISEES côté serveur
const OPTIONS = ['1/2', '2/3', '3/4']
// Exemple chiffré de la colonne « Aperçu »
const VOTANTS_EXEMPLE = 12
const PARTICIPANTS_EXEMPLE = 10

const enTexte = (f) => `${f.num}/${f.den}`
function enFraction(texte) {
  const [num, den] = texte.split('/').map(Number)
  return { num, den }
}
// Plus petit entier n tel que n ≥ total × fraction (« au moins »)
const minimum = (total, f) => Math.ceil((total * f.num) / f.den)

/** Écran « Règles de validation » : le bureau choisit le quorum et la majorité */
export default function ReglesForm({ parametres, onEnregistrer, onRetour }) {
  const [quorum, setQuorum] = useState(enTexte(parametres.quorum))
  const [majorite, setMajorite] = useState(enTexte(parametres.majorite))
  const [envoiEnCours, setEnvoiEnCours] = useState(false)
  const [erreur, setErreur] = useState(null)
  const [enregistre, setEnregistre] = useState(false)

  const q = enFraction(quorum)
  const m = enFraction(majorite)
  const minParticipants = minimum(VOTANTS_EXEMPLE, q)
  const minPour = minimum(PARTICIPANTS_EXEMPLE, m)

  async function enregistrer() {
    setEnvoiEnCours(true)
    setErreur(null)
    try {
      await onEnregistrer(q, m)
      setEnregistre(true)
    } catch (e) {
      setErreur(e.message)
    } finally {
      setEnvoiEnCours(false)
    }
  }

  return (
    <div>
      <button className="vote-lien-retour" onClick={onRetour}>
        ‹ Retour aux votes
      </button>
      <h1 className="vote-titre-page">Règles de validation des votes</h1>

      <div className="vote-colonnes">
        <section className="vote-carte vote-principal vote-carte-large">
          <div className="vote-grille-2">
            <div className="vote-champ">
              <label htmlFor="vote-quorum">Quorum (participation minimale)</label>
              <select
                id="vote-quorum"
                value={quorum}
                onChange={(e) => {
                  setQuorum(e.target.value)
                  setEnregistre(false)
                }}
              >
                {OPTIONS.map((o) => (
                  <option key={o} value={o}>
                    {o} des votants autorisés
                  </option>
                ))}
              </select>
            </div>
            <div className="vote-champ">
              <label htmlFor="vote-majorite">Majorité (part de « pour » parmi les votants)</label>
              <select
                id="vote-majorite"
                value={majorite}
                onChange={(e) => {
                  setMajorite(e.target.value)
                  setEnregistre(false)
                }}
              >
                {OPTIONS.map((o) => (
                  <option key={o} value={o}>
                    {o} des votants
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div className="vote-champ">
            <span className="vote-libelle">Âge minimum pour voter</span>
            <div className="vote-champ-verrouille">{parametres.ageMinimumVote} ans (verrouillé)</div>
            <p className="vote-petit">Fixé par l'association. Les sondages de la messagerie restent ouverts à tous.</p>
          </div>

          {enregistre ? (
            <div className="vote-encadre vote-encadre-succes">
              <strong>Règles enregistrées</strong>
              <p>
                Quorum {quorum}, majorité {majorite}. Elles s'appliqueront aux prochains votes créés.
              </p>
            </div>
          ) : (
            <div className="vote-encadre vote-encadre-attention">
              <strong>Les votes en cours ne changent pas</strong>
              <p>Les nouvelles règles s'appliqueront aux votes créés après l'enregistrement.</p>
            </div>
          )}

          {erreur && <p className="vote-texte-danger">{erreur}</p>}

          <div className="vote-boutons-form">
            <button className="vote-bouton vote-bouton-discret" onClick={onRetour}>
              {enregistre ? 'Retour aux votes' : 'Annuler'}
            </button>
            {!enregistre && (
              <button className="vote-bouton" disabled={envoiEnCours} onClick={enregistrer}>
                {envoiEnCours ? 'Enregistrement…' : 'Enregistrer les règles'}
              </button>
            )}
          </div>
        </section>

        <aside className="vote-carte vote-lateral">
          <h2 className="vote-titre-encart">Aperçu avec {VOTANTS_EXEMPLE} votants autorisés</h2>
          <p>
            Le vote est valable si au moins <strong>{minParticipants} adhérents</strong> participent ({quorum} de{' '}
            {VOTANTS_EXEMPLE}).
          </p>
          <div className="vote-jauge">
            <div style={{ width: `${(minParticipants / VOTANTS_EXEMPLE) * 100}%` }} />
          </div>
          <p>
            Avec {PARTICIPANTS_EXEMPLE} participants, la proposition est adoptée si au moins{' '}
            <strong>{minPour} votent « pour »</strong>.
          </p>
          <div className="vote-barre">
            <div className="vote-barre-pour" style={{ width: `${(minPour / PARTICIPANTS_EXEMPLE) * 100}%` }} />
            <div className="vote-barre-contre" />
          </div>
        </aside>
      </div>
    </div>
  )
}
