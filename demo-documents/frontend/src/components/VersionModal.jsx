import { useState } from 'react';
import { Upload } from 'lucide-react';
import Modal from './Modal';
import IconButton from './IconButton';
import ImageCheck from './ImageCheck';
import FloutageVisages from './FloutageVisages';
import { nouvelleVersion, estImage } from '../services/documentsService';

export default function VersionModal({ user, doc, demandeEnCours, onClose, onPubliee }) {
  const [fichier, setFichier] = useState(null);
  const [commentaire, setCommentaire] = useState('');
  const [sansSante, setSansSante] = useState(false);
  const [confirmationImage, setConfirmationImage] = useState(false);
  const [fichierFloute, setFichierFloute] = useState(null); // photo floutée (ou null)
  const [erreur, setErreur] = useState('');

  async function envoyer(e) {
    e.preventDefault();
    setErreur('');
    try {
      await nouvelleVersion(user, doc.id, { fichier: fichierFloute || fichier, commentaire, sansSante, confirmationImage });
      onPubliee();
    } catch (err) {
      setErreur(err.message);
    }
  }

  return (
    <Modal titre={`Nouvelle version (v${doc.versions.length + 1})`} onClose={onClose}>
      <form onSubmit={envoyer} className="formulaire">
        {demandeEnCours && (
          <p className="info">
            Une demande de suppression est en cours. Publier une version corrigée la passe en « Corrigée » : le bureau pourra la clôturer.
          </p>
        )}

        <label>
          Fichier (PDF, Word, ODT, JPG, PNG — 20 Mo max)
          <input type="file" onChange={(e) => { setFichier(e.target.files[0] || null); setFichierFloute(null); setConfirmationImage(false); }} />
        </label>

        {estImage(fichier) && (
          <ImageCheck portee={doc.portee} groupe={doc.groupe} confirme={confirmationImage} onChange={setConfirmationImage} />
        )}

        {estImage(fichier) && <FloutageVisages fichier={fichier} onChange={setFichierFloute} />}

        <label>
          Qu'est-ce qui change ?
          <input value={commentaire} onChange={(e) => setCommentaire(e.target.value)} placeholder="Ex : numéro de téléphone retiré" />
        </label>

        <label className="case">
          <input type="checkbox" checked={sansSante} onChange={(e) => setSansSante(e.target.checked)} />
          Ce document ne contient pas de données médicales
        </label>

        {erreur && <p className="erreur" role="alert">{erreur}</p>}

        <div className="actions">
          <IconButton icon={Upload} label="Publier la version" type="submit" variant="principal" />
        </div>
      </form>
    </Modal>
  );
}
