import { FileUp, LogOut } from "lucide-react";

function Accueil({ utilisateur, onImporter, onDeconnexion }) {
  const profil = utilisateur?.profil;

  return (
    <main className="mf-auth">
      <div className="mf-card">
        <h1 className="mf-title-1">Bienvenue dans votre espace</h1>

        <p className="mf-body">
          Bonjour {profil?.prenom || ""} {profil?.nom || ""},
        </p>

        <p className="mf-body-sm">
          Adresse e-mail : {utilisateur?.email}
        </p>

        <hr className="mf-divider" />

        <h2 className="mf-title-2">Gestion des adhérents</h2>

        <div className="mf-card-actions">
          <button className="mf-btn mf-btn-primary" onClick={onImporter}>
            <FileUp strokeWidth={1.75} aria-hidden="true" />
            Importer des adhérents
          </button>

          <button className="mf-btn mf-btn-ghost" onClick={onDeconnexion}>
            <LogOut strokeWidth={1.75} aria-hidden="true" />
            Se déconnecter
          </button>
        </div>
      </div>
    </main>
  );
}

export default Accueil;