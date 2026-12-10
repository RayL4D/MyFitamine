// « Base de données » locale : un objet JSON enregistré dans le localStorage du navigateur.
// Toutes les fenêtres du MÊME navigateur partagent le même localStorage :
// ce que Sophie fait dans une fenêtre, Léa le voit dans l'autre.
import { donneesInitiales } from '../data/donneesInitiales';

const CLE = 'myfitamine-db';

export function lire() {
  const json = localStorage.getItem(CLE);
  if (!json) {
    const db = donneesInitiales();
    ecrire(db);
    return db;
  }
  return JSON.parse(json);
}

export function ecrire(db) {
  localStorage.setItem(CLE, JSON.stringify(db));
}

export function nouvelId(db) {
  db.prochainId += 1;
  return db.prochainId;
}

export function reinitialiser() {
  ecrire(donneesInitiales());
}
