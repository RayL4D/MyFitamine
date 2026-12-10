import { useState } from "react";
import { CircleAlert, LogIn } from "lucide-react";
import { apiPost } from "../services/api";
 
function Connexion({ onConnexion }) {
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [erreur, setErreur] = useState("");
  const [chargement, setChargement] = useState(false);
 
  const connecter = async (e) => {
    e.preventDefault();
 
    setErreur("");
    setChargement(true);
 
    try {
      const resultat = await apiPost("/api/connexion", {
        email,
        password,
      });
 
      onConnexion(resultat.user);
    } catch (error) {
      setErreur(error.message);
    } finally {
      setChargement(false);
    }
  };
 
  return (
    <main className="mf-auth">
      <div className="mf-card">
        <h1 className="mf-title-1">Gestion des adhérents</h1>
        <p className="mf-body">Connectez-vous à votre espace personnel.</p>
 
        <form onSubmit={connecter}>
          <div className="mf-field">
            <label className="mf-label" htmlFor="connexion-email">
              Adresse e-mail
            </label>
            <input
              id="connexion-email"
              className="mf-input"
              type="email"
              autoComplete="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="exemple@email.com"
              required
            />
          </div>
 
          <div className="mf-field">
            <label className="mf-label" htmlFor="connexion-password">
              Mot de passe
            </label>
            <input
              id="connexion-password"
              className="mf-input"
              type="password"
              autoComplete="current-password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
            />
          </div>
 
          {erreur && (
            <div className="mf-alert mf-alert-danger" role="alert">
              <CircleAlert strokeWidth={1.75} aria-hidden="true" />
              <div>
                <strong className="mf-alert-title">Connexion impossible</strong>
                <p>{erreur}</p>
              </div>
            </div>
          )}
 
          <button
            type="submit"
            className="mf-btn mf-btn-primary mf-btn-block"
            disabled={chargement}
          >
            <LogIn strokeWidth={1.75} aria-hidden="true" />
            {chargement ? "Connexion en cours…" : "Se connecter"}
          </button>
        </form>
      </div>
    </main>
  );
}
 
export default Connexion;
 