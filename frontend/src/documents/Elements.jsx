import { useState } from 'react'
import { CheckCircle, Lock, X } from 'lucide-react'

/* Petits composants communs aux écrans de la partie Documents */

/** Bouton icône : le texte est dans title (infobulle) et aria-label (lecteur d'écran) */
export function BoutonIcone({ icone: Icone, libelle, onClick, variante = 'normal', type = 'button', disabled }) {
  return (
    <button type={type} className={`doc-btn-icone doc-btn-${variante}`} aria-label={libelle} title={libelle} onClick={onClick} disabled={disabled}>
      <Icone size={20} />
    </button>
  )
}

/** type : info | ok | attente | danger | neutre | officiel */
export function Badge({ type = 'neutre', children }) {
  return <span className={`doc-badge doc-badge-${type}`}>{children}</span>
}

export function Fenetre({ titre, onFermer, children }) {
  return (
    <div className="doc-fenetre-fond" onClick={onFermer}>
      <div className="doc-fenetre" role="dialog" aria-label={titre} onClick={(e) => e.stopPropagation()}>
        <div className="doc-fenetre-entete">
          <h2>{titre}</h2>
          <BoutonIcone icone={X} libelle="Fermer" onClick={onFermer} />
        </div>
        {children}
      </div>
    </div>
  )
}

/** Petit message vert qui disparaît après 3 secondes */
export function useMessage() {
  const [message, setMessage] = useState(null)
  const afficher = (texte) => {
    setMessage(texte)
    setTimeout(() => setMessage(null), 3000)
  }
  const element = message ? (
    <div className="doc-message" role="status">
      <CheckCircle size={18} /> {message}
    </div>
  ) : null
  return [element, afficher]
}

export function AccesRefuse({ onRetour }) {
  return (
    <div className="doc-vide">
      <Lock size={48} />
      <h2>Accès refusé</h2>
      <p>Vous n'avez pas accès à ce document.</p>
      <button className="doc-lien" onClick={onRetour}>Retour aux documents</button>
    </div>
  )
}
