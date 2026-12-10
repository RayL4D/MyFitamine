const API = "/backend";

// Lire une réponse JSON
async function lireReponse(response) {
  const texte = await response.text();

  try {
    return texte ? JSON.parse(texte) : {};
  } catch {
    return { message: "Réponse incorrecte du serveur." };
  }
}

// Requête GET
export async function apiGet(url) {
  const response = await fetch(`${API}${url}`, {
    method: "GET",
    credentials: "include",
    headers: {
      Accept: "application/json",
    },
  });

  const resultat = await lireReponse(response);

  if (!response.ok) {
    throw new Error(resultat.message || resultat.erreur || "Erreur serveur.");
  }

  return resultat;
}

// Requête POST avec protection CSRF
export async function apiPost(url, donnees) {
  const csrfResponse = await fetch(`${API}/api/csrf`, {
    credentials: "include",
  });

  const csrf = await lireReponse(csrfResponse);

  if (!csrfResponse.ok || !csrf.csrfToken) {
    throw new Error("Impossible de récupérer le jeton de sécurité.");
  }

  const response = await fetch(`${API}${url}`, {
    method: "POST",
    credentials: "include",
    headers: {
      "Content-Type": "application/json",
      [csrf.headerName || "X-CSRF-TOKEN"]: csrf.csrfToken,
    },
    body: JSON.stringify(donnees),
  });

  const resultat = await lireReponse(response);

  if (!response.ok) {
    throw new Error(
      resultat.message || resultat.erreur || "Une erreur est survenue."
    );
  }

  return resultat;
}
