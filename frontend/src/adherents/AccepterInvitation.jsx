import { useEffect, useState } from "react";
import { CircleAlert, CircleCheck, KeyRound } from "lucide-react";
import { apiGet, apiPost } from "../services/api";

const REGLE_MDP =
  "Au moins 14 caractères, avec une majuscule, une minuscule, un chiffre et un caractère spécial.";

function AccepterInvitation({ onTerminer }) {
  const token = new URLSearchParams(window.location.search).get("token");

  const [valide, setValide] = useState(false);
  const [chargement, setChargement] = useState(true);

  const [password, setPassword] = useState("");
  const [confirmation, setConfirmation] = useState("");

  const [message, setMessage] = useState("");
  const [erreur, setErreur] = useState("");
  const [champErreur, setChampErreur] = useState(""); // "password" | "confirmation" | ""

  useEffect(() => {
    const verifier = async () => {
      try {
        if (!token) {
          throw new Error(
            "Ce lien d'invitation est incomplet. Ouvrez le lien reçu par e-mail en entier."
          );
        }

        const resultat = await apiGet(
          `/invitation/accept?token=${encodeURIComponent(token)}`
        );

        setValide(resultat.valide === true);

        if (resultat.valide !== true) {
          throw new Error(
            "Cette invitation a expiré ou a déjà été utilisée. Demandez un nouveau lien à l'administrateur."
          );
        }
      } catch (error) {
        setErreur(error.message);
      } finally {
        setChargement(false);
      }
    };

    verifier();
  }, [token]);

  const valider = async (e) => {
    e.preventDefault();

    setErreur("");
    setMessage("");
    setChampErreur("");

    const regles = [
      password.length >= 14,
      /[A-Z]/.test(password),
      /[a-z]/.test(password),
      /[0-9]/.test(password),
      /[^a-zA-Z0-9]/.test(password),
    ];

    if (!regles.every(Boolean)) {
      setChampErreur("password");
      return;
    }

    if (password !== confirmation) {
      setChampErreur("confirmation");
      return;
    }

    try {
      const resultat = await apiPost("/invitation/valider", {
        token,
        password,
        confirmation,
      });

      setMessage(resultat.message || "Votre compte est activé.");
      setValide(false);
    } catch (error) {
      setErreur(error.message);
    }
  };

  if (chargement) {
    return (
      <main className="mf-auth">
        <p className="mf-body" role="status">
          Vérification de l'invitation…
        </p>
      </main>
    );
  }

  return (
    <main className="mf-auth">
      <div className="mf-card">
        <h1 className="mf-title-1">Activer mon compte</h1>

        {erreur && (
          <div className="mf-alert mf-alert-danger" role="alert">
            <CircleAlert strokeWidth={1.75} aria-hidden="true" />
            <div>
              <strong className="mf-alert-title">Activation impossible</strong>
              <p>{erreur}</p>
            </div>
          </div>
        )}

        {message && (
          <div className="mf-alert mf-alert-success" role="status">
            <CircleCheck strokeWidth={1.75} aria-hidden="true" />
            <div>
              <strong className="mf-alert-title">Compte activé</strong>
              <p>{message}</p>
              <button
                type="button"
                className="mf-btn mf-btn-primary"
                onClick={onTerminer}
              >
                Aller à la connexion
              </button>
            </div>
          </div>
        )}

        {valide && (
          <form onSubmit={valider}>
            <p className="mf-body">Choisissez votre mot de passe personnel.</p>

            <div
              className={`mf-field ${
                champErreur === "password" ? "mf-field-error" : ""
              }`}
            >
              <label className="mf-label" htmlFor="invitation-password">
                Nouveau mot de passe
              </label>
              <input
                id="invitation-password"
                className="mf-input"
                type="password"
                autoComplete="new-password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                aria-invalid={champErreur === "password"}
                aria-describedby="aide-password"
                required
              />
              <span id="aide-password" className="mf-help">
                {champErreur === "password"
                  ? `Ce mot de passe ne respecte pas les règles. ${REGLE_MDP}`
                  : REGLE_MDP}
              </span>
            </div>

            <div
              className={`mf-field ${
                champErreur === "confirmation" ? "mf-field-error" : ""
              }`}
            >
              <label className="mf-label" htmlFor="invitation-confirmation">
                Confirmer le mot de passe
              </label>
              <input
                id="invitation-confirmation"
                className="mf-input"
                type="password"
                autoComplete="new-password"
                value={confirmation}
                onChange={(e) => setConfirmation(e.target.value)}
                aria-invalid={champErreur === "confirmation"}
                aria-describedby={
                  champErreur === "confirmation" ? "aide-confirmation" : undefined
                }
                required
              />
              {champErreur === "confirmation" && (
                <span id="aide-confirmation" className="mf-help">
                  Les deux mots de passe sont différents. Saisissez le même
                  mot de passe dans les deux champs.
                </span>
              )}
            </div>

            <button type="submit" className="mf-btn mf-btn-primary mf-btn-block">
              <KeyRound strokeWidth={1.75} aria-hidden="true" />
              Activer mon compte
            </button>
          </form>
        )}
      </div>
    </main>
  );
}

export default AccepterInvitation;