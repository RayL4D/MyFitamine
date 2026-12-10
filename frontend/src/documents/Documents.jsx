import { useEffect, useState } from 'react'
import { FileText, Inbox, ShieldCheck, UserRound } from 'lucide-react'
import { choisirAdherent, getAdherentsDemo } from './api.js'
import { DetailDocument, EspaceBureau, ListeDocuments, MesDemandes, MesDonnees } from './Ecrans.jsx'
import { libelleRole, nomComplet } from './outils.js'
import './Documents.css'

// Profil mémorisé pour CETTE fenêtre (sessionStorage) : on peut ouvrir Kevin dans une fenêtre et Julie dans une autre
const CLE_ADHERENT = 'myfitamine.documents.adherentId'
const ADHERENT_PAR_DEFAUT = 3 // Kevin Simon, simple membre des Seniors (DemoSocle)

function adherentInitial() {
  try {
    return Number(sessionStorage.getItem(CLE_ADHERENT)) || ADHERENT_PAR_DEFAUT
  } catch {
    return ADHERENT_PAR_DEFAUT
  }
}

/* Point d'entrée de la partie Documents (déclaré dans src/parties.js) */
export default function Documents() {
  const [adherents, setAdherents] = useState([])
  const [groupes, setGroupes] = useState([])
  const [idAdherent, setIdAdherent] = useState(adherentInitial)
  const [ecran, setEcran] = useState('liste') // liste | detail | demandes | donnees | bureau
  const [idDocument, setIdDocument] = useState(null)
  const [erreur, setErreur] = useState(null)

  // Le profil choisi est envoyé avec chaque appel (en-tête X-Adherent-Id)
  choisirAdherent(idAdherent)
  const moi = adherents.find((a) => a.id === idAdherent)

  useEffect(() => {
    getAdherentsDemo()
      .then((d) => { setAdherents(d.adherents); setGroupes(d.groupes) })
      .catch((e) => setErreur(e.message))
  }, [])

  function changerAdherent(id) {
    setIdAdherent(id)
    try {
      sessionStorage.setItem(CLE_ADHERENT, String(id))
    } catch {
      // stockage indisponible : le choix vaut pour cette visite seulement
    }
    setEcran('liste')
  }

  function ouvrir(id) {
    setIdDocument(id)
    setEcran(id ? 'detail' : 'liste')
  }

  const onglets = [
    { id: 'liste', texte: 'Documents', icone: FileText },
    { id: 'demandes', texte: 'Mes demandes', icone: Inbox },
    { id: 'donnees', texte: 'Mes données', icone: UserRound },
    ...(moi?.estBureau ? [{ id: 'bureau', texte: 'Bureau', icone: ShieldCheck }] : []),
  ]

  return (
    <div className="doc">
      <div className="doc-compte">
        <label htmlFor="doc-adherent">Connecté en tant que</label>
        <select id="doc-adherent" value={idAdherent} onChange={(e) => changerAdherent(Number(e.target.value))}>
          {adherents.map((a) => (
            <option key={a.id} value={a.id}>{nomComplet(a)} — {libelleRole(a)}</option>
          ))}
        </select>
      </div>

      <nav className="doc-navigation" aria-label="Partie Documents">
        {onglets.map((o) => (
          <button key={o.id} className={ecran === o.id || (o.id === 'liste' && ecran === 'detail') ? 'doc-actif' : ''}
            onClick={() => setEcran(o.id)}>
            <o.icone size={18} /> {o.texte}
          </button>
        ))}
      </nav>

      <div className="doc-page">
        {erreur && <p className="doc-erreur">{erreur}</p>}
        {!moi && !erreur && <p className="doc-aide">Chargement…</p>}
        {moi && ecran === 'liste' && <ListeDocuments moi={moi} groupes={groupes} onOuvrir={ouvrir} />}
        {moi && ecran === 'detail' && <DetailDocument moi={moi} groupes={groupes} idDocument={idDocument} onRetour={() => ouvrir(null)} />}
        {moi && ecran === 'demandes' && <MesDemandes moi={moi} />}
        {moi && ecran === 'donnees' && <MesDonnees moi={moi} groupes={groupes} />}
        {moi && ecran === 'bureau' && <EspaceBureau moi={moi} onOuvrir={ouvrir} />}
      </div>
    </div>
  )
}
