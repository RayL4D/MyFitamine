// VERSION LOCALE : les données sont dans le localStorage du navigateur (partagées entre les fenêtres).
// Mêmes fonctions que documentsService.api.js (version CodeIgniter) : les pages ne changent pas.
import { lire, ecrire, nouvelId, reinitialiser } from './localDb';
import { getCurrentUser } from './userService';
import { aujourdhui, plusJours } from '../utils/format';

export const FORMATS = ['pdf', 'doc', 'docx', 'odt', 'jpg', 'jpeg', 'png'];
const IMAGES = ['jpg', 'jpeg', 'png'];
const TAILLE_MAX = 20 * 1024 * 1024; // 20 Mo
const DELAI_BUREAU = 7; // jours
export const DUREE_CORBEILLE = 30; // jours
export const TYPES_OFFICIELS = ['Statuts', 'Règlement intérieur', "Procès-verbal d'AG", 'Compte-rendu', 'Autre'];

// ---------- Petites aides ----------

export function estImage(fichier) {
  return !!fichier && IMAGES.includes(fichier.name.split('.').pop().toLowerCase());
}

function verifierFichier(fichier) {
  if (!fichier) throw new Error('Choisis un fichier');
  const ext = fichier.name.split('.').pop().toLowerCase();
  if (!FORMATS.includes(ext)) throw new Error('Format refusé : PDF, Word, ODT, JPG ou PNG uniquement');
  if (fichier.size > TAILLE_MAX) throw new Error('Fichier trop lourd : 20 Mo maximum');
}

function log(db, user, action, titre) {
  db.journal.unshift({ id: nouvelId(db), date: new Date().toLocaleString('fr-FR').slice(0, 16), user: user.nom, action, doc: titre });
}

function enRetard(d) {
  return d.statut === 'en_attente' && aujourdhui() > d.dateLimite;
}

function estMasque(db, docId) {
  return db.demandes.some((d) => d.docId === docId && d.motif === 'donnees_personnelles' && enRetard(d));
}

function peutVoir(db, user, doc) {
  if (user.role === 'bureau') return true;
  if (estMasque(db, doc.id)) return false;
  if (doc.portee === 'club') return true;
  if (doc.portee === 'groupe') return user.groupes.includes(doc.groupe);
  return false;
}

function peutGerer(user, doc) {
  if (user.role === 'bureau') return true;
  if (doc.portee === 'groupe' && user.responsableDe.includes(doc.groupe)) return true;
  return doc.auteurId === user.id;
}

// Mêmes champs que ce que renvoie l'API CodeIgniter
function formatDoc(db, user, doc) {
  return { ...doc, masque: estMasque(db, doc.id), peutGerer: peutGerer(user, doc) };
}

function formatDemande(db, d) {
  return {
    ...d,
    docTitre: db.documents.find((x) => x.id === d.docId)?.titre ?? '',
    demandeur: db.users.find((u) => u.id === d.userId)?.nom ?? '',
    enRetard: enRetard(d),
  };
}

function sansDroitImage(db, portee, groupe) {
  return db.users.filter((u) => {
    if (u.droitImage) return false;
    if (portee === 'club') return true;
    if (portee === 'groupe') return u.groupes.includes(groupe);
    return u.role === 'bureau';
  });
}

function verifierDroitImage(db, fichier, portee, groupe, confirmationImage) {
  if (estImage(fichier) && sansDroitImage(db, portee, groupe).length > 0 && !confirmationImage) {
    throw new Error("Coche la case pour confirmer que les personnes sans droit à l'image ne sont pas reconnaissables");
  }
}

function fermerDemandes(db, user, docId, statut, reponse) {
  db.demandes
    .filter((d) => d.docId === docId && (d.statut === 'en_attente' || d.statut === 'corrigee'))
    .forEach((d) => {
      d.statut = statut;
      d.reponse = reponse;
    });
}

function trouverDoc(db, id) {
  const doc = db.documents.find((d) => d.id === id && !d.supprime);
  if (!doc) throw new Error('Document introuvable');
  return doc;
}

function exigerBureau(user) {
  if (user.role !== 'bureau') throw new Error('Réservé au bureau');
}

