import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Trash2, X, RotateCcw, Send, Eye, CheckCheck, AlertTriangle } from 'lucide-react';
import {
  getDemandes, refuser, supprimer, cloturer, getCorbeille, restaurer, getJournal,
  DUREE_CORBEILLE,
} from '../services/documentsService';
import { getCurrentUser } from '../services/userService';
import { formatDate, plusJours } from '../utils/format';
import AccesRefuse from '../components/AccesRefuse';
import Badge from '../components/Badge';
import IconButton from '../components/IconButton';
import { useToast } from '../components/Toast';
import { useRafraichir } from '../utils/useRafraichir';
import { MOTIFS } from '../components/DemandeModal';
import { STATUTS, libelleReponse } from './MesDemandes';

export default function Bureau() {
  const user = getCurrentUser();
  const [onglet, setOnglet] = useState('demandes');
  const [demandes, setDemandes] = useState([]);
  const [corbeille, setCorbeille] = useState([]);
  const [journal, setJournal] = useState([]);
  // Réponse en cours d'écriture : { id: id de la demande, type: 'refus' | 'suppression' }
  const [reponseEnCours, setReponseEnCours] = useState(null);
  const [reponse, setReponse] = useState('');
  const [erreur, setErreur] = useState('');
  const [toast, afficherToast] = useToast();

  async function charger() {
    if (user.role !== 'bureau') return;
    try {
      setDemandes(await getDemandes());
      setCorbeille(await getCorbeille());
      setJournal(await getJournal());
    } catch (err) {
      console.error(err);
    }
  }

  useRafraichir(charger); // toutes les 3 s : les nouvelles demandes arrivent toutes seules

  if (user.role !== 'bureau') return <AccesRefuse />;

  async function action(fonction, message) {
    try {
      await fonction();
      afficherToast(message);
    } catch (err) {
      alert(err.message);
    }
    charger();
  }

  function ouvrirReponse(id, type) {
    setReponseEnCours({ id, type });
    setReponse('');
    setErreur('');
  }

  // Refus ou suppression : dans les deux cas, le texte est envoyé au demandeur
  async function validerReponse() {
    setErreur('');
    const { id, type } = reponseEnCours;
    try {
      if (type === 'refus') {
        await refuser(user, id, reponse);
        afficherToast('Refus envoyé au demandeur');
      } else {
        await supprimer(user, id, reponse);
        afficherToast('Document mis à la corbeille, motif envoyé au demandeur');
      }
      setReponseEnCours(null);
      setReponse('');
      charger();
    } catch (err) {
      setErreur(err.message);
    }
  }

  // À traiter : en attente (les retards en premier) + corrigées
  const aTraiter = demandes
    .filter((d) => d.statut === 'en_attente' || d.statut === 'corrigee')
    .sort((a, b) => Number(b.enRetard) - Number(a.enRetard));
  const traitees = demandes.filter((d) => ['refusee', 'acceptee', 'cloturee'].includes(d.statut));
  const nbRetard = aTraiter.filter((d) => d.enRetard).length;

  return (
    <section>
      <h1>Espace bureau</h1>

      {nbRetard > 0 && (
        <div className="bloc danger">
          <div className="bloc-titre">
            <AlertTriangle size={20} />
            <strong>{nbRetard} demande{nbRetard > 1 ? 's' : ''} en retard (plus de 7 jours) — le président a été prévenu</strong>
          </div>
        </div>
      )}

      <div className="onglets" role="tablist">
        <button className={onglet === 'demandes' ? 'actif' : ''} onClick={() => setOnglet('demandes')}>
          Demandes ({aTraiter.length})
        </button>
        <button className={onglet === 'corbeille' ? 'actif' : ''} onClick={() => setOnglet('corbeille')}>
          Corbeille ({corbeille.length})
        </button>
        <button className={onglet === 'journal' ? 'actif' : ''} onClick={() => setOnglet('journal')}>
          Journal
        </button>
      </div>

      {/* ---------- Onglet Demandes ---------- */}
      {onglet === 'demandes' && (
        <>
          {aTraiter.length === 0 && <p className="aide">Aucune demande à traiter.</p>}
          <ul className="liste">
            {aTraiter.map((d) => (
              <li key={d.id} className={d.enRetard ? 'carte carte-retard' : 'carte'}>
                <div className="carte-entete">
                  <div>
                    <strong>{d.docTitre}</strong>
                    <div className="badges">
                      {d.enRetard && <Badge type="danger">En retard</Badge>}
                      {d.enRetard && d.motif === 'donnees_personnelles' && <Badge type="danger">Document masqué</Badge>}
                      <Badge type={STATUTS[d.statut].type}>{STATUTS[d.statut].texte}</Badge>
                    </div>
                  </div>
                  <div className="actions">
                    <Link to={`/documents/${d.docId}`} className="icon-btn" title="Voir le document" aria-label="Voir le document">
                      <Eye size={20} />
                    </Link>
                    {d.statut === 'corrigee' ? (
                      <IconButton icon={CheckCheck} label="Clôturer la demande" variant="principal"
                        onClick={() => action(() => cloturer(user, d.id), 'Demande clôturée')} />
                    ) : (
                      <IconButton icon={X} label="Refuser" onClick={() => ouvrirReponse(d.id, 'refus')} />
                    )}
                    <IconButton icon={Trash2} label="Supprimer le document" variant="danger"
                      onClick={() => ouvrirReponse(d.id, 'suppression')} />
                  </div>
                </div>

                <small>
                  Demandé par {d.demandeur} le {formatDate(d.date)} · {MOTIFS[d.motif]} · réponse avant le {formatDate(d.dateLimite)}
                </small>
                <p>« {d.explication} »</p>
                {d.statut === 'corrigee' && <p className="reponse-bureau">{d.reponse}</p>}

                {reponseEnCours?.id === d.id && (
                  <div className={reponseEnCours.type === 'suppression' ? 'formulaire bloc attention' : 'formulaire'}>
                    <label>
                      {reponseEnCours.type === 'refus'
                        ? 'Explication du refus (envoyée au demandeur)'
                        : 'Motif de la suppression (envoyé au demandeur)'}
                      <textarea rows={3} value={reponse} onChange={(e) => setReponse(e.target.value)} />
                    </label>
                    {reponseEnCours.type === 'suppression' && (
                      <small>Le document ira dans la corbeille pendant 30 jours.</small>
                    )}
                    {erreur && <p className="erreur" role="alert">{erreur}</p>}
                    <div className="actions">
                      <IconButton icon={X} label="Annuler" onClick={() => setReponseEnCours(null)} />
                      {reponseEnCours.type === 'refus' ? (
                        <IconButton icon={Send} label="Envoyer le refus" variant="principal" onClick={validerReponse} />
                      ) : (
                        <IconButton icon={Trash2} label="Supprimer et envoyer le motif" variant="danger" onClick={validerReponse} />
                      )}
                    </div>
                  </div>
                )}
              </li>
            ))}
          </ul>

          {traitees.length > 0 && (
            <>
              <h2>Demandes traitées</h2>
              <ul className="liste">
                {traitees.map((d) => (
                  <li key={d.id} className="carte">
                    <div className="carte-entete">
                      <strong>{d.docTitre}</strong>
                      <Badge type={STATUTS[d.statut].type}>{STATUTS[d.statut].texte}</Badge>
                    </div>
                    <small>{d.demandeur} · {MOTIFS[d.motif]}</small>
                    {d.reponse && (
                      <p className="reponse-bureau"><strong>{libelleReponse(d.statut)}</strong> {d.reponse}</p>
                    )}
                  </li>
                ))}
              </ul>
            </>
          )}
        </>
      )}

      {/* ---------- Onglet Corbeille ---------- */}
      {onglet === 'corbeille' && (
        <>
          <p className="info">Les documents restent {DUREE_CORBEILLE} jours dans la corbeille. Seul le bureau peut les restaurer.</p>
          {corbeille.length === 0 && <p className="aide">La corbeille est vide.</p>}
          <ul className="liste">
            {corbeille.map((doc) => (
              <li key={doc.id} className="carte carte-entete">
                <div>
                  <strong>{doc.titre}</strong>
                  <br />
                  <small>
                    Supprimé le {formatDate(doc.dateSuppression)} · suppression définitive le {formatDate(plusJours(doc.dateSuppression, DUREE_CORBEILLE))}
                  </small>
                </div>
                <IconButton icon={RotateCcw} label="Restaurer" variant="principal"
                  onClick={() => action(() => restaurer(user, doc.id), 'Document restauré')} />
              </li>
            ))}
          </ul>
        </>
      )}

      {/* ---------- Onglet Journal ---------- */}
      {onglet === 'journal' && (
        <table className="tableau">
          <thead>
            <tr><th>Date</th><th>Qui</th><th>Action</th><th>Document</th></tr>
          </thead>
          <tbody>
            {journal.map((j) => (
              <tr key={j.id}>
                <td>{j.date}</td>
                <td>{j.user}</td>
                <td>{j.action}</td>
                <td>{j.doc}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}

      {toast}
    </section>
  );
}
