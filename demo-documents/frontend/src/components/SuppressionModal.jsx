import { useState } from 'react';
import { Trash2 } from 'lucide-react';
import Modal from './Modal';
import IconButton from './IconButton';
import { supprimerDirectement } from '../services/documentsService';

// Le bureau supprime directement un document (motif obligatoire, corbeille 30 jours)
export default function SuppressionModal({ user, doc, onClose, onSupprime }) {
  const [motif, setMotif] = useState('');
  const [erreur, setErreur] = useState('');

  async function valider(e) {
    e.preventDefault();
    setErreur('');
    try {
      await supprimerDirectement(user, doc.id, motif);
      onSupprime();
    } catch (err) {
      setErreur(err.message);
    }
  }

  return (
    <Modal titre="Supprimer le document" onClose={onClose}>
      <form onSubmit={valider} className="formulaire">
        <p className="info">
          « {doc.titre} » ira dans la corbeille pendant 30 jours. Vous pourrez le restaurer.
        </p>
        <label>
          Motif (écrit dans le journal)
          <textarea rows={3} value={motif} onChange={(e) => setMotif(e.target.value)} />
        </label>
        {erreur && <p className="erreur" role="alert">{erreur}</p>}
        <div className="actions">
          <IconButton icon={Trash2} label="Mettre à la corbeille" type="submit" variant="danger" />
        </div>
      </form>
    </Modal>
  );
}
