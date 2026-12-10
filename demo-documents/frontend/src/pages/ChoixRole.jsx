import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { UserRound, RotateCcw } from 'lucide-react';
import { getProfilsDemo, setCurrentUser, libelleRole } from '../services/userService';
import { reinitialiserDemo } from '../services/documentsService';
import IconButton from '../components/IconButton';
import { useToast } from '../components/Toast';

export default function ChoixRole() {
  const navigate = useNavigate();
  const [profils, setProfils] = useState([]);
  const [erreur, setErreur] = useState('');
  const [toast, afficherToast] = useToast();

  useEffect(() => {
    getProfilsDemo().then(setProfils).catch((err) => setErreur(err.message));
  }, []);

  function choisir(user) {
    setCurrentUser(user);
    navigate('/documents');
  }

  async function remettreAZero() {
    try {
      await reinitialiserDemo();
      afficherToast('Démo remise à zéro');
    } catch (err) {
      setErreur(err.message);
    }
  }

  return (
    <div className="page-centre">
      <img src="/logo.png" alt="" className="logo-grand" onError={(e) => (e.currentTarget.style.display = 'none')} />
      <h1>MyFitamine — Documents</h1>
      <p>Démo : choisis un profil</p>

      {erreur && <p className="erreur" role="alert">{erreur}</p>}

      <div className="cartes-roles">
        {profils.map((u) => (
          <button key={u.id} className="carte-role" onClick={() => choisir(u)}>
            <UserRound size={36} />
            <strong>{u.nom}</strong>
            <span>{libelleRole(u.role)}</span>
          </button>
        ))}
      </div>

      <div className="reinitialiser">
        <IconButton icon={RotateCcw} label="Remettre la démo à zéro" onClick={remettreAZero} />
        <small>Remettre la démo à zéro</small>
      </div>
      {toast}
    </div>
  );
}
