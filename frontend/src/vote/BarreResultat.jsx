/** Barre verte (pour) / rouge (contre) et légende chiffrée ; children s'ajoute après la légende */
export default function BarreResultat({ pour, contre, children }) {
  const total = pour + contre
  const partPour = total === 0 ? 0 : (pour / total) * 100

  return (
    <div className="vote-resultat-barre">
      <div className="vote-barre" role="img" aria-label={`${pour} pour, ${contre} contre`}>
        {total > 0 && (
          <>
            <div className="vote-barre-pour" style={{ width: `${partPour}%` }} />
            <div className="vote-barre-contre" />
          </>
        )}
      </div>
      <p className="vote-legende">
        <strong className="vote-texte-succes">{pour} pour</strong>
        <strong className="vote-texte-danger">{contre} contre</strong>
        {children}
      </p>
    </div>
  )
}
