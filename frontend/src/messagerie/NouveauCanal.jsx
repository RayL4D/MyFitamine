import { useEffect, useState } from 'react'
import { Check, Shield, ShieldCheck, X } from 'lucide-react'
import { creerCanal, getAdherentsMessagerie, getGroupesDuClub } from './api'
import { initiales } from './outils'

/* ---------- Fenêtre « Nouveau canal » (EX-MSG-01), réservée au bureau ----------
   Choisir un groupe du club pré-remplit le nom et les membres (son canal par défaut),
   puis on coche les membres et au moins un·e modérateur·rice. */
export default function NouveauCanal({ moi, onFermer, onCree }) {
  const [adherents, setAdherents] = useState([])
  const [groupes, setGroupes] = useState([])
  const [idGroupe, setIdGroupe] = useState('')
  const [nom, setNom] = useState('')
  const [membres, setMembres] = useState([])
  const [moderateurs, setModerateurs] = useState([])
  const [erreurs, setErreurs] = useState([])
  const [envoi, setEnvoi] = useState(false)

  useEffect(() => {
    getAdherentsMessagerie().then(setAdherents)
    getGroupesDuClub().then(setGroupes)
  }, [])

  useEffect(() => {
    const surTouche = (e) => { if (e.key === 'Escape') onFermer() }
    window.addEventListener('keydown', surTouche)
    return () => window.removeEventListener('keydown', surTouche)
  }, [onFermer])

  // Groupe du club choisi : son nom, ses membres, et son ou sa responsable comme modérateur·rice
  function choisirGroupe(valeur) {
    setIdGroupe(valeur)
    const groupe = groupes.find((g) => String(g.id) === valeur)
    if (!groupe) return
    const responsable = groupe.responsable_id ? [Number(groupe.responsable_id)] : []
    setNom(groupe.type === 'equipe' ? `Équipe ${groupe.nom}` : groupe.nom)
    setMembres([...new Set([...groupe.membres, ...responsable])])
    setModerateurs(responsable)
  }

  function basculerMembre(id) {
    const retire = membres.includes(id)
    setMembres((avant) => (retire ? avant.filter((x) => x !== id) : [...avant, id]))
    if (retire) setModerateurs((avant) => avant.filter((x) => x !== id)) // un·e modérateur·rice doit être membre
  }
  const basculerModerateur = (id) => setModerateurs((avant) => (avant.includes(id) ? avant.filter((x) => x !== id) : [...avant, id]))

  async function creer(e) {
    e.preventDefault()
    setEnvoi(true)
    const reponse = await creerCanal(moi.id, nom, membres, moderateurs, idGroupe ? Number(idGroupe) : null)
    setEnvoi(false)
    setErreurs(reponse.erreurs ?? [])
    if (reponse.ok) onCree(Number(reponse.id))
  }

  return (
    <div className="voile voile-centre" onClick={onFermer}>
      <form className="modale nouveau-groupe" role="dialog" aria-modal="true" aria-labelledby="titre-canal"
        onClick={(e) => e.stopPropagation()} onSubmit={creer}>
        <div className="modale-entete">
          <h2 id="titre-canal">Nouveau canal</h2>
          <button type="button" className="bouton-icone" onClick={onFermer} aria-label="Fermer"><X size={22} /></button>
        </div>

        <label className="champ">
          <span>Groupe du club (facultatif)</span>
          <select value={idGroupe} onChange={(e) => choisirGroupe(e.target.value)}>
            <option value="">Aucun : canal libre</option>
            {groupes.map((g) => <option key={g.id} value={g.id}>{g.nom}</option>)}
          </select>
        </label>

        <label className="champ">
          <span>Nom du canal</span>
          <input value={nom} onChange={(e) => setNom(e.target.value)} maxLength={100} placeholder="Ex. : Équipe U15" />
        </label>

        <div className="champ">
          <span>Membres · {membres.length} · <Shield size={12} /> = modérateur·rice ({moderateurs.length})</span>
          <div className="liste-membres">
            {adherents.map((a) => {
              const id = Number(a.id)
              const membre = membres.includes(id)
              const moderateur = moderateurs.includes(id)
              return (
                <div key={id} className={`membre ${membre ? 'coche' : ''}`}>
                  <button type="button" className="membre-choix" onClick={() => basculerMembre(id)} aria-pressed={membre}>
                    <span className="avatar" aria-hidden="true">{initiales(`${a.prenom} ${a.nom}`)}</span>
                    <span className="membre-nom">{a.prenom} {a.nom}</span>
                    <span className="case" aria-hidden="true">{membre && <Check size={16} />}</span>
                  </button>
                  <button type="button" className={`bouton-icone bouton-modo ${moderateur ? 'actif' : ''}`} disabled={!membre}
                    onClick={() => basculerModerateur(id)} aria-pressed={moderateur}
                    aria-label={`${a.prenom} ${a.nom} modérateur·rice`} title="Modérateur·rice">
                    {moderateur ? <ShieldCheck size={20} /> : <Shield size={20} />}
                  </button>
                </div>
              )
            })}
          </div>
        </div>

        {erreurs.length > 0 && <div className="erreurs" role="alert">{erreurs.map((er) => <p key={er.type + er.detail}>{er.detail}</p>)}</div>}

        <div className="modale-boutons">
          <button type="button" className="bouton-secondaire" onClick={onFermer}>Annuler</button>
          <button type="submit" className="bouton-principal" disabled={envoi}>Créer le canal</button>
        </div>
      </form>
    </div>
  )
}
