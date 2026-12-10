import { useState } from 'react';
import { Upload } from 'lucide-react';
import Modal from './Modal';
import IconButton from './IconButton';
import ImageCheck from './ImageCheck';
import FloutageVisages from './FloutageVisages';
import { deposer, estImage, TYPES_OFFICIELS } from '../services/documentsService';
import { mesGroupes } from '../services/userService';

export default function DepotModal({ user, onClose, onDepose }) {
  const groupes = mesGroupes(user);
  const estBureau = user.role === 'bureau';

  const [titre, setTitre] = useState('');
  const [portee, setPortee] = useState(groupes.length > 0 ? 'groupe' : 'club');
  const [groupe, setGroupe] = useState(groupes[0]?.id ?? null);
  const [fichier, setFichier] = useState(null);
  const [officiel, setOfficiel] = useState(false);
  const [typeOfficiel, setTypeOfficiel] = useState(TYPES_OFFICIELS[0]);
  const [sansSante, setSansSante] = useState(false);
  const [confirmationImage, setConfirmationImage] = useState(false);
  const [fichierFloute, setFichierFloute] = useState(null); // photo floutée (ou null)
  const [erreur, setErreur] = useState('');

  async function envoyer(e) {
    e.preventDefault();
    setErreur('');
    try {
      await deposer(user, { titre, portee, groupe, fichier: fichierFloute || fichier, officiel, typeOfficiel, sansSante, confirmationImage });
      onDepose();
    } catch (err) {
      setErreur(err.message);
    }
  }

  return (
    <Modal titre="Déposer un document" onClose={onClose}>
      <form onSubmit={envoyer} className="formulaire">
        <label>
          Titre
          <input value={titre} onChange={(e) => setTitre(e.target.value)} placeholder="Ex : Planning des matchs" />
        </label>

        <label>
          Qui peut voir ce document ?
          <select value={portee} onChange={(e) => { setPortee(e.target.value); setConfirmationImage(false); }}>
            {groupes.length > 0 && <option value="groupe">Un groupe</option>}
            <option value="club">Tout le club{estBureau ? '' : ' (photos uniquement)'}</option>
            {estBureau && <option value="bureau">Bureau uniquement</option>}
          </select>
        </label>

        {portee === 'groupe' && (
          <label>
            Groupe
            <select value={groupe ?? ''} onChange={(e) => { setGroupe(Number(e.target.value)); setConfirmationImage(false); }}>
              {groupes.map((g) => (
                <option key={g.id} value={g.id}>{g.nom}</option>
              ))}
            </select>
          </label>
        )}

        <label>
          Fichier (PDF, Word, ODT, JPG, PNG — 20 Mo max)
          <input type="file" onChange={(e) => { setFichier(e.target.files[0] || null); setFichierFloute(null); setConfirmationImage(false); }} />
        </label>

        {estImage(fichier) && (
          <ImageCheck portee={portee} groupe={groupe} confirme={confirmationImage} onChange={setConfirmationImage} />
        )}

        {estImage(fichier) && <FloutageVisages fichier={fichier} onChange={setFichierFloute} />}

        {estBureau && (
          <>
            <label className="case">
              <input type="checkbox" checked={officiel} onChange={(e) => setOfficiel(e.target.checked)} />
              Document officiel du bureau (mis en avant pour tous)
            </label>
            {officiel && (
              <label>
                Type de document officiel
                <select value={typeOfficiel} onChange={(e) => setTypeOfficiel(e.target.value)}>
                  {TYPES_OFFICIELS.map((t) => <option key={t}>{t}</option>)}
                </select>
              </label>
            )}
          </>
        )}

        <label className="case">
          <input type="checkbox" checked={sansSante} onChange={(e) => setSansSante(e.target.checked)} />
          Ce document ne contient pas de données médicales
        </label>

        {erreur && <p className="erreur" role="alert">{erreur}</p>}

        <div className="actions">
          <IconButton icon={Upload} label="Déposer" type="submit" variant="principal" />
        </div>
      </form>
    </Modal>
  );
}
