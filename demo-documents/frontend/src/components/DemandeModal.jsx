import { useState } from 'react';
import { Send } from 'lucide-react';
import Modal from './Modal';
import IconButton from './IconButton';
import { demanderSuppression } from '../services/documentsService';

export const MOTIFS = {
  erreur: 'Document erroné',
  obsolete: 'Document obsolète',
  donnees_personnelles: 'Contient mes données personnelles',
  image: "Problème de droit à l'image",
  autre: 'Autre',
};

export default function DemandeModal({ user, doc, onClose, onEnvoye }) {
  const [motif, setMotif] = useState('');
  const [explication, setExplication] = useState('');
  const [erreur, setErreur] = useState('');

  async function envoyer(e) {
    e.preventDefault();
    setErreur('');
    try {
      await demanderSuppression(user, doc, motif, explication);
      onEnvoye();
    } catch (err) {
      setErreur(err.message);
    }
  }

  return (
    <Modal titre="Demander la suppression" onClose={onClose}>
      <form onSubmit={envoyer} className="formulaire">
        <p className="info">
          Le bureau décide sous 7 jours. Le document reste visible en attendant.
        </p>

        <label>
          Motif
          <select value={motif} onChange={(e) => setMotif(e.target.value)}>
            <option value="">— Choisir —</option>
            {Object.entries(MOTIFS).map(([cle, texte]) => (
              <option key={cle} value={cle}>{texte}</option>
            ))}
          </select>
        </label>

        <label>
          Explication
          <textarea rows={4} value={explication} onChange={(e) => setExplication(e.target.value)} />
          <small className={explication.trim().length < 10 ? 'compteur rouge' : 'compteur'}>
            {explication.trim().length} / 10 caractères minimum
          </small>
        </label>

        {erreur && <p className="erreur" role="alert">{erreur}</p>}

        <div className="actions">
          <IconButton icon={Send} label="Envoyer la demande" type="submit" variant="principal" />
        </div>
      </form>
    </Modal>
  );
}