// ---------- Documents ----------

export async function getDocuments() {
  const db = lire();
  const user = getCurrentUser();
  return db.documents.filter((d) => !d.supprime && peutVoir(db, user, d)).map((d) => formatDoc(db, user, d));
}

export async function getDocument(user, id) {
  const db = lire();
  const doc = db.documents.find((d) => d.id === id);
  if (!doc || doc.supprime) throw new Error('404');
  if (!peutVoir(db, user, doc)) throw new Error('403');

  const json = formatDoc(db, user, doc);
  json.demandesEnCours = json.peutGerer
    ? db.demandes.filter((d) => d.docId === id && (d.statut === 'en_attente' || d.statut === 'corrigee')).map((d) => formatDemande(db, d))
    : [];
  return json;
}

export async function personnesSansDroitImage(portee, groupe) {
  return sansDroitImage(lire(), portee, groupe);
}

export async function deposer(user, { titre, portee, groupe, fichier, officiel, typeOfficiel, sansSante, confirmationImage }) {
  const db = lire();
  if (!titre || titre.trim() === '') throw new Error('Le titre est obligatoire');
  verifierFichier(fichier);
  if (!sansSante) throw new Error('Coche la case : ce document ne contient pas de données médicales');

  const bureau = user.role === 'bureau';
  if (portee === 'bureau' && !bureau) throw new Error("Seul le bureau peut déposer dans l'espace bureau");
  if (portee === 'club' && !bureau && !estImage(fichier)) {
    throw new Error('Pour tout le club, seul le bureau publie des documents (les photos sont autorisées)');
  }
  if (portee === 'groupe' && !bureau && !user.groupes.includes(groupe)) throw new Error('Tu ne fais pas partie de ce groupe');
  if (officiel && !bureau) throw new Error('Seul le bureau publie des documents officiels');
  verifierDroitImage(db, fichier, portee, groupe, confirmationImage);

  const image = estImage(fichier);
  db.documents.push({
    id: nouvelId(db),
    titre: titre.trim(),
    portee,
    groupe: portee === 'groupe' ? groupe : null,
    auteurId: user.id,
    officiel: !!officiel,
    typeOfficiel: officiel ? typeOfficiel : null,
    supprime: false,
    dateSuppression: null,
    versions: [{
      numero: 1, nom: fichier.name, date: aujourdhui(), auteur: user.nom, commentaire: '',
      imageVerifiee: image ? { par: user.nom, date: aujourdhui() } : null,
    }],
  });
  log(db, user, image ? "Dépôt (droit à l'image vérifié)" : 'Dépôt', titre.trim());
  ecrire(db);
}

export async function nouvelleVersion(user, docId, { fichier, commentaire, sansSante, confirmationImage }) {
  const db = lire();
  const doc = trouverDoc(db, docId);
  if (!peutGerer(user, doc)) throw new Error("Tu n'as pas le droit d'ajouter une version");
  verifierFichier(fichier);
  if (!commentaire || commentaire.trim().length < 3) throw new Error('Explique ce qui change dans cette version');
  if (!sansSante) throw new Error('Coche la case : ce document ne contient pas de données médicales');
  verifierDroitImage(db, fichier, doc.portee, doc.groupe, confirmationImage);

  const numero = doc.versions.length + 1;
  doc.versions.push({
    numero, nom: fichier.name, date: aujourdhui(), auteur: user.nom, commentaire: commentaire.trim(),
    imageVerifiee: estImage(fichier) ? { par: user.nom, date: aujourdhui() } : null,
  });

  // Les demandes en attente passent en « corrigée »
  db.demandes
    .filter((d) => d.docId === docId && d.statut === 'en_attente')
    .forEach((d) => {
      d.statut = 'corrigee';
      d.reponse = `${user.nom} a publié une version corrigée (v${numero}).`;
    });

  log(db, user, `Nouvelle version (v${numero})`, doc.titre);
  ecrire(db);
}

// En local, on n'enregistre pas le contenu des fichiers (le localStorage est limité à environ 5 Mo)
export async function telecharger() {
  throw new Error('Téléchargement simulé : en mode local, le contenu des fichiers n\'est pas enregistré');
}

