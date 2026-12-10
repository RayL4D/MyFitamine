import { useEffect, useState } from 'react'
import { Check, Search, X } from 'lucide-react'
import { creerGroupe, getAdherentsMessagerie } from './api'
import { initiales } from './outils'

const sansAccents = (texte) => texte.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()

/* ---------- Fenêtre « Nouveau groupe de discussion » : un nom + les membres ---------- */
export default function NouveauGroupe({ moi, onFermer, onCree }) {
  const [adherents, setAdherents] = useState([])
  const [nom, setNom] = useState('')
  const [recherche, setRecherche] = useState('')
  const [choisis, setChoisis] = useState([])
  const [erreurs, setErreurs] = useState([])
  const [envoi, setEnvoi] = useState(false)

  useEffect(() => {
    getAdherentsMessagerie().then((liste) => setAdherents(liste.filter((a) => Number(a.id) !== moi.id)))
  }, [moi.id])

  useEffect(() => {
    const surTouche = (e) => { if (e.key === 'Escape') onFermer() }
    window.addEventListener('keydown', surTouche)
    return () => window.removeEventListener('keydown', surTouche)
  }, [onFermer])

  const basculer = (id) => setChoisis((avant) => (avant.includes(id) ? avant.filter((x) => x !== id) : [...avant, id]))
  const visibles = adherents.filter((a) => sansAccents(`${a.prenom} ${a.nom}`).includes(sansAccents(recherche.trim())))

  async function creer(e) {
    e.preventDefault()
    setEnvoi(true)
    const reponse = await creerGroupe(moi.id, nom, choisis)
    setEnvoi(false)
    setErreurs(reponse.erreurs ?? [])
    if (reponse.ok) onCree(Number(reponse.id))
  }

  return (
    <div className="voile voile-centre" onClick={onFermer}>
      <form className="modale nouveau-groupe" role="dialog" aria-modal="true" aria-labelledby="titre-groupe"
        onClick={(e) => e.stopPropagation()} onSubmit={creer}>
        <div className="modale-entete">
          <h2 id="titre-groupe">Nouveau groupe de discussion</h2>
          <button type="button" className="bouton-icone" onClick={onFermer} aria-label="Fermer"><X size={22} /></button>
        </div>

        <label className="champ">
          <span>Nom du groupe</span>
          <input value={nom} onChange={(e) => setNom(e.target.value)} maxLength={100} placeholder="Ex. : Covoiturage U15" autoFocus />
        </label>

        <div className="champ">
          <span>Membres · {choisis.length} choisi·e{choisis.length > 1 ? 's' : ''} (vous en faites partie d'office)</span>
          <div className="recherche">
            <Search size={16} aria-hidden="true" />
            <input value={recherche} onChange={(e) => setRecherche(e.target.value)} placeholder="Rechercher une personne" aria-label="Rechercher une personne" />
          </div>
          <div className="liste-membres">
            {visibles.map((a) => {
              const id = Number(a.id)
              const coche = choisis.includes(id)
              return (
                <button type="button" key={id} className={`membre ${coche ? 'coche' : ''}`} onClick={() => basculer(id)} aria-pressed={coche}>
                  <span className="avatar" aria-hidden="true">{initiales(`${a.prenom} ${a.nom}`)}</span>
                  <span className="membre-nom">{a.prenom} {a.nom}</span>
                  <span className="case" aria-hidden="true">{coche && <Check size={16} />}</span>
                </button>
              )
            })}
            {visibles.length === 0 && <p className="vide">Personne ne correspond.</p>}
          </div>
        </div>

        {erreurs.length > 0 && <div className="erreurs" role="alert">{erreurs.map((er) => <p key={er.type + er.detail}>{er.detail}</p>)}</div>}

        <div className="modale-boutons">
          <button type="button" className="bouton-secondaire" onClick={onFermer}>Annuler</button>
          <button type="submit" className="bouton-principal" disabled={envoi}>Créer le groupe</button>
        </div>
      </form>
    </div>
  )
}
