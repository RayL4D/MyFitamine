import { useState } from 'react'
import './Sondages.css'
import { IconeCoche } from './Icones'
import { jourHeure, pluriel, pourcentage } from './format'

/*
 * Un sondage dans le fil de la conversation (maquettes « Sondage à répondre » et « Sondage répondu »).
 *  - Pas encore répondu et pas terminé : on clique sur une réponse pour répondre.
 *  - Déjà répondu ou terminé : chaque réponse affiche une barre, le nombre et le pourcentage.
 */
export default function CarteSondage({ sondage, moi, typeConversation, onRepondre }) {
  const [envoi, setEnvoi] = useState(false)

  const estAuteur = sondage.auteur_id === moi.id
  const repondu = sondage.ma_reponse !== null && sondage.ma_reponse !== undefined
  const voirResultats = repondu || sondage.termine
  const total = sondage.nb_reponses
  const choisie = sondage.options.find((o) => o.id === sondage.ma_reponse)
  const lieu = typeConversation === 'canal' ? 'canal' : 'groupe'

  async function choisir(option) {
    setEnvoi(true)
    await onRepondre(sondage.id, option.id)
    setEnvoi(false)
  }

  return (
    <div className="sondage-ligne">
      <article className="sondage-carte" aria-label={`Sondage : ${sondage.question}`}>
        <header className="sondage-entete">
          <span className="sondage-auteur">{estAuteur ? 'Vous' : sondage.auteur}</span>
          <span className="sondage-badge">{sondage.termine ? 'Sondage terminé' : 'Sondage'}</span>
        </header>

        <p className="sondage-question">{sondage.question}</p>

        {voirResultats ? (
          <ul className="sondage-options">
            {sondage.options.map((o) => {
              const pct = pourcentage(o.nb_reponses, total)
              const maReponse = o.id === sondage.ma_reponse
              return (
                <li key={o.id} className={`sondage-option resultat ${maReponse ? 'choisie' : ''}`}>
                  <span className="sondage-barre" style={{ width: `${pct}%` }} />
                  {maReponse ? <IconeCoche /> : <span className="sondage-sans-icone" />}
                  <span className="sondage-libelle">
                    {o.libelle}
                    {maReponse && <span className="sondage-masque"> (votre réponse)</span>}
                  </span>
                  <span className="sondage-compte">{o.nb_reponses} · {pct} %</span>
                </li>
              )
            })}
          </ul>
        ) : (
          <div className="sondage-options" role="radiogroup" aria-label="Choisissez une réponse">
            {sondage.options.map((o) => (
              <button
                key={o.id}
                type="button"
                role="radio"
                aria-checked="false"
                className="sondage-option"
                disabled={envoi}
                onClick={() => choisir(o)}
              >
                <span className="sondage-radio" />
                <span className="sondage-libelle">{o.libelle}</span>
              </button>
            ))}
          </div>
        )}

        <p className="sondage-infos">
          {pluriel(total, 'réponse')} sur {sondage.nb_membres}
          {' · '}{sondage.termine ? 'Terminé le' : 'Se termine le'} {jourHeure(sondage.date_fin)}
          {' · '}Ouvert à tous les membres du {lieu}
          {' · '}Avis consultatif
        </p>
        <span className="sondage-heure">{sondage.created_at.slice(11, 16)}</span>
      </article>

      {repondu && choisie && <p className="sondage-note">Vous avez répondu « {choisie.libelle} »</p>}
      {!repondu && estAuteur && total === 0 && !sondage.termine && (
        <p className="sondage-note">
          Sondage publié · {pluriel(sondage.nb_membres - 1, 'autre membre')} {sondage.nb_membres - 1 > 1 ? 'peuvent' : 'peut'} répondre
        </p>
      )}
    </div>
  )
}
