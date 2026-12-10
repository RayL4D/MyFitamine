import { useEffect, useState } from 'react'
import { api, erreursDe } from './api.js'
import Modale, { Champ, Confirmation } from './Modale.jsx'
import './PaiementsAgenda.css'

const euros = (n) => `${Number(n).toLocaleString('fr-FR')} €`
const ETATS = { 'Non payé': 'pa-danger', Partiel: 'pa-attente', 'À jour': 'pa-succes' }
// Erreur du serveur (type) → champ du formulaire où l'afficher
const CHAMPS = { ADHERENT_INCONNU: 'adherent_id', DATE_INVALIDE: 'date_paiement', MONTANT_INVALIDE: 'montant', DEPASSEMENT: 'montant', PERIODE_INVALIDE: 'periode' }
const Badge = ({ etat }) => <span className={`pa-badge ${ETATS[etat]}`}>● {etat}</span>

export default function Paiements() {
  const [cotisations, setCotisations] = useState([])
  const [choixId, setChoixId] = useState(null)
  const [historique, setHistorique] = useState([])
  const [recherche, setRecherche] = useState('')
  const [rapport, setRapport] = useState(null)
  const [form, setForm] = useState(null) // paiement en cours de saisie / modification
  const [erreurs, setErreurs] = useState({})
  const [aSupprimer, setASupprimer] = useState(null)
  const [message, setMessage] = useState(null) // erreur d'une suppression

  const charger = () => api('/api/cotisations').then(setCotisations).catch(() => setCotisations([]))
  useEffect(() => { charger() }, [])
  useEffect(() => {
    if (choixId) api(`/api/adherents/${choixId}/paiements`).then(setHistorique)
  }, [choixId, cotisations])

  // Import du tableur Excel (EX-PA-01)
  const importer = async (e) => {
    const fichier = e.target.files[0]
    if (!fichier) return
    const donnees = new FormData()
    donnees.append('fichier', fichier)
    const reponse = await fetch('/api/paiements/import', { method: 'POST', body: donnees, headers: { Accept: 'application/json' } })
    const resultat = await reponse.json().catch(() => ({}))
    setRapport(resultat.ok
      ? { ...resultat.rapport, nom: fichier.name, date: new Date().toLocaleDateString('fr-FR') }
      : { erreur: erreursDe(resultat).general })
    e.target.value = ''
    charger()
  }

  // Saisie / modification / suppression d'un paiement (EX-PA-03)
  const ouvrir = (p) => {
    setErreurs({})
    setForm(p ? { ...p, periode: p.periode ?? '', ancien: p } : { adherent_id: choixId ?? '', date_paiement: new Date().toLocaleDateString('sv-SE'), montant: '', periode: '' })
  }
  const maj = (champ) => (e) => setForm({ ...form, [champ]: e.target.value })
  const enregistrer = async (e) => {
    e.preventDefault()
    try {
      await api(form.id ? `/api/paiements/${form.id}` : '/api/paiements', form.id ? 'PUT' : 'POST', form)
      setChoixId(String(form.adherent_id))
      setForm(null)
      charger()
    } catch (err) {
      setErreurs(erreursDe(err, CHAMPS))
    }
  }
  const supprimer = async () => {
    try {
      await api(`/api/paiements/${aSupprimer.id}`, 'DELETE')
      setMessage(null)
    } catch (err) {
      setMessage(erreursDe(err).general)
    }
    setASupprimer(null)
    charger()
  }

  const choix = cotisations.find((c) => c.adherent_id === choixId)
  // Reste à payer de l'adhérent du formulaire (en modification, l'ancien montant est remis au reste)
  const resteForm = (() => {
    const c = form && cotisations.find((x) => x.adherent_id === String(form.adherent_id))
    if (!c) return null
    return Number(c.reste_a_payer) + (form.ancien && String(form.ancien.adherent_id) === c.adherent_id ? Number(form.ancien.montant) : 0)
  })()
  const total = (champ) => cotisations.reduce((s, c) => s + Number(c[champ]), 0)
  const visibles = cotisations.filter((c) => `${c.nom} ${c.prenom}`.toLowerCase().includes(recherche.toLowerCase()))
  const dateFr = (d) => new Date(d).toLocaleDateString('fr-FR')

  return (
    <div className="pa-page">
      <aside className="pa-gauche">
        <div className="pa-titre-ligne"><h1>Paiements</h1><button className="pa-bouton pa-secondaire pa-petit" onClick={() => ouvrir(null)}>+ Saisir un paiement</button></div>
        <input className="pa-recherche" placeholder="Rechercher un adhérent" value={recherche} onChange={(e) => setRecherche(e.target.value)} />
        {Object.keys(ETATS).map((etat) => (
          <div key={etat}>
            <h4>{etat}</h4>
            {visibles.filter((c) => c.etat === etat).map((c) => (
              <div key={c.adherent_id} className={`pa-ligne ${c.adherent_id === choixId ? 'pa-sel' : ''}`} onClick={() => setChoixId(c.adherent_id)}>
                <span className="pa-avatar">{c.prenom[0]}{c.nom[0]}</span>
                <div><b>{c.prenom} {c.nom}</b><small>{c.statut} · {c.formule}</small></div>
                <div className="pa-droite-txt"><b>{euros(c.reste_a_payer)}</b><Badge etat={c.etat} /></div>
              </div>
            ))}
          </div>
        ))}
      </aside>

      <main className="pa-centre">
        {message && <div className="pa-alerte pa-danger pa-message" role="alert">{message}</div>}
        {!choix ? <p className="pa-muet pa-vide">Choisissez un adhérent dans la liste.</p> : (
          <>
            <header className="pa-entete">
              <span className="pa-avatar pa-grand">{choix.prenom[0]}{choix.nom[0]}</span>
              <div><h2>{choix.prenom} {choix.nom}</h2><small>Adhérent n° {choix.adherent_id} · {choix.statut} · formule {choix.formule}</small></div>
              <Badge etat={choix.etat} />
            </header>
            <div className="pa-contenu">
              <div className="pa-stats">
                <div className="pa-carte"><small>Montant dû</small><b>{euros(choix.montant_du)}</b></div>
                <div className="pa-carte"><small>Montant payé</small><b className="pa-txt-succes">{euros(choix.montant_paye)}</b></div>
                <div className="pa-carte"><small>Reste à payer</small><b className="pa-txt-attente">{euros(choix.reste_a_payer)}</b></div>
              </div>
              <div className="pa-titre-ligne"><h3>Historique des paiements</h3><button className="pa-bouton pa-petit" onClick={() => ouvrir(null)} disabled={Number(choix.reste_a_payer) <= 0}
                title={Number(choix.reste_a_payer) <= 0 ? 'Cotisation déjà réglée' : undefined}>+ Ajouter un paiement</button></div>
              <table>
                <thead><tr><th>Date</th><th className="pa-num">Montant</th><th>Mode</th><th>Période</th><th>Origine</th><th></th></tr></thead>
                <tbody>
                  {historique.map((p) => (
                    <tr key={p.id}>
                      <td>{dateFr(p.date_paiement)}</td><td className="pa-num">{euros(p.montant)}</td>
                      <td>Espèces</td><td>{p.periode ?? '—'}</td>
                      <td><span className="pa-badge pa-info">{p.origine === 'import_excel' ? 'Import Excel' : 'Saisie'}</span></td>
                      <td className="pa-num">
                        <button className="pa-lien" onClick={() => ouvrir(p)}>Modifier</button>
                        <button className="pa-lien pa-rouge" onClick={() => setASupprimer(p)}>Supprimer</button>
                      </td>
                    </tr>
                  ))}
                  {historique.length === 0 && <tr><td colSpan="6" className="pa-muet">Aucun paiement enregistré.</td></tr>}
                </tbody>
              </table>
            </div>
          </>
        )}
      </main>

      <aside className="pa-droite">
        <h3>Lien avec le tableur Excel</h3>
        <label className="pa-bouton">Importer un fichier .xlsx<input type="file" accept=".xlsx" hidden onChange={importer} /></label>
        <a className="pa-bouton pa-secondaire" href="/api/paiements/export">Exporter en Excel</a>
        <a className="pa-lien pa-bloc" href="/modele_paiements.xlsx" download>Télécharger le modèle vide</a>
        {rapport && (rapport.erreur
          ? <div className="pa-alerte pa-danger"><b>Import refusé</b>{rapport.erreur}</div>
          : <>
              <h4>Dernier import · {rapport.date}</h4>
              <div className="pa-alerte pa-succes"><b>{rapport.importes} paiement(s) importé(s)</b>{rapport.nom}{rapport.doublons > 0 && ` · ${rapport.doublons} déjà enregistré(s), ignoré(s)`}</div>
              {rapport.refuses.length > 0 && (
                <div className="pa-alerte pa-danger"><b>{rapport.refuses.length} ligne(s) refusée(s)</b>
                  {rapport.refuses.map((r) => <span key={r.ligne}>Ligne {r.ligne} : {r.raison}</span>)}
                </div>
              )}
            </>)}
        <h4>Saison 2026-2027</h4>
        <p className="pa-total">Total attendu <b>{euros(total('montant_du'))}</b></p>
        <p className="pa-total">Total encaissé <b className="pa-txt-succes">{euros(total('montant_paye'))}</b></p>
        <p className="pa-total">Reste à encaisser <b className="pa-txt-attente">{euros(total('reste_a_payer'))}</b></p>
      </aside>

      {form && (
        <Modale titre={form.id ? 'Modifier le paiement' : 'Saisir un paiement'} onFermer={() => setForm(null)}>
          <form onSubmit={enregistrer}>
            {erreurs.general && <div className="pa-alerte pa-danger">{erreurs.general}</div>}
            {resteForm !== null && resteForm <= 0 && <div className="pa-alerte pa-info"><b>Cotisation déjà réglée</b>Cet adhérent n'a plus rien à payer : aucun paiement supplémentaire possible.</div>}
            <Champ label="Adhérent" erreur={erreurs.adherent_id}>
              <select value={form.adherent_id} onChange={maj('adherent_id')} autoFocus>
                <option value="">Choisir…</option>
                {cotisations.map((c) => <option key={c.adherent_id} value={c.adherent_id}>{c.nom} {c.prenom} (n° {c.adherent_id})</option>)}
              </select>
            </Champ>
            <div className="pa-deux">
              <Champ label="Date" erreur={erreurs.date_paiement}><input type="date" value={form.date_paiement} onChange={maj('date_paiement')} /></Champ>
              <Champ label={resteForm > 0 ? `Montant (€), reste ${euros(resteForm)}` : 'Montant (€), en espèces'} erreur={erreurs.montant}>
                <input type="number" step="0.01" min="0" max={resteForm > 0 ? resteForm : undefined} value={form.montant} onChange={maj('montant')} />
              </Champ>
            </div>
            <Champ label="Période (facultatif)" erreur={erreurs.periode}><input value={form.periode} onChange={maj('periode')} placeholder="Ex. Novembre, Saison complète" /></Champ>
            <div className="pa-actions">
              <button type="button" className="pa-bouton pa-discret" onClick={() => setForm(null)}>Annuler</button>
              <button className="pa-bouton" disabled={resteForm !== null && resteForm <= 0}>Enregistrer</button>
            </div>
          </form>
        </Modale>
      )}
      {aSupprimer && (
        <Confirmation titre="Supprimer ce paiement ?" action="Supprimer"
          texte={`Le paiement de ${euros(aSupprimer.montant)} du ${dateFr(aSupprimer.date_paiement)} sera supprimé définitivement et l'état de la cotisation recalculé.`}
          onConfirmer={supprimer} onFermer={() => setASupprimer(null)} />
      )}
    </div>
  )
}
