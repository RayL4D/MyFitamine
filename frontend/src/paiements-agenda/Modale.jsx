// Fenêtre modale (charte 7.11) : Échap ou clic sur le voile pour fermer
export default function Modale({ titre, onFermer, children }) {
  return (
    <div className="pa-voile" onClick={onFermer} onKeyDown={(e) => e.key === 'Escape' && onFermer()}>
      <div className="pa-modale" role="dialog" aria-modal="true" onClick={(e) => e.stopPropagation()}>
        <h3>{titre}</h3>
        {children}
      </div>
    </div>
  )
}

// Champ de formulaire (charte 7.2) : étiquette, saisie, message d'erreur
export const Champ = ({ label, erreur, children }) => (
  <label className={`pa-champ ${erreur ? 'pa-en-erreur' : ''}`}>
    <span>{label}</span>
    {children}
    {erreur && <small>{erreur}</small>}
  </label>
)

// Confirmation d'une action irréversible
export const Confirmation = ({ titre, texte, action, onConfirmer, onFermer }) => (
  <Modale titre={titre} onFermer={onFermer}>
    <p>{texte}</p>
    <div className="pa-actions">
      <button type="button" className="pa-bouton pa-discret" onClick={onFermer} autoFocus>Retour</button>
      <button type="button" className="pa-bouton pa-danger" onClick={onConfirmer}>{action}</button>
    </div>
  </Modale>
)