export async function supprimerDirectement(user, docId, motif) {
  exigerBureau(user);
  if (motif.trim().length < 10) throw new Error('Indique le motif (10 caractères minimum)');
  const db = lire();
  const doc = trouverDoc(db, docId);
  doc.supprime = true;
  doc.dateSuppression = aujourdhui();
  fermerDemandes(db, user, docId, 'acceptee', motif.trim());
  log(db, user, `Suppression directe : ${motif.trim()}`, doc.titre);
  ecrire(db);
}

// ---------- Demandes de suppression ----------

export async function demanderSuppression(user, doc, motif, explication) {
  if (!motif) throw new Error('Choisis un motif');
  if (explication.trim().length < 10) throw new Error('Explication trop courte (10 caractères minimum)');
  const db = lire();
  trouverDoc(db, doc.id);
  if (db.demandes.some((d) => d.docId === doc.id && d.userId === user.id && d.statut === 'en_attente')) {
    throw new Error('Tu as déjà une demande en attente pour ce document');
  }

  db.demandes.unshift({
    id: nouvelId(db), docId: doc.id, userId: user.id, motif, explication: explication.trim(),
    statut: 'en_attente', reponse: '', date: aujourdhui(), dateLimite: plusJours(aujourdhui(), DELAI_BUREAU),
  });
  log(db, user, 'Demande de suppression', doc.titre);
  ecrire(db);
}

export async function getMesDemandes() {
  const db = lire();
  const user = getCurrentUser();
  return db.demandes.filter((d) => d.userId === user.id).map((d) => formatDemande(db, d));
}

// ---------- Bureau ----------

export async function getDemandes() {
  const db = lire();
  return db.demandes.map((d) => formatDemande(db, d));
}

export async function refuser(user, demandeId, reponse) {
  exigerBureau(user);
  if (reponse.trim().length < 10) throw new Error('Explique le refus (10 caractères minimum)');
  const db = lire();
  const d = db.demandes.find((x) => x.id === demandeId);
  if (!d || d.statut !== 'en_attente') throw new Error('Cette demande ne peut plus être refusée');
  d.statut = 'refusee';
  d.reponse = reponse.trim();
  log(db, user, 'Demande refusée', formatDemande(db, d).docTitre);
  ecrire(db);
}

export async function supprimer(user, demandeId, reponse = '') {
  exigerBureau(user);
  if (reponse.trim().length < 10) throw new Error('Explique pourquoi le document est supprimé (10 caractères minimum)');
  const db = lire();
  const d = db.demandes.find((x) => x.id === demandeId);
  const doc = db.documents.find((x) => x.id === d.docId);
  doc.supprime = true;
  doc.dateSuppression = aujourdhui();
  fermerDemandes(db, user, doc.id, 'acceptee', reponse.trim());
  log(db, user, `Mis à la corbeille : ${reponse.trim()}`, doc.titre);
  ecrire(db);
}

export async function cloturer(user, demandeId) {
  exigerBureau(user);
  const db = lire();
  const d = db.demandes.find((x) => x.id === demandeId);
  if (!d || d.statut !== 'corrigee') throw new Error('Seule une demande corrigée peut être clôturée');
  d.statut = 'cloturee';
  d.reponse = `${d.reponse} Demande clôturée par le bureau.`;
  log(db, user, 'Demande clôturée (version corrigée)', formatDemande(db, d).docTitre);
  ecrire(db);
}

export async function getCorbeille() {
  return lire().documents.filter((d) => d.supprime);
}

export async function restaurer(user, docId) {
  exigerBureau(user);
  const db = lire();
  const doc = db.documents.find((d) => d.id === docId);
  doc.supprime = false;
  doc.dateSuppression = null;
  log(db, user, 'Restauré depuis la corbeille', doc.titre);
  ecrire(db);
}

export async function getJournal() {
  return lire().journal;
}

// Remet toutes les données de la démo à zéro (bouton sur l'écran d'accueil)
export async function reinitialiserDemo() {
  reinitialiser();
}
