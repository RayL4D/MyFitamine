import { useEffect, useState } from 'react'
import Editeur from './Editeur'

export default function PropositionPartagee() {
  const params = new URLSearchParams(window.location.search)
  const propositionId = params.get('prop') || '1'
  const pseudo = params.get('pseudo') || 'resp'
  const couleur = params.get('couleur') || '#2C6CA8'
  const role = params.get('role') || 'membre'      // simulation du rôle : pas de connexion dans le PoC
  const [proposition, setProposition] = useState(null)

  useEffect(() => {
    fetch(`/api/proposition/${propositionId}`)
      .then(r => r.json())
      .then(setProposition)
  }, [propositionId])

  if (!proposition) return <p>Chargement…</p>

  return (
    <div>
      <h1>{proposition.titre}</h1>
      <p>Vous êtes : {role}</p>
      <div style={{ border: '1px solid #7D8A9A', borderRadius: 8, padding: 12, minHeight: 150 }}>
        <Editeur
          propositionId={propositionId}
          pseudo={pseudo}
          couleur={couleur}
          etatInitial={proposition.etat}
          estResponsable={role === 'responsable'}
        />
      </div>
    </div>
  )
}