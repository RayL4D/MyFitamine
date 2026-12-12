import { libellePortee } from './format'

// Libellé et couleur du badge d'état (charte : statuts écrits en toutes lettres)
const ETATS = {
  ouvert: { libelle: 'Vote en cours', classe: 'vote-badge-info', point: true },
  a_venir: { libelle: 'À venir', classe: 'vote-badge-attention', point: false },
  valide: { libelle: 'Adoptée', classe: 'vote-badge-succes', point: true },
  rejete: { libelle: 'Rejetée', classe: 'vote-badge-danger', point: true },
}

/** Badges « état » et « portée » d'un vote */
export default function Badges({ vote, avecClos = false }) {
  const etat = ETATS[vote.etat]

  return (
    <div className="vote-badges">
      <span className={`vote-badge ${etat.classe}`}>
        {etat.point && <span className="vote-point" />}
        {etat.libelle}
      </span>
      {avecClos && <span className="vote-badge vote-badge-neutre">Clôturé</span>}
      <span className={`vote-badge ${vote.portee === 'association' ? 'vote-badge-association' : 'vote-badge-groupe'}`}>
        {libellePortee(vote)}
      </span>
    </div>
  )
}
