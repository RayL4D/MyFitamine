import { fraction } from './format'

/** Encart « Règles de validation » à côté de la liste ; onModifier n'est fourni qu'au bureau */
export default function ReglesValidation({ parametres, onModifier }) {
  const lignes = [
    ['Quorum', `${fraction(parametres.quorum)} des votants autorisés`],
    ['Majorité', `${fraction(parametres.majorite)} de « pour »`],
    ['Âge minimum', `${parametres.ageMinimumVote} ans`],
  ]

  return (
    <section className="vote-carte">
      <h2 className="vote-titre-encart">Règles de validation</h2>
      <dl className="vote-infos">
        {lignes.map(([libelle, valeur]) => (
          <div key={libelle}>
            <dt>{libelle}</dt>
            <dd>{valeur}</dd>
          </div>
        ))}
      </dl>
      <p className="vote-petit">Définies par le bureau. Un vote garde les règles en vigueur à sa création.</p>
      {onModifier && (
        <div>
          <button className="vote-bouton vote-bouton-contour vote-bouton-petit" onClick={onModifier}>
            Modifier les règles
          </button>
        </div>
      )}
    </section>
  )
}
