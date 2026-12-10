import { NavLink, useNavigate } from 'react-router-dom';
import { FileText, Inbox, ShieldCheck, LogOut, UserRound } from 'lucide-react';
import { logout, libelleRole } from '../services/userService';
import IconButton from './IconButton';

export default function Header({ user }) {
  const navigate = useNavigate();

  function changerProfil() {
    logout();
    navigate('/');
  }

  return (
    <header className="header">
      <div className="header-gauche">
        <img src="/logo.png" alt="" className="logo" onError={(e) => (e.currentTarget.style.display = 'none')} />
        <span className="marque">MyFitamine</span>
      </div>

      <nav className="nav">
        <NavLink to="/documents"><FileText size={18} /> Documents</NavLink>
        <NavLink to="/mes-demandes"><Inbox size={18} /> Mes demandes</NavLink>
        <NavLink to="/mes-donnees"><UserRound size={18} /> Mes données</NavLink>
        {user.role === 'bureau' && <NavLink to="/bureau"><ShieldCheck size={18} /> Bureau</NavLink>}
      </nav>

      <div className="header-droite">
        <div className="profil">
          <strong>{user.nom}</strong>
          <small>{libelleRole(user.role)}</small>
        </div>
        <IconButton icon={LogOut} label="Changer de profil" onClick={changerProfil} variant="sur-fonce" />
      </div>
    </header>
  );
}
