import { Link } from 'react-router-dom';
import { Lock, ArrowLeft } from 'lucide-react';

export default function AccesRefuse() {
  return (
    <div className="vide">
      <Lock size={48} />
      <h1>Accès refusé</h1>
      <p>Vous n'avez pas accès à ce document.</p>
      <Link to="/documents" className="lien-retour"><ArrowLeft size={18} /> Retour aux documents</Link>
    </div>
  );
}
