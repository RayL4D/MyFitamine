// Données de départ de la démo (les mêmes que le DemoSeeder de CodeIgniter)

function jours(n) {
  const d = new Date();
  d.setDate(d.getDate() + n);
  return d.toISOString().slice(0, 10);
}

export function donneesInitiales() {
  return {
    prochainId: 100,

    groupes: [
      { id: 1, nom: 'U15' },
      { id: 2, nom: 'Seniors' },
    ],

    // droitImage et mineur viendront du module Adhésions
    users: [
      { id: 1, nom: 'Léa', role: 'adherent', groupes: [2], responsableDe: [], droitImage: true, mineur: false, demo: true },
      { id: 2, nom: 'Matis', role: 'responsable', groupes: [1, 2], responsableDe: [1, 2], droitImage: true, mineur: false, demo: true },
      { id: 3, nom: 'Sophie', role: 'bureau', groupes: [], responsableDe: [], droitImage: true, mineur: false, demo: true },
      { id: 4, nom: 'Tom Riou', role: 'adherent', groupes: [1], responsableDe: [], droitImage: false, mineur: true },
      { id: 5, nom: 'Hugo Ferré', role: 'adherent', groupes: [2], responsableDe: [], droitImage: false, mineur: false },
      { id: 6, nom: 'Chloé Bernard', role: 'adherent', groupes: [1], responsableDe: [], droitImage: true, mineur: true },
      { id: 7, nom: 'Nina Lopez', role: 'adherent', groupes: [1], responsableDe: [], droitImage: false, mineur: true },
    ],

    documents: [
      doc(1, 'Statuts du club', 'club', null, 3, 'Statuts', [['statuts_2026.pdf', '2026-09-01', 'Sophie', 'Version votée en AG']]),
      doc(2, 'Règlement intérieur', 'club', null, 3, 'Règlement intérieur', [['reglement.pdf', '2026-09-01', 'Sophie', '']]),
      doc(3, "PV de l'assemblée générale 2026", 'club', null, 3, "Procès-verbal d'AG", [['pv_ag_2026.pdf', '2026-10-15', 'Sophie', '']]),
      doc(4, 'Planning U15', 'groupe', 1, 2, null, [
        ['planning_v1.pdf', '2026-10-01', 'Matis', ''],
        ['planning_v2.pdf', '2026-11-03', 'Matis', 'Match du 15 déplacé'],
      ]),
      doc(5, 'Covoiturage Seniors', 'groupe', 2, 2, null, [['covoiturage.pdf', '2026-11-20', 'Matis', '']]),
      doc(6, 'Photo tournoi Seniors', 'groupe', 2, 2, null, [['tournoi.jpg', '2026-11-25', 'Matis', '']]),
      doc(7, 'Liste téléphones Seniors', 'groupe', 2, 2, null, [['telephones.pdf', '2026-11-10', 'Matis', '']]),
      doc(8, 'Compte-rendu réunion du bureau', 'bureau', null, 3, null, [['cr_novembre.pdf', '2026-11-05', 'Sophie', '']]),
    ],

    // 2 demandes déjà en retard (plus de 7 jours)
    demandes: [
      {
        id: 1, docId: 6, userId: 5, motif: 'image',
        explication: "Je suis sur la photo alors que je n'ai pas donné mon accord.",
        statut: 'en_attente', reponse: '', date: jours(-10), dateLimite: jours(-3),
      },
      {
        id: 2, docId: 7, userId: 5, motif: 'donnees_personnelles',
        explication: 'Mon numéro personnel est dans la liste sans mon accord.',
        statut: 'en_attente', reponse: '', date: jours(-9), dateLimite: jours(-2),
      },
    ],

    journal: [
      { id: 3, date: '25/11/2026 18:02', user: 'Matis', action: "Dépôt (droit à l'image vérifié)", doc: 'Photo tournoi Seniors' },
      { id: 2, date: '20/11/2026 09:15', user: 'Matis', action: 'Dépôt', doc: 'Covoiturage Seniors' },
      { id: 1, date: '03/11/2026 20:40', user: 'Matis', action: 'Nouvelle version (v2)', doc: 'Planning U15' },
    ],
  };
}

function doc(id, titre, portee, groupe, auteurId, typeOfficiel, versions) {
  return {
    id, titre, portee, groupe, auteurId,
    officiel: typeOfficiel !== null,
    typeOfficiel,
    supprime: false,
    dateSuppression: null,
    versions: versions.map(([nom, date, auteur, commentaire], i) => ({
      numero: i + 1, nom, date, auteur, commentaire,
      imageVerifiee: /\.(jpg|jpeg|png)$/.test(nom) ? { par: auteur, date } : null,
    })),
  };
}
