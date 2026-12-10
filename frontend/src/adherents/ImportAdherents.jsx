import { useState } from "react";
import { ReactSpreadsheetImport } from "react-spreadsheet-import";
import {
  ArrowLeft,
  CircleAlert,
  CircleCheck,
  FileUp,
} from "lucide-react";
import { apiPost } from "../services/api";

const fields = [
  {
    label: "Nom",
    key: "nom",
    alternateMatches: ["nom", "name"],
    fieldType: { type: "input" },
    validations: [
      {
        rule: "required",
        errorMessage: "Indiquez le nom de l'adhérent.",
      },
    ],
  },
  {
    label: "Prénom",
    key: "prenom",
    alternateMatches: ["prénom", "prenom", "first name"],
    fieldType: { type: "input" },
    validations: [
      {
        rule: "required",
        errorMessage: "Indiquez le prénom de l'adhérent.",
      },
    ],
  },
  {
    label: "Adresse e-mail",
    key: "email",
    alternateMatches: ["mail", "adresse email"],
    fieldType: { type: "input" },
    example: "jean.dupont@email.com",
    validations: [
      {
        rule: "required",
        errorMessage: "Indiquez l'adresse e-mail de l'adhérent.",
      },
    ],
  },
  {
    label: "Date de naissance",
    key: "dateNaissance",
    alternateMatches: ["date de naissance", "naissance"],
    fieldType: { type: "input" },
    example: "2000-04-15",
    validations: [
      {
        rule: "required",
        errorMessage: "Indiquez la date de naissance.",
      },
    ],
  },
  {
    label: "Droit à l'image",
    key: "droitImage",
    alternateMatches: ["droit image", "autorisation image"],
    fieldType: { type: "input" },
    example: "Oui ou Non",
    validations: [
      {
        rule: "required",
        errorMessage: "Indiquez Oui ou Non.",
      },
    ],
  },
];

// Thème de la fenêtre d'importation
const themeCharte = {
  fonts: {
    heading: "Arial, Helvetica, sans-serif",
    body: "Arial, Helvetica, sans-serif",
  },
  colors: {
    rsi: {
      50: "#E8F1FA",
      100: "#D0E3F5",
      200: "#A9CBEB",
      300: "#6FA8DC",
      400: "#3D85C6",
      500: "#2C6CA8",
      600: "#245C90",
      700: "#1F4E79",
      800: "#183D5F",
      900: "#112C45",
    },
  },
};

// Formatage des dates
const formaterDate = (iso) => {
  if (!iso) return "";

  const date = new Date(`${iso}T00:00:00Z`);

  if (Number.isNaN(date.getTime())) {
    return iso;
  }

  return date.toLocaleDateString("fr-FR", {
    day: "numeric",
    month: "short",
    year: "numeric",
    timeZone: "UTC",
  });
};

