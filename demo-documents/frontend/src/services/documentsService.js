// Toutes les pages passent par ce fichier.
// Version branchée sur l'API CodeIgniter : les données sont dans MySQL, partagées entre toutes les fenêtres.
import api, { appel } from './api';

export const FORMATS = ['pdf', 'doc', 'docx', 'odt', 'jpg', 'jpeg', 'png'];
const IMAGES = ['jpg', 'jpeg', 'png'];
const TAILLE_MAX = 20 * 1024 * 1024; // 20 Mo
export const DUREE_CORBEILLE = 30; // jours
export const TYPES_OFFICIELS = ['Statuts', 'Règlement intérieur', "Procès-verbal d'AG", 'Compte-rendu', 'Autre'];

export function estImage(fichier) {
  return !!fichier && IMAGES.includes(fichier.name.split('.').pop().toLowerCase());
}

// Vérification rapide côté navigateur (le serveur revérifie tout)
function verifierFichier(fichier) {
  if (!fichier) throw new Error('Choisis un fichier');
  const ext = fichier.name.split('.').pop().toLowerCase();
  if (!FORMATS.includes(ext)) throw new Error('Format refusé : PDF, Word, ODT, JPG ou PNG uniquement');
  if (fichier.size > TAILLE_MAX) throw new Error('Fichier trop lourd : 20 Mo maximum');
}

// ---------- Documents ----------

export async function getDocuments() {
  return appel(api.get('/documents'));
}

export async function getDocument(user, id) {
  try {
    return await appel(api.get(`/documents/${id}`));
  } catch (err) {
    if (err.statut === 403 || err.statut === 404) throw new Error(String(err.statut));
    throw err;
  }
}

export async function personnesSansDroitImage(portee, groupe) {
  return appel(api.get('/sans-droit-image', { params: { portee, groupe } }));
}

export async function deposer(user, { titre, portee, groupe, fichier, officiel, typeOfficiel, sansSante, confirmationImage }) {
  verifierFichier(fichier);
  const fd = new FormData();
  fd.append('titre', titre);
  fd.append('portee', portee);
  if (portee === 'groupe') fd.append('groupe', groupe);
  fd.append('fichier', fichier);
  fd.append('officiel', officiel ? '1' : '0');
  if (officiel) fd.append('type_officiel', typeOfficiel);
  if (sansSante) fd.append('sans_sante', '1');
  fd.append('confirmation_image', confirmationImage ? '1' : '0');
  return appel(api.post('/documents', fd));
}

export async function nouvelleVersion(user, docId, { fichier, commentaire, sansSante, confirmationImage }) {
  verifierFichier(fichier);
  const fd = new FormData();
  fd.append('fichier', fichier);
  fd.append('commentaire', commentaire);
  if (sansSante) fd.append('sans_sante', '1');
  fd.append('confirmation_image', confirmationImage ? '1' : '0');
  return appel(api.post(`/documents/${docId}/versions`, fd));
}

// Vrai téléchargement : le serveur déchiffre le fichier stocké et l'envoie.
// Si la photo a été floutée avant l'envoi, c'est la version floutée qui est stockée… et téléchargée.
export async function telecharger(docId, version) {
  const blob = await appel(api.get(`/documents/${docId}/telecharger`, { params: { version: version.numero }, responseType: 'blob' }));
  const url = URL.createObjectURL(blob);
  const lien = document.createElement('a');
  lien.href = url;
  lien.download = version.nom; // nom d'origine, ex : tournoi_floute.jpg
  document.body.appendChild(lien); // nécessaire pour Firefox
  lien.click();
  lien.remove();
  setTimeout(() => URL.revokeObjectURL(url), 1000); // laisser le temps au téléchargement de démarrer
}

export async function supprimerDirectement(user, docId, motif) {
  return appel(api.post(`/documents/${docId}/supprimer`, { motif }));
}

// ---------- Demandes de suppression ----------

export async function demanderSuppression(user, doc, motif, explication) {
  return appel(api.post(`/documents/${doc.id}/demandes`, { motif, explication }));
}

export async function getMesDemandes() {
  return appel(api.get('/mes-demandes'));
}

// ---------- Bureau ----------

export async function getDemandes() {
  return appel(api.get('/bureau/demandes'));
}

export async function refuser(user, demandeId, reponse) {
  return appel(api.post(`/bureau/demandes/${demandeId}/refuser`, { reponse }));
}

// reponse = motif de la suppression, affiché au demandeur dans « Mes demandes »
export async function supprimer(user, demandeId, reponse) {
  return appel(api.post(`/bureau/demandes/${demandeId}/supprimer`, { reponse }));
}

export async function cloturer(user, demandeId) {
  return appel(api.post(`/bureau/demandes/${demandeId}/cloturer`));
}

export async function getCorbeille() {
  return appel(api.get('/bureau/corbeille'));
}

export async function restaurer(user, docId) {
  return appel(api.post(`/bureau/documents/${docId}/restaurer`));
}

export async function getJournal() {
  return appel(api.get('/bureau/journal'));
}

// Remet la base de démo à zéro (CodeIgniter relance le DemoSeeder)
export async function reinitialiserDemo() {
  return appel(api.post('/demo/reinitialiser'));
}
