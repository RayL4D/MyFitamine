import { useCallback, useEffect, useState } from 'react'
import { LogOut, ShieldPlus, UserMinus, UserPlus, X } from 'lucide-react'
import { ajouterMembre, getAdherentsMessagerie, getMembres, nommerModerateur, quitterConversation, retirerMembre } from './api'
import { initiales } from './outils'

const estVrai = (valeur) => Number(valeur) === 1

/* ---------- Panneau « Membres » d'une conversation (EX-MSG-01 et 02) ----------
   Canal : les modérateur·rices nomment d'autres modérateur·rices (dans Annonces, seulement le bureau).
   Groupe : tout membre ajoute ou retire quelqu'un. Partout : on peut partir. */
export default function PanneauMembres({ conv, moi, onFermer, onModifie, onQuitte }) {
  const idConv = Number(conv.id)
  const estCanal = conv.type === 'canal'
  const jeModere = estCanal && estVrai(conv.est_moderateur)
  const [membres, setMembres] = useState([])
  const [tous, setTous] = useState([])
  const [ajout, setAjout] = useState(false)
  const [confirmer, setConfirmer] = useState(false)
  const [erreurs, setErreurs] = useState([])

  const recharger = useCallback(() => getMembres(idConv).then(setMembres), [idConv])
  useEffect(() => { recharger() }, [recharger])
  useEffect(() => { if (ajout) getAdherentsMessagerie().then(setTous) }, [ajout])
  useEffect(() => {
    const surTouche = (e) => { if (e.key === 'Escape') onFermer() }
    window.addEventListener('keydown', surTouche)
    return () => window.removeEventListener('keydown', surTouche)
  }, [onFermer])

  // Après chaque action : erreurs affichées, sinon liste rafraîchie (ici et dans la liste des conversations)
  async function agir(action) {
    const reponse = await action()
    setErreurs(reponse.erreurs ?? [])
    if (reponse.ok) { recharger(); onModifie() }
    return reponse.ok
  }

  async function quitter() {
    if (await agir(() => quitterConversation(idConv, moi.id))) onQuitte()
  }

  const idsMembres = membres.map((m) => Number(m.id))
  const ajoutables = tous.filter((a) => !idsMembres.includes(Number(a.id)))

  return (
    <div className="voile voile-centre" onClick={onFermer}>
      <div className="modale panneau-membres" role="dialog" aria-modal="true" aria-labelledby="titre-membres" onClick={(e) => e.stopPropagation()}>
        <div className="modale-entete">
          <h2 id="titre-membres">{conv.nom} · {membres.length} membre{membres.length > 1 ? 's' : ''}</h2>
          <button type="button" className="bouton-icone" onClick={onFermer} aria-label="Fermer"><X size={22} /></button>
        </div>
        <p className="aide">
          {estCanal
            ? (estVrai(conv.est_annonces) ? 'Seul le bureau écrit dans ce canal.' : 'Seul·es les modérateur·rices publient. Un·e modérateur·rice peut en nommer d\'autres.')
            : 'Tout le monde a les mêmes droits : écrire, ajouter ou retirer un membre.'}
        </p>

        <div className="liste-membres">
          {membres.map((m) => {
            const id = Number(m.id)
            const moderateur = estVrai(m.est_moderateur)
            const peutNommer = jeModere && !moderateur && (!estVrai(conv.est_annonces) || estVrai(m.est_bureau))
            return (
              <div key={id} className="membre">
                <span className="avatar" aria-hidden="true">{initiales(`${m.prenom} ${m.nom}`)}</span>
                <span className="membre-nom">
                  {m.prenom} {m.nom}{id === moi.id && ' (vous)'}
                  <small>{[moderateur && estCanal && 'Modérateur·rice', estVrai(m.est_bureau) && 'Bureau'].filter(Boolean).join(' · ')}</small>
                </span>
                {peutNommer && (
                  <button className="bouton-icone" onClick={() => agir(() => nommerModerateur(idConv, moi.id, id))}
                    aria-label={`Nommer ${m.prenom} modérateur·rice`} title="Nommer modérateur·rice"><ShieldPlus size={20} /></button>
                )}
                {!estCanal && id !== moi.id && (
                  <button className="bouton-icone bouton-retirer" onClick={() => agir(() => retirerMembre(idConv, moi.id, id))}
                    aria-label={`Retirer ${m.prenom} du groupe`} title="Retirer du groupe"><UserMinus size={20} /></button>
                )}
              </div>
            )
          })}
        </div>

        {!estCanal && !ajout && (
          <button className="bouton-lien" onClick={() => setAjout(true)}><UserPlus size={16} />Ajouter des membres</button>
        )}
        {ajout && (
          <div className="liste-membres">
            {ajoutables.map((a) => (
              <button type="button" key={a.id} className="membre" onClick={() => agir(() => ajouterMembre(idConv, moi.id, Number(a.id)))}>
                <span className="avatar" aria-hidden="true">{initiales(`${a.prenom} ${a.nom}`)}</span>
                <span className="membre-nom">{a.prenom} {a.nom}</span>
                <UserPlus size={18} aria-hidden="true" />
              </button>
            ))}
            {ajoutables.length === 0 && <p className="vide">Tout le monde fait déjà partie du groupe.</p>}
          </div>
        )}

        {erreurs.length > 0 && <div className="erreurs" role="alert">{erreurs.map((er) => <p key={er.type + er.detail}>{er.detail}</p>)}</div>}

        <div className="modale-boutons">
          {confirmer
            ? <>
                <button className="bouton-secondaire" onClick={() => setConfirmer(false)}>Annuler</button>
                <button className="bouton-danger" onClick={quitter}><LogOut size={16} />Oui, quitter</button>
              </>
            : <button className="bouton-danger" onClick={() => setConfirmer(true)}>
                <LogOut size={16} />Quitter {estCanal ? 'le canal' : 'le groupe'}
              </button>}
        </div>
      </div>
    </div>
  )
}