function ImportAdherents({ onRetour }) {
  const [isOpen, setIsOpen] = useState(false);
  const [adherents, setAdherents] = useState([]);
  const [invitations, setInvitations] = useState([]);
  const [message, setMessage] = useState("");
  const [erreur, setErreur] = useState("");
  const [chargement, setChargement] = useState(false);

  // Vérification d'une date au format AAAA-MM-JJ
  const verifierDate = (date) => {
    const correspondance = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date);

    if (!correspondance) {
      return false;
    }

    const annee = Number(correspondance[1]);
    const mois = Number(correspondance[2]);
    const jour = Number(correspondance[3]);

    const dateUTC = new Date(0);
    dateUTC.setUTCHours(0, 0, 0, 0);
    dateUTC.setUTCFullYear(annee, mois - 1, jour);

    const dateExiste =
      dateUTC.getUTCFullYear() === annee &&
      dateUTC.getUTCMonth() === mois - 1 &&
      dateUTC.getUTCDate() === jour;

    const maintenant = new Date();

    const aujourdHui = [
      maintenant.getFullYear(),
      String(maintenant.getMonth() + 1).padStart(2, "0"),
      String(maintenant.getDate()).padStart(2, "0"),
    ].join("-");

    return dateExiste && date <= aujourdHui;
  };

  // Vérification de chaque ligne Excel
  const verifierLigne = (data, addError) => {
    const nom = String(data.nom || "").trim();
    const prenom = String(data.prenom || "").trim();
    const email = String(data.email || "").trim();
    const date = String(data.dateNaissance || "").trim();
    const droit = String(data.droitImage || "").trim().toLowerCase();

    if (!nom) {
      addError("nom", {
        message: "Indiquez le nom de l'adhérent.",
        level: "error",
      });
    }

    if (!prenom) {
      addError("prenom", {
        message: "Indiquez le prénom de l'adhérent.",
        level: "error",
      });
    }

    // Vérification de l'adresse e-mail
    const emailValide = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

    if (!emailValide) {
      addError("email", {
        message:
          "Saisissez une adresse complète, par exemple jean.dupont@email.com.",
        level: "error",
      });
    }

    // Vérification de la date
    if (!verifierDate(date)) {
      addError("dateNaissance", {
        message:
          "Cette date est invalide ou dans le futur. Format attendu : AAAA-MM-JJ.",
        level: "error",
      });
    }

    // Vérification du droit à l'image
    if (!["oui", "non"].includes(droit)) {
      addError("droitImage", {
        message: "Indiquez Oui ou Non.",
        level: "error",
      });
    }

    return data;
  };

  // Importation des adhérents vers le backend
  const terminerImportation = async (resultat) => {
    setErreur("");
    setMessage("");

    const donnees = resultat.validData || [];

    if (donnees.length === 0) {
      setErreur(
        "Aucune ligne valide dans le fichier. Corrigez les lignes signalées puis relancez l'import."
      );
      return;
    }

    // Vérification de la limite
    if (donnees.length > 500) {
      setErreur("Le fichier ne peut pas contenir plus de 500 adhérents.");
      return;
    }

    // Adaptation des champs pour CodeIgniter
    const adherentsBackend = donnees.map((a) => ({
      nom: String(a.nom || "").trim(),
      prenom: String(a.prenom || "").trim(),
      email: String(a.email || "").trim(),
      date_naissance: String(a.dateNaissance || "").trim(),
      droit_image:
        String(a.droitImage || "").trim().toLowerCase() === "oui"
          ? "Oui"
          : "Non",
    }));

    setChargement(true);

    try {
      const resultatApi = await apiPost(
        "/adherents/importer",
        adherentsBackend
      );

      setAdherents(adherentsBackend);
      setInvitations(resultatApi?.invitations || []);

      setMessage(
        resultatApi?.message ||
          `${adherentsBackend.length} adhérent(s) importé(s) avec succès.`
      );

      setIsOpen(false);
    } catch (error) {
      setErreur(
        error?.message ||
          "Une erreur est survenue pendant l'importation des adhérents."
      );
    } finally {
      setChargement(false);
    }
  };

  return (
    <main className="mf-page">
      <div className="mf-container">
        <header className="mf-page-header">
          <button
            type="button"
            className="mf-btn mf-btn-ghost"
            onClick={onRetour}
          >
            <ArrowLeft strokeWidth={1.75} aria-hidden="true" />
            Retour à l'accueil
          </button>

          <h1 className="mf-title-1">Gestion des adhérents</h1>

          <p className="mf-body-sm">
            Importez plusieurs adhérents à partir d'un fichier Excel.
          </p>
        </header>

        <section className="mf-card" aria-labelledby="titre-import">
          <h2 id="titre-import" className="mf-title-2">
            Importer des adhérents
          </h2>

          <p className="mf-body">
            Le fichier doit contenir les colonnes Nom, Prénom, Adresse e-mail,
            Date de naissance (AAAA-MM-JJ) et Droit à l'image (Oui ou Non).
            500 lignes au maximum.
          </p>

          <button
            type="button"
            className="mf-btn mf-btn-primary"
            onClick={() => {
              setErreur("");
              setMessage("");
              setIsOpen(true);
            }}
            disabled={chargement}
          >
            <FileUp strokeWidth={1.75} aria-hidden="true" />
            {chargement
              ? "Importation en cours…"
              : "Choisir un fichier Excel"}
          </button>

          <ReactSpreadsheetImport
            isOpen={isOpen}
            onClose={() => setIsOpen(false)}
            onSubmit={terminerImportation}
            fields={fields}
            rowHook={verifierLigne}
            allowInvalidSubmit={false}
            maxRecords={500}
            dateFormat="yyyy-mm-dd"
            customTheme={themeCharte}
          />

          {erreur && (
            <div className="mf-alert mf-alert-danger" role="alert">
              <CircleAlert strokeWidth={1.75} aria-hidden="true" />

              <div>
                <strong className="mf-alert-title">
                  Import non effectué
                </strong>
                <p>{erreur}</p>
              </div>
            </div>
          )}

          {message && (
            <div className="mf-alert mf-alert-success" role="status">
              <CircleCheck strokeWidth={1.75} aria-hidden="true" />

              <div>
                <strong className="mf-alert-title">Import terminé</strong>
                <p>{message}</p>
              </div>
            </div>
          )}
        </section>

        {adherents.length > 0 && (
          <section
            className="mf-card"
            style={{ marginTop: "var(--space-6)" }}
            aria-labelledby="titre-importes"
          >
            <h2 id="titre-importes" className="mf-title-2">
              Adhérents importés ({adherents.length})
            </h2>

            <div className="mf-table-wrap">
              <table className="mf-table">
                <thead>
                  <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Prénom</th>
                    <th scope="col">Adresse e-mail</th>
                    <th scope="col">Date de naissance</th>
                    <th scope="col">Droit à l'image</th>
                  </tr>
                </thead>

                <tbody>
                  {adherents.map((a, index) => (
                    <tr key={`${a.email}-${index}`}>
                      <td data-label="Nom">{a.nom}</td>
                      <td data-label="Prénom">{a.prenom}</td>
                      <td data-label="Adresse e-mail">{a.email}</td>

                      <td data-label="Date de naissance">
                        {formaterDate(a.date_naissance)}
                      </td>

                      <td data-label="Droit à l'image">
                        <span
                          className={`mf-badge ${
                            a.droit_image === "Oui"
                              ? "mf-badge-success"
                              : "mf-badge-neutral"
                          }`}
                        >
                          {a.droit_image}
                        </span>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            {invitations.length > 0 && (
              <>
                <hr className="mf-divider" />

                <h3 className="mf-title-3">
                  Liens d'invitation générés
                </h3>

                <p className="mf-body-sm">
                  Chaque adhérent utilise son lien pour choisir son mot de
                  passe.
                </p>

                <ul className="mf-list">
                  {invitations.map((invitation, index) => (
                    <li key={`${invitation.email}-${index}`}>
                      <span>{invitation.email}</span>

                      <a
                        className="mf-link"
                        href={invitation.lien}
                        aria-label={`Ouvrir l'invitation de ${invitation.email}`}
                      >
                        Ouvrir l'invitation
                      </a>
                    </li>
                  ))}
                </ul>
              </>
            )}
          </section>
        )}
      </div>
    </main>
  );
}

export default ImportAdherents;