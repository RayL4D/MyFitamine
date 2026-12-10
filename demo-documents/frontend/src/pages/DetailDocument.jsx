import { useState } from 'react';
import { useParams, Link, useNavigate } from 'react-router-dom';
import { ArrowLeft, Download, Trash2, Upload, ShieldCheck, Clock } from 'lucide-react';
import { getDocument, telecharger } from '../services/documentsService';
import { getCurrentUser } from '../services/userService';
import { formatDate } from '../utils/format';
import { useRafraichir } from '../utils/useRafraichir';
import AccesRefuse from '../components/AccesRefuse';
import Badge from '../components/Badge';
import IconButton from '../components/IconButton';
import DemandeModal, { MOTIFS } from '../components/DemandeModal';
import VersionModal from '../components/VersionModal';
import SuppressionModal from '../components/SuppressionModal';
import { useToast } from '../components/Toast';
import { libellePortee } from './ListeDocuments';

export default function DetailDocument() {
  const { id } = useParams();
  const user = getCurrentUser();
  const navigate = useNavigate();
  const [doc, setDoc] = useState(null);
  const [erreur, setErreur] = useState('');
  const [modal, setModal] = useState(null); // 'demande' | 'version' | 'suppression' | null
  const [toast, afficherToast] = useToast();

  async function charger() {
    try {
      setDoc(await getDocument(user, Number(id)));
      setErreur('');
    } catch (err) {
      setErreur(err.message);
    }
  }

  useRafraichir(charger, [id]); // toutes les 3 s : nouvelle version, suppression… visibles tout de suite

  async function telechargerVersion(version) {
    try {
      await telecharger(doc.id, version);
    } catch (err) {
      afficherToast(err.message);
    }
  }

  if (erreur === '403') return <AccesRefuse />;
  if (erreur === '404') return <p className="aide">Ce document n'existe pas ou a été supprimé.</p>;
  if (erreur) return <p className="erreur">{erreur}</p>;
  if (!doc) return <p className="aide">Chargement…</p>;

  const versions = [...doc.versions].reverse(); // la plus récente en premier
  const enAttente = (doc.demandesEnCours || []).filter((d) => d.statut === 'en_attente');

  return (
    <section>
      <Link to="/documents" className="lien-retour"><ArrowLeft size={18} /> Retour aux documents</Link>

      <div className="titre-page">
        <div>
          <h1>{doc.titre}</h1>
          <div className="badges">
            {doc.officiel && <Badge type="officiel">{doc.typeOfficiel}</Badge>}
            <Badge type="info">{libellePortee(doc)}</Badge>
            {doc.masque && <Badge type="danger">Masqué (données personnelles)</Badge>}
          </div>
        </div>
        <div className="actions">
          <IconButton icon={Download} label="Télécharger" onClick={() => telechargerVersion(versions[0])} />
          {doc.peutGerer && <IconButton icon={Upload} label="Publier une nouvelle version" onClick={() => setModal('version')} />}
          {user.role === 'bureau' ? (
            <IconButton icon={Trash2} label="Supprimer le document" variant="danger" onClick={() => setModal('suppression')} />
          ) : (
            <IconButton icon={Trash2} label="Demander la suppression" variant="danger" onClick={() => setModal('demande')} />
          )}
        </div>
      </div>

      {/* Bandeau visible par le responsable / le bureau quand une demande est en cours */}
      {enAttente.length > 0 && (
        <div className="bloc attention">
          <div className="bloc-titre"><Clock size={20} /> <strong>Demande de suppression en cours</strong></div>
          {enAttente.map((d) => (
            <p key={d.id}>
              {d.demandeur} — {MOTIFS[d.motif]} : « {d.explication} »
            </p>
          ))}
          {user.role !== 'bureau' && <small>Vous pouvez publier une version corrigée : le bureau sera prévenu.</small>}
        </div>
      )}

      <h2>Versions</h2>
      <table className="tableau">
        <thead>
          <tr><th>Version</th><th>Fichier</th><th>Déposé par</th><th>Date</th><th>Commentaire</th><th></th></tr>
        </thead>
        <tbody>
          {versions.map((v, i) => (
            <tr key={v.numero}>
              <td>v{v.numero} {i === 0 && <Badge type="ok">Actuelle</Badge>}</td>
              <td>
                {v.nom}
                {v.imageVerifiee && (
                  <small className="verifie"><ShieldCheck size={14} /> Droit à l'image vérifié par {v.imageVerifiee.par}</small>
                )}
              </td>
              <td>{v.auteur}</td>
              <td>{formatDate(v.date)}</td>
              <td>{v.commentaire || '—'}</td>
              <td><IconButton icon={Download} label={`Télécharger la v${v.numero}`} onClick={() => telechargerVersion(v)} /></td>
            </tr>
          ))}
        </tbody>
      </table>

      {modal === 'demande' && (
        <DemandeModal
          user={user}
          doc={doc}
          onClose={() => setModal(null)}
          onEnvoye={() => {
            setModal(null);
            afficherToast('Demande envoyée au bureau');
          }}
        />
      )}

      {modal === 'version' && (
        <VersionModal
          user={user}
          doc={doc}
          demandeEnCours={enAttente.length > 0}
          onClose={() => setModal(null)}
          onPubliee={() => {
            setModal(null);
            charger();
            afficherToast('Nouvelle version publiée');
          }}
        />
      )}

      {modal === 'suppression' && (
        <SuppressionModal user={user} doc={doc} onClose={() => setModal(null)} onSupprime={() => navigate('/bureau')} />
      )}
      {toast}
    </section>
  );
}
