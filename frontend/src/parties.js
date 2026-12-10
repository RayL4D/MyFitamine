/*
 * Parties intégrées dans l'application : une ligne par partie, dans l'ordre des onglets.
 * Pour ajouter la vôtre :
 *   1. importez le composant principal de votre dossier src/<partie>/ ;
 *   2. ajoutez une ligne { id, nom, composant } dans PARTIES.
 *
 * Exemple :
 *   import Messagerie from './messagerie/Messagerie.jsx'
 *   { id: 'messagerie', nom: 'Messagerie', composant: Messagerie },
 */
import Vote from './vote/Vote.jsx'

export const PARTIES = [
  { id: 'vote', nom: 'Votes', composant: Vote },
]
