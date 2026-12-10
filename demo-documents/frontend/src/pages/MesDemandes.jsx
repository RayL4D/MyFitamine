import { useState } from 'react';
import { getMesDemandes } from '../services/documentsService';
import { useRafraichir } from '../utils/useRafraichir';
import { formatDate } from '../utils/format';
import Badge from '../components/Badge';
import { MOTIFS } from '../components/DemandeModal';

export const STATUTS = {
  en_attente: { texte: 'En attente', type: 'attente' },
  refusee: { texte: 'Refusée', type: 'danger' },
  acceptee: { texte: 'Acceptée', type: 'ok' },
  corrigee: { texte: 'Corrigée', type: 'info' },
  cloturee: { texte: 'Clôturée', type: 'neutre' },
};

// Titre affiché devant la réponse du bureau, selon le statut
export function libelleReponse(statut) {
  return {
    acceptee: 'Document supprimé par le bureau — motif :',
    refusee: 'Demande refusée par le bureau — explication :',
    corrigee: 'Version corrigée :',
    cloturee: 'Clôturée :',
  }[statut] || 'Réponse :';
}

export default function MesDemandes() {
  const [demandes, setDemandes] = useState([]);

  // toutes les 3 s : la réponse du bureau apparaît sans recharger
  useRafraichir(() => getMesDemandes().then(setDemandes).catch(console.error));

  return (
    <section>
      <h1>Mes demandes de suppression</h1>

      {demandes.length === 0 && <p className="aide">Tu n'as fait aucune demande.</p>}

      <ul className="liste">
        {demandes.map((d) => (
          <li key={d.id} className="carte">
            <div className="carte-entete">
              <strong>{d.docTitre}</strong>
              <div className="badges">
                {d.enRetard && <Badge type="danger">En retard</Badge>}
                <Badge type={STATUTS[d.statut].type}>{STATUTS[d.statut].texte}</Badge>
              </div>
            </div>
            <small>{MOTIFS[d.motif]} · envoyée le {formatDate(d.date)}</small>
            <p>{d.explication}</p>
            {d.statut === 'en_attente' && (
              <small>
                {d.enRetard
                  ? 'Le délai de 7 jours est dépassé : le président du club a été prévenu.'
                  : `Le bureau doit répondre avant le ${formatDate(d.dateLimite)}.`}
              </small>
            )}
            {d.reponse && (
              <p className={d.statut === 'acceptee' ? 'reponse-bureau supprime' : 'reponse-bureau'}>
                <strong>{libelleReponse(d.statut)}</strong> {d.reponse}
              </p>
            )}
          </li>
        ))}
      </ul>
    </section>
  );
}
