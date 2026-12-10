import { useState } from 'react';
import { Link } from 'react-router-dom';
import { FileText, Image, Plus, Search, Landmark, EyeOff } from 'lucide-react';
import { getDocuments } from '../services/documentsService';
import { useRafraichir } from '../utils/useRafraichir';
import { getCurrentUser, nomGroupe, mesGroupes } from '../services/userService';
import { formatDate } from '../utils/format';
import Badge from '../components/Badge';
import IconButton from '../components/IconButton';
import DepotModal from '../components/DepotModal';
import { useToast } from '../components/Toast';

export function libellePortee(doc) {
  if (doc.portee === 'club') return 'Tout le club';
  if (doc.portee === 'groupe') return nomGroupe(doc.groupe);
  return 'Bureau';
}

function estPhoto(doc) {
  const nom = doc.versions[doc.versions.length - 1].nom.toLowerCase();
  return /\.(jpg|jpeg|png)$/.test(nom);
}

export default function ListeDocuments() {
  const user = getCurrentUser();
  const [docs, setDocs] = useState([]);
  const [filtre, setFiltre] = useState('tous');
  const [recherche, setRecherche] = useState('');
  const [depotOuvert, setDepotOuvert] = useState(false);
  const [toast, afficherToast] = useToast();

  async function charger() {
    try {
      setDocs(await getDocuments());
    } catch (err) {
      console.error(err);
    }
  }

  useRafraichir(charger); // toutes les 3 s : les dépôts faits dans l'autre fenêtre apparaissent

  function apresDepot() {
    setDepotOuvert(false);
    charger();
    afficherToast('Document publié');
  }

  // Filtres en haut de la liste : Tous, Club, mes groupes, (Bureau)
  const filtres = [
    { cle: 'tous', texte: 'Tous' },
    { cle: 'club', texte: 'Tout le club' },
    ...mesGroupes(user).map((g) => ({ cle: `g${g.id}`, texte: g.nom })),
    ...(user.role === 'bureau' ? [{ cle: 'bureau', texte: 'Bureau' }] : []),
  ];

  function correspondFiltre(doc) {
    if (filtre === 'tous') return true;
    if (filtre === 'club' || filtre === 'bureau') return doc.portee === filtre;
    return doc.portee === 'groupe' && `g${doc.groupe}` === filtre;
  }

  const officiels = docs.filter((d) => d.officiel);
  const autres = docs
    .filter((d) => !d.officiel)
    .filter(correspondFiltre)
    .filter((d) => d.titre.toLowerCase().includes(recherche.toLowerCase()));

  return (
    <section>
      <div className="titre-page">
        <h1>Documents</h1>
        <IconButton icon={Plus} label="Déposer un document" variant="principal" onClick={() => setDepotOuvert(true)} />
      </div>

      {/* Documents officiels du bureau : toujours en haut */}
      {officiels.length > 0 && (
        <>
          <h2 className="titre-section"><Landmark size={20} /> Documents officiels du bureau</h2>
          <div className="grille-officiels">
            {officiels.map((doc) => (
              <Link key={doc.id} to={`/documents/${doc.id}`} className="carte-officielle">
                <Badge type="officiel">{doc.typeOfficiel}</Badge>
                <strong>{doc.titre}</strong>
                <small>Mis à jour le {formatDate(doc.versions[doc.versions.length - 1].date)}</small>
              </Link>
            ))}
          </div>
        </>
      )}

      <h2>Tous les documents</h2>

      <div className="chips">
        {filtres.map((f) => (
          <button key={f.cle} className={filtre === f.cle ? 'chip actif' : 'chip'} onClick={() => setFiltre(f.cle)}>
            {f.texte}
          </button>
        ))}
      </div>

      <div className="recherche">
        <Search size={18} />
        <input placeholder="Rechercher un document" value={recherche} onChange={(e) => setRecherche(e.target.value)} />
      </div>

      {autres.length === 0 && <p className="aide">Aucun document.</p>}

      <ul className="liste">
        {autres.map((doc) => {
          const derniere = doc.versions[doc.versions.length - 1];
          const Icone = estPhoto(doc) ? Image : FileText;
          return (
            <li key={doc.id}>
              <Link to={`/documents/${doc.id}`} className="ligne-doc">
                <Icone size={24} className="icone-doc" />
                <div className="ligne-texte">
                  <strong>{doc.titre}</strong>
                  <small>v{derniere.numero} · {formatDate(derniere.date)} · {derniere.auteur}</small>
                </div>
                {doc.masque && <Badge type="danger"><EyeOff size={12} /> Masqué</Badge>}
                <Badge type="info">{libellePortee(doc)}</Badge>
              </Link>
            </li>
          );
        })}
      </ul>

      {depotOuvert && <DepotModal user={user} onClose={() => setDepotOuvert(false)} onDepose={apresDepot} />}
      {toast}
    </section>
  );
}
