/*
 * Parties intégrées dans l'application : une ligne par partie, dans l'ordre des onglets.
 * Pour ajouter la vôtre :
 *   1. importez le composant principal de votre dossier src/<partie>/ ;
 *   2. ajoutez une ligne { id, nom, composant } dans PARTIES.
 */
import Messagerie from './messagerie/Messagerie.jsx'
import Vote from './vote/Vote.jsx'
import Agenda from './paiements-agenda/Agenda.jsx'
import Paiements from './paiements-agenda/Paiements.jsx'

import PropositionPartagee from './propositionpartagee/PropositionPartagee.jsx'
import Documents from './documents/Documents.jsx'

export const PARTIES = [
  { id: 'messagerie', nom: 'Messagerie', composant: Messagerie },
  { id: 'vote', nom: 'Votes', composant: Vote },
  { id: 'agenda', nom: 'Agenda', composant: Agenda },
  { id: 'paiements', nom: 'Paiements', composant: Paiements },
  { id: 'propositionpartagee', nom: 'Proposition partagée', composant: PropositionPartagee },
  { id: 'documents', nom: 'Documents', composant: Documents },
]
