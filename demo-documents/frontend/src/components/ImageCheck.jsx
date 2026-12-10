import { useEffect, useState } from 'react';
import { Camera, ShieldCheck } from 'lucide-react';
import { personnesSansDroitImage } from '../services/documentsService';
import Badge from './Badge';

// Vérification du droit à l'image, affichée quand le fichier est une photo.
// La liste vient du serveur (membres de l'espace choisi sans droit à l'image).
export default function ImageCheck({ portee, groupe, confirme, onChange }) {
  const [personnes, setPersonnes] = useState(null);

  useEffect(() => {
    setPersonnes(null);
    personnesSansDroitImage(portee, groupe).then(setPersonnes).catch(() => setPersonnes([]));
  }, [portee, groupe]);

  if (personnes === null) return <p className="aide">Vérification du droit à l'image…</p>;

  if (personnes.length === 0) {
    return (
      <div className="bloc ok">
        <ShieldCheck size={20} />
        <span>Toutes les personnes de cet espace ont donné leur droit à l'image.</span>
      </div>
    );
  }

  return (
    <div className="bloc attention">
      <div className="bloc-titre">
        <Camera size={20} />
        <strong>Droit à l'image — {personnes.length} personne{personnes.length > 1 ? 's' : ''} sans accord</strong>
      </div>

      <ul className="liste-personnes">
        {personnes.map((p) => (
          <li key={p.id}>
            {p.nom} {p.mineur && <Badge type="neutre">Mineur</Badge>}
          </li>
        ))}
      </ul>

      <label className="case">
        <input type="checkbox" checked={confirme} onChange={(e) => onChange(e.target.checked)} />
        Aucune de ces personnes n'est reconnaissable sur la photo (absente ou floutée)
      </label>
      <small>Si l'une d'elles apparaît, floutez son visage ci-dessous avant de publier.</small>
    </div>
  );
}
