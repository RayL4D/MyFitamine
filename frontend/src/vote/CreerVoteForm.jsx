import { useEffect, useState } from 'react'
import { getApercuVotants } from './api'
import { fraction, jour, valeurChamp } from './format'

const TYPES = {
  groupe: { titre: "Vote d'un groupe", sousTitre: 'Pour les membres de votre groupe · réservé au responsable' },
  association: { titre: "Vote de l'association", sousTitre: 'Pour tous les adhérents · réservé au bureau' },
}

// Fin proposée par défaut : dans 7 jours à 20 h
function finParDefaut() {
  const d = new Date()
  d.setDate(d.getDate() + 7)
  d.setHours(20, 0, 0, 0)
  return d
}

/** Écran « Créer un vote » (EX-VOT-01) : bureau → association, responsable → groupe */
export default function CreerVoteForm({ estBureau, groupes, parametres, onCreer, onAnnuler }) {
  // Types proposés selon le rôle
  const typesDisponibles = [...(groupes.length > 0 ? ['groupe'] : []), ...(estBureau ? ['association'] : [])]

  const [portee, setPortee] = useState(estBureau ? 'association' : 'groupe')
  const [idGroupe, setIdGroupe] = useState(groupes[0]?.id ?? null)
  const [titre, setTitre] = useState('')
  const [description, setDescription] = useState('')
  const [dateDebut, setDateDebut] = useState(() => valeurChamp(new Date()))
  const [dateFin, setDateFin] = useState(() => valeurChamp(finParDefaut()))
  const [apercu, setApercu] = useState(null)
  const [envoiEnCours, setEnvoiEnCours] = useState(false)
  const [erreur, setErreur] = useState(null)

  // Colonne « Votants autorisés » : recalculée par le serveur à chaque changement
  useEffect(() => {
    let actif = true
    const groupePourApercu = portee === 'groupe' ? idGroupe : null
    if ((portee === 'groupe' && groupePourApercu === null) || dateDebut === '') return

    getApercuVotants(portee, groupePourApercu, dateDebut)
      .then((resultat) => actif && setApercu(resultat))
      .catch(() => actif && setApercu(null))
    return () => {
      actif = false
    }
  }, [portee, idGroupe, dateDebut])

  // Contrôles côté navigateur (le serveur refait les mêmes)
  function verifier() {
    if (titre.trim() === '') return "Indiquez l'intitulé du vote."
    if (portee === 'groupe' && idGroupe === null) return 'Choisissez un groupe.'
    if (dateDebut === '' || dateFin === '') return 'Indiquez les dates de début et de fin.'
    if (dateFin <= dateDebut) return 'La date de fin doit être après la date de début.'
    return null
  }

  async function creer() {
    const probleme = verifier()
    if (probleme) {
      setErreur(probleme)
      return
    }
    setEnvoiEnCours(true)
    setErreur(null)
    try {
      await onCreer({
        portee,
        groupe_id: portee === 'groupe' ? idGroupe : null,
        titre: titre.trim(),
        description: description.trim(),
        date_debut: dateDebut,
        date_fin: dateFin,
      })
    } catch (e) {
      setErreur(e.message)
      setEnvoiEnCours(false)
    }
  }

  return (
    <div>
      <button className="vote-lien-retour" onClick={onAnnuler}>
        ‹ Retour aux votes
      </button>
      <h1 className="vote-titre-page">Créer un vote</h1>

      <div className="vote-colonnes">
        <section className="vote-carte vote-principal vote-carte-large">
          {/* Type de vote */}
          <div className="vote-champ">
            <span className="vote-libelle" id="vote-type">
              Type de vote
            </span>
            <div className={`vote-types ${typesDisponibles.length > 1 ? 'vote-grille-2' : ''}`} role="radiogroup" aria-labelledby="vote-type">
              {typesDisponibles.map((type) => (
                <button
                  key={type}
                  type="button"
                  role="radio"
                  aria-checked={portee === type}
                  className={`vote-type ${portee === type ? 'choisi' : ''}`}
                  onClick={() => setPortee(type)}
                >
                  <span className="vote-radio" />
                  <span>
                    <strong>{TYPES[type].titre}</strong>
                    <small>{TYPES[type].sousTitre}</small>
                  </span>
                </button>
              ))}
            </div>
          </div>

          {portee === 'groupe' && (
            <div className="vote-champ">
              <label htmlFor="vote-groupe">Groupe</label>
              <select id="vote-groupe" value={idGroupe ?? ''} onChange={(e) => setIdGroupe(Number(e.target.value))}>
                {groupes.map((g) => (
                  <option key={g.id} value={g.id}>
                    {g.nom}
                  </option>
                ))}
              </select>
              <p className="vote-petit">
                Les propositions « bloquées » du groupe seront proposées ici quand la partie Propositions sera intégrée.
              </p>
            </div>
          )}

          <div className="vote-champ">
            <label htmlFor="vote-intitule">Intitulé du vote</label>
            <input
              id="vote-intitule"
              value={titre}
              maxLength={255}
              onChange={(e) => setTitre(e.target.value)}
              placeholder="Ex. : Organisation d'un tournoi de printemps à Brest"
            />
          </div>

          <div className="vote-champ">
            <label htmlFor="vote-description">Proposition détaillée (facultatif)</label>
            <textarea id="vote-description" rows={3} value={description} onChange={(e) => setDescription(e.target.value)} />
          </div>

          <div className="vote-grille-2">
            <div className="vote-champ">
              <label htmlFor="vote-debut">Date et heure de début</label>
              <input id="vote-debut" type="datetime-local" value={dateDebut} onChange={(e) => setDateDebut(e.target.value)} />
            </div>
            <div className="vote-champ">
              <label htmlFor="vote-fin">Date et heure de fin</label>
              <input id="vote-fin" type="datetime-local" value={dateFin} onChange={(e) => setDateFin(e.target.value)} />
            </div>
          </div>

          <div className="vote-encadre vote-encadre-info">
            <strong>Règles appliquées à ce vote</strong>
            <p>
              Quorum {fraction(parametres.quorum)}, majorité {fraction(parametres.majorite)}, {parametres.ageMinimumVote} ans
              minimum. Elles sont figées à la création du vote.
            </p>
          </div>

          {erreur && <p className="vote-texte-danger">{erreur}</p>}

          <div className="vote-boutons-form">
            <button className="vote-bouton vote-bouton-discret" onClick={onAnnuler}>
              Annuler
            </button>
            <button className="vote-bouton" disabled={envoiEnCours} onClick={creer}>
              {envoiEnCours ? 'Création…' : 'Créer le vote'}
            </button>
          </div>
        </section>

        <aside className="vote-carte vote-lateral">
          <h2 className="vote-titre-encart">Votants autorisés</h2>
          {apercu ? (
            <>
              <p className="vote-chiffre">
                <strong>{apercu.autorises}</strong>
                <span className="vote-note">
                  {portee === 'groupe' ? 'membres du groupe' : 'adhérents'} de {apercu.ageMinimum} ans et plus au{' '}
                  {jour(dateDebut)}
                </span>
              </p>
              {apercu.moinsDeAgeMin > 0 && (
                <div className="vote-encadre vote-encadre-attention">
                  <strong>
                    {apercu.moinsDeAgeMin} {portee === 'groupe' ? 'autre(s) membre(s)' : 'adhérent(s)'} de moins de{' '}
                    {apercu.ageMinimum} ans
                  </strong>
                  <p>Ils verront le vote et son résultat, mais ne pourront pas voter.</p>
                </div>
              )}
            </>
          ) : (
            <p className="vote-note">Calcul en cours…</p>
          )}
        </aside>
      </div>
    </div>
  )
}
