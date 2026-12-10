// sessionStorage (et pas localStorage) : chaque fenêtre garde SON profil.
// On peut donc ouvrir Léa dans une fenêtre et Sophie dans une autre.
import api, { appel } from './api';

export async function getProfilsDemo() {
  const { profils, groupes } = await appel(api.get('/demo/profils'));
  sessionStorage.setItem('groupes', JSON.stringify(groupes));
  return profils;
}

export function getCurrentUser() {
  const user = sessionStorage.getItem('demoUser');
  return user ? JSON.parse(user) : null;
}

export function setCurrentUser(user) {
  sessionStorage.setItem('demoUser', JSON.stringify(user));
}

export function logout() {
  sessionStorage.removeItem('demoUser');
}

export function getGroupes() {
  return JSON.parse(sessionStorage.getItem('groupes') || '[]');
}

// Groupes dans lesquels l'utilisateur peut déposer (le bureau : tous)
export function mesGroupes(user) {
  const groupes = getGroupes();
  return user.role === 'bureau' ? groupes : groupes.filter((g) => user.groupes.includes(g.id));
}

export function nomGroupe(id) {
  const g = getGroupes().find((x) => x.id === id);
  return g ? g.nom : '';
}

export function libelleRole(role) {
  return { adherent: 'Adhérente', responsable: 'Responsable U15 et Seniors', bureau: 'Membre du bureau' }[role];
}
