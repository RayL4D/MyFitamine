import { useEffect, useRef, useState } from 'react'
import { creerSondage } from './api'
import { demainSoir, valeurChamp } from './format'
import { IconeCroix, IconeInfo, IconePlus } from './Icones'

const MIN_REPONSES = 2
const MAX_REPONSES = 5

// Chaque réponse a une clé fixe, pour que React ne mélange pas les champs quand on en retire une.
// « auto » : le curseur va dans le champ quand on vient de l'ajouter avec « Ajouter une réponse ».
let prochaineCle = 1
const nouvelleReponse = (auto = false) => ({ cle: prochaineCle++, texte: '', auto })

/*
 * Fenêtre « Créer un sondage » (maquette « Créer un sondage (responsable) »).
 * Sur ordinateur : fenêtre au milieu de l'écran ; sur mobile : plein écran.
 */
export default function CreerSondage({ conv, moi, onFermer, onPublie }) {
  const dialogue = useRef(null)
  const [question, setQuestion] = useState('')
  const [reponses, setReponses] = useState(() => [nouvelleReponse(), nouvelleReponse()])
  const [dateFin, setDateFin] = useState(demainSoir)
  const [erreurs, setErreurs] = useState([])
  const [envoi, setEnvoi] = useState(false)

  // Ouvre la fenêtre (le navigateur gère le fond grisé, la touche Échap et le focus)
  useEffect(() => {
    dialogue.current?.showModal()
  }, [])

  const changerReponse = (cle, texte) => setReponses((avant) => avant.map((r) => (r.cle === cle ? { ...r, texte } : r)))
  const retirerReponse = (cle) => setReponses((avant) => avant.filter((r) => r.cle !== cle))
  const ajouterReponse = () => setReponses((avant) => [...avant, nouvelleReponse(true)])

  async function publier(e) {
    e.preventDefault()
    setEnvoi(true)
    const resultat = await creerSondage(Number(conv.id), {
      auteur_id: moi.id,
      question,
      options: reponses.map((r) => r.texte),
      date_fin: dateFin,
    })
    setEnvoi(false)
    if (resultat.ok) onPublie()
    else setErreurs(resultat.erreurs ?? [])
  }

  return (
    <dialog
      ref={dialogue}
      className="sondage-dialogue"
      aria-labelledby="sondage-titre"
      onCancel={(e) => { e.preventDefault(); onFermer() }}
    >
      <form className="sondage-form" onSubmit={publier}>
        <header className="sondage-form-entete">
          <button type="button" className="sondage-fermer" onClick={onFermer} aria-label="Fermer sans publier">
            <IconeCroix />
          </button>
          <div>
            <h2 id="sondage-titre">Créer un sondage</h2>
            <small>{conv.nom}</small>
          </div>
        </header>

        <div className="sondage-form-corps">
          <label className="sondage-champ">
            <span>Question</span>
            <input value={question} onChange={(e) => setQuestion(e.target.value)} maxLength={255} required
              placeholder="Ex. : Quel jour pour l'entraînement supplémentaire ?" />
          </label>

          <fieldset className="sondage-champ">
            <legend>Réponses ({MIN_REPONSES} à {MAX_REPONSES})</legend>
            {reponses.map((r, i) => (
              <div key={r.cle} className="sondage-champ-reponse">
                <input value={r.texte} onChange={(e) => changerReponse(r.cle, e.target.value)} maxLength={100} autoFocus={r.auto}
                  aria-label={`Réponse ${i + 1}`} placeholder={`Réponse ${i + 1}`} />
                <button type="button" onClick={() => retirerReponse(r.cle)} disabled={reponses.length <= MIN_REPONSES}
                  aria-label={`Retirer la réponse ${i + 1}`}>
                  <IconeCroix />
                </button>
              </div>
            ))}
            {reponses.length < MAX_REPONSES && (
              <button type="button" className="sondage-ajouter" onClick={ajouterReponse}>
                <IconePlus /> Ajouter une réponse
              </button>
            )}
          </fieldset>

          <label className="sondage-champ">
            <span>Fin du sondage</span>
            <input type="datetime-local" value={dateFin} min={valeurChamp(new Date())} required
              onChange={(e) => setDateFin(e.target.value)} />
          </label>

          <p className="sondage-info">
            <IconeInfo />
            Ouvert à tous les membres du {conv.type === 'canal' ? 'canal' : 'groupe'}, y compris les moins de 16 ans.
          </p>

          {erreurs.length > 0 && (
            <div className="sondage-erreurs" role="alert">
              {erreurs.map((er, i) => <p key={i}>{er.detail}</p>)}
            </div>
          )}
        </div>

        <footer className="sondage-form-pied">
          <button type="button" className="sondage-annuler" onClick={onFermer}>Annuler</button>
          <button type="submit" className="sondage-publier" disabled={envoi}>Publier le sondage</button>
        </footer>
      </form>
    </dialog>
  )
}
