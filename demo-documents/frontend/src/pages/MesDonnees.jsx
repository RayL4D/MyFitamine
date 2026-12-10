import { Lock } from 'lucide-react';
import { getCurrentUser, libelleRole, nomGroupe } from '../services/userService';
import Badge from '../components/Badge';

// Lecture seule : les données viennent du module Adhésions
export default function MesDonnees() {
  const user = getCurrentUser();

  return (
    <section>
      <h1>Mes données</h1>

      <div className="carte fiche">
        <div className="ligne-fiche"><span>Nom</span><strong>{user.nom}</strong></div>
        <div className="ligne-fiche"><span>Rôle</span><strong>{libelleRole(user.role)}</strong></div>
        <div className="ligne-fiche">
          <span>Groupes</span>
          <strong>{user.groupes.length > 0 ? user.groupes.map(nomGroupe).join(', ') : '—'}</strong>
        </div>
        <div className="ligne-fiche">
          <span>Droit à l'image</span>
          {user.droitImage ? <Badge type="ok">Accordé</Badge> : <Badge type="danger">Refusé</Badge>}
        </div>
      </div>

      <p className="info lecture-seule">
        <Lock size={16} /> Le droit à l'image est donné à l'inscription. Pour le modifier, contacte le bureau.
      </p>
    </section>
  );
}
