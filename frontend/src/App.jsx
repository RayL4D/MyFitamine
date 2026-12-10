import { useState } from 'react'
import { PARTIES } from './parties'
import './App.css'

/*
 * Coque commune de MyFitamine : barre du haut + un onglet par partie.
 * Pour ajouter votre partie, ne modifiez pas ce fichier : ajoutez une ligne dans src/parties.js.
 */
export default function App() {
  const [idPartie, setIdPartie] = useState(PARTIES[0]?.id ?? null)
  const partie = PARTIES.find((p) => p.id === idPartie)
  const Composant = partie?.composant

  return (
    <div className="coque">
      <header className="barre">
        <img src="/favicon.svg" alt="" className="barre-logo" />
        <strong className="marque">My<span>Fitamine</span></strong>
        <nav className="onglets" aria-label="Parties de l'application">
          {PARTIES.map((p) => (
            <button
              key={p.id}
              className={p.id === idPartie ? 'actif' : ''}
              aria-current={p.id === idPartie ? 'page' : undefined}
              onClick={() => setIdPartie(p.id)}
            >
              {p.nom}
            </button>
          ))}
        </nav>
      </header>

      <main className="contenu">
        {Composant ? (
          <Composant />
        ) : (
          <div className="accueil">
            <img src="/favicon.svg" alt="" />
            <h1>MyFitamine</h1>
            <p>Aucune partie n'est encore intégrée. Ajoutez la vôtre dans <code>src/parties.js</code>.</p>
          </div>
        )}
      </main>
    </div>
  )
}
