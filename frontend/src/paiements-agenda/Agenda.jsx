import { useEffect, useState } from 'react'
import { api, erreursDe } from './api.js'
import Modale, { Champ, Confirmation } from './Modale.jsx'
import './PaiementsAgenda.css'

const TYPES = {
  entrainement: { label: 'Entraînement', court: 'Entraînement', cls: 'tr', hex: '#2C6CA8' },
  match: { label: 'Match, compétition', court: 'Match', cls: 'ma', hex: '#A34A08' },
  reunion: { label: 'AG, réunion du bureau', court: 'Réunion', cls: 'me', hex: '#6A4C9C' },
  convivial: { label: 'Événement convivial', court: 'Convivial', cls: 'so', hex: '#2E7D32' },
}
// Couleurs proposées (mêmes valeurs que dans le contrôleur Agenda.php)
const COULEURS = { '#2C6CA8': 'Bleu', '#00796B': 'Turquoise', '#2E7D32': 'Vert', '#A34A08': 'Orange', '#C62828': 'Rouge', '#AD1457': 'Framboise', '#6A4C9C': 'Violet', '#5F6B78': 'Gris' }
// Couleur choisie pour l'événement ; sans choix, celle de son type (classe CSS)
const teinte = (e) => (e.couleur ? { '--c': e.couleur, '--s': `${e.couleur}1f` } : undefined)
// Erreur du serveur (type) → champ du formulaire où l'afficher
const CHAMPS = { TITRE_INVALIDE: 'titre', TYPE_INVALIDE: 'type', COULEUR_INVALIDE: 'couleur', DEBUT_INVALIDE: 'debut', FIN_INVALIDE: 'fin', VISIBILITE_INVALIDE: 'visibilite', GROUPE_INVALIDE: 'groupe_id', MODALITE_INVALIDE: 'modalite', ADRESSE_MANQUANTE: 'adresse', LIEN_VISIO_INVALIDE: 'lien_visio' }
const VIDE = { titre: '', type: 'entrainement', couleur: '', debut: '', fin: '', visibilite: 'prive', groupe_id: '', modalite: 'presentiel', adresse: '', lien_visio: '' }
const iso = (d) => d.toLocaleDateString('sv-SE') // AAAA-MM-JJ
const date = (s) => new Date(s.replace(' ', 'T'))
const heure = (s) => date(s).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }).replace(':', ' h ')
const jour = (s) => date(s).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' })
const lundi = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate() - ((d.getDay() + 6) % 7))
const pourChamp = (s) => s.slice(0, 16).replace(' ', 'T') // "2026-12-19 19:00:00" → "2026-12-19T19:00"

export default function Agenda() {
  const [ref, setRef] = useState(new Date())
  const [vue, setVue] = useState('mois')
  const [publique, setPublique] = useState(false)
  const [evenements, setEvenements] = useState([])
  const [choixId, setChoixId] = useState(null)
  const [version, setVersion] = useState(0) // incrémentée pour recharger après une modification
  const [groupes, setGroupes] = useState([])
  const [form, setForm] = useState(null) // événement en cours de création / modification
  const [erreurs, setErreurs] = useState({})
  const [confirmer, setConfirmer] = useState(false)
  const [message, setMessage] = useState(null) // erreur d'une annulation
  const [typesVisibles, setTypesVisibles] = useState(Object.keys(TYPES)) // filtre par type

  // Jours affichés : semaines complètes du mois, ou une seule semaine
  const debut = vue === 'mois' ? lundi(new Date(ref.getFullYear(), ref.getMonth(), 1)) : lundi(ref)
  const nbJours = vue === 'mois' ? Math.ceil(((new Date(ref.getFullYear(), ref.getMonth() + 1, 0) - debut) / 864e5 + 1) / 7) * 7 : 7
  const jours = Array.from({ length: nbJours }, (_, i) => new Date(debut.getFullYear(), debut.getMonth(), debut.getDate() + i))

  useEffect(() => {
    api(`/api/evenements?debut=${iso(jours[0])}&fin=${iso(jours.at(-1))}${publique ? '&public=1' : ''}`)
      .then(setEvenements).catch(() => setEvenements([]))
  }, [iso(jours[0]), nbJours, publique, version]) // eslint-disable-line react-hooks/exhaustive-deps
  useEffect(() => { api('/api/agenda/groupes').then(setGroupes).catch(() => {}) }, [])

  const decaler = (sens) => setRef(vue === 'mois'
    ? new Date(ref.getFullYear(), ref.getMonth() + sens, 1)
    : new Date(ref.getFullYear(), ref.getMonth(), ref.getDate() + 7 * sens))
  const aujourdhui = iso(new Date())
  const affiches = evenements.filter((e) => typesVisibles.includes(e.type))
  const prochains = affiches.filter((e) => e.debut.slice(0, 10) >= aujourdhui).slice(0, 5)
  const basculerType = (k) => setTypesVisibles((v) => (v.includes(k) ? v.filter((t) => t !== k) : [...v, k]))
  const choix = evenements.find((e) => e.id === choixId)

  // Création / modification / annulation (bureau uniquement, EX-AG-02)
  const ouvrir = (e) => {
    setErreurs({})
    setForm(e ? { ...VIDE, ...e, debut: pourChamp(e.debut), fin: pourChamp(e.fin), groupe_id: e.groupe_id ?? '', couleur: e.couleur ?? '', adresse: e.adresse ?? '', lien_visio: e.lien_visio ?? '' } : VIDE)
  }
  const maj = (champ) => (e) => setForm({ ...form, [champ]: e.target.value })
  const enregistrer = async (e) => {
    e.preventDefault()
    try {
      const { id } = await api(form.id ? `/api/evenements/${form.id}` : '/api/evenements', form.id ? 'PUT' : 'POST', form)
      setForm(null)
      setRef(date(form.debut)) // affiche le mois de l'événement
      setChoixId(String(id))
      setVersion((v) => v + 1)
    } catch (err) {
      setErreurs(erreursDe(err, CHAMPS))
    }
  }
  const annuler = async () => {
    try {
      await api(`/api/evenements/${choix.id}/annuler`, 'PATCH')
      setMessage(null)
    } catch (err) {
      setMessage(erreursDe(err).general)
    }
    setConfirmer(false)
    setVersion((v) => v + 1)
  }

  const Puce = ({ e }) => (
    <button className={`pa-ev pa-ev-${TYPES[e.type].cls} ${+e.est_annule ? 'pa-annule' : ''}`} style={teinte(e)} onClick={() => setChoixId(e.id)}>
      <b>{e.titre}</b>
      <span>{+e.est_annule ? 'Annulé' : `${TYPES[e.type].court} · ${heure(e.debut)}`}</span>
    </button>
  )

  return (
    <div className="pa-page">
      <aside className="pa-gauche">
        <div className="pa-titre-ligne"><h1>Agenda</h1>{!publique && <button className="pa-bouton pa-secondaire pa-petit" onClick={() => ouvrir(null)}>+ Créer un événement</button>}</div>
        <label className="pa-check"><input type="checkbox" checked={publique} onChange={(e) => setPublique(e.target.checked)} /> Voir la partie publique (visiteur)</label>
        <h4>Filtrer par type</h4>
        {Object.entries(TYPES).map(([k, t]) => (
          <label key={k} className="pa-check"><input type="checkbox" checked={typesVisibles.includes(k)} onChange={() => basculerType(k)} /> {t.label}</label>
        ))}
        <h4>Prochains événements</h4>
        {prochains.length === 0 && <p className="pa-muet">Aucun événement à venir sur cette période.</p>}
        {prochains.map((e) => (
          <div key={e.id} className={`pa-ligne ${choixId === e.id ? 'pa-sel' : ''}`} onClick={() => setChoixId(e.id)}>
            <span className={`pa-date pa-ev-${TYPES[e.type].cls}`} style={teinte(e)}>{jour(e.debut).split(' ')[0]}<b>{date(e.debut).getDate()}</b></span>
            <div><b className={+e.est_annule ? 'pa-barre' : ''}>{e.titre}</b><small>{TYPES[e.type].court} · {heure(e.debut)} · {e.modalite === 'distanciel' ? 'Visio' : e.adresse}</small></div>
            {+e.est_annule ? <span className="pa-badge pa-danger">Annulé</span> : null}
          </div>
        ))}
      </aside>

      <main className="pa-centre">
        <header className="pa-entete">
          <button className="pa-fleche" onClick={() => decaler(-1)}>‹</button>
          <div>
            <h2>{vue === 'mois' ? ref.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' }) : `Semaine du ${jours[0].toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' })}`}</h2>
            <small>{publique ? 'Partie publique · événements publics uniquement' : 'Partie adhérents · événements publics, privés et de vos groupes'}</small>
          </div>
          <button className="pa-fleche" onClick={() => decaler(1)}>›</button>
          <div className="pa-bascule">
            {['mois', 'semaine'].map((v) => <button key={v} className={vue === v ? 'pa-on' : ''} onClick={() => setVue(v)}>{v === 'mois' ? 'Mois' : 'Semaine'}</button>)}
          </div>
        </header>
        <div className={`pa-grille pa-${vue}`}>
          {['Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.', 'Dim.'].map((j) => <div key={j} className="pa-jsem">{j}</div>)}
          {jours.map((d) => (
            <div key={iso(d)} className={`pa-case ${vue === 'mois' && d.getMonth() !== ref.getMonth() ? 'pa-hors' : ''} ${choix && choix.debut.startsWith(iso(d)) ? 'pa-sel' : ''}`}>
              <span className={`pa-nbj ${iso(d) === aujourdhui ? 'pa-auj' : ''}`}>{d.getDate()}</span>
              {affiches.filter((e) => e.debut.startsWith(iso(d))).map((e) => <Puce key={e.id} e={e} />)}
            </div>
          ))}
        </div>
      </main>

      <aside className="pa-droite">
        <h3>Détails de l'événement</h3>
        {message && <div className="pa-alerte pa-danger" role="alert">{message}</div>}
        {!choix ? <p className="pa-muet">Cliquez sur un événement pour voir ses détails.</p> : (
          <>
            <p><span className={`pa-badge pa-ev-${TYPES[choix.type].cls}`} style={teinte(choix)}>{TYPES[choix.type].label}</span> <span className="pa-badge pa-neutre">{{ public: 'Public', prive: 'Privé', groupe: `Groupe ${choix.groupe ?? ''}` }[choix.visibilite]}</span></p>
            <h2 className={+choix.est_annule ? 'pa-barre' : ''}>{choix.titre}</h2>
            {+choix.est_annule ? <div className="pa-alerte pa-danger"><b>Événement annulé</b>Il reste affiché jusqu'à sa date prévue.</div> : null}
            <p><b>Date :</b> {jour(choix.debut)} · {heure(choix.debut)} à {heure(choix.fin)}</p>
            {choix.modalite === 'presentiel'
              ? <p><b>Lieu :</b> présentiel · {choix.adresse}</p>
              : <p><b>Lieu :</b> distanciel · {choix.lien_visio ? <a href={choix.lien_visio} target="_blank" rel="noreferrer">Rejoindre la visio</a> : 'lien réservé aux adhérents'}</p>}
            {!publique && !+choix.est_annule && (
              <>
                <h4>Actions du bureau</h4>
                <button className="pa-bouton pa-secondaire" onClick={() => ouvrir(choix)}>Modifier l'événement</button>
                <button className="pa-bouton pa-danger" onClick={() => setConfirmer(true)}>Annuler l'événement</button>
              </>
            )}
          </>
        )}
      </aside>

      {form && (
        <Modale titre={form.id ? 'Modifier l\'événement' : 'Créer un événement'} onFermer={() => setForm(null)}>
          <form onSubmit={enregistrer}>
            {erreurs.general && <div className="pa-alerte pa-danger">{erreurs.general}</div>}
            <Champ label="Titre" erreur={erreurs.titre}><input value={form.titre} onChange={maj('titre')} autoFocus /></Champ>
            <Champ label="Type" erreur={erreurs.type}>
              <select value={form.type} onChange={maj('type')}>{Object.entries(TYPES).map(([k, t]) => <option key={k} value={k}>{t.label}</option>)}</select>
            </Champ>
            <div className={`pa-champ ${erreurs.couleur ? 'pa-en-erreur' : ''}`}>
              <span id="lbl-couleur">Couleur dans l'agenda (repère visuel, au choix)</span>
              <div className="pa-couleurs" role="radiogroup" aria-labelledby="lbl-couleur">
                {[['', TYPES[form.type].hex, 'Couleur du type'], ...Object.entries(COULEURS).map(([hex, nom]) => [hex, hex, nom])].map(([valeur, hex, nom]) => (
                  <button key={nom} type="button" role="radio" aria-checked={form.couleur === valeur} aria-label={nom} title={nom}
                    className={`pa-choix-couleur ${valeur ? '' : 'pa-auto'} ${form.couleur === valeur ? 'pa-on' : ''}`} style={{ '--c': hex }}
                    onClick={() => setForm({ ...form, couleur: valeur })} />
                ))}
                <small>{form.couleur ? COULEURS[form.couleur] : `Couleur du type (${TYPES[form.type].label.toLowerCase()})`}</small>
              </div>
              {erreurs.couleur && <small>{erreurs.couleur}</small>}
            </div>
            <div className="pa-deux">
              <Champ label="Début" erreur={erreurs.debut}><input type="datetime-local" value={form.debut} onChange={maj('debut')} /></Champ>
              <Champ label="Fin" erreur={erreurs.fin}><input type="datetime-local" value={form.fin} onChange={maj('fin')} /></Champ>
            </div>
            <div className="pa-deux">
              <Champ label="Visibilité" erreur={erreurs.visibilite}>
                <select value={form.visibilite} onChange={maj('visibilite')}><option value="public">Public</option><option value="prive">Privé (adhérents)</option><option value="groupe">Un groupe</option></select>
              </Champ>
              {form.visibilite === 'groupe' && (
                <Champ label="Groupe" erreur={erreurs.groupe_id}>
                  <select value={form.groupe_id} onChange={maj('groupe_id')}><option value="">Choisir…</option>{groupes.map((g) => <option key={g.id} value={g.id}>{g.nom}</option>)}</select>
                </Champ>
              )}
            </div>
            <Champ label="Modalité" erreur={erreurs.modalite}>
              <select value={form.modalite} onChange={maj('modalite')}><option value="presentiel">Présentiel</option><option value="distanciel">Distanciel (visio)</option></select>
            </Champ>
            {form.modalite === 'presentiel'
              ? <Champ label="Adresse" erreur={erreurs.adresse}><input value={form.adresse} onChange={maj('adresse')} /></Champ>
              : <Champ label="Lien de visio" erreur={erreurs.lien_visio}><input value={form.lien_visio} onChange={maj('lien_visio')} placeholder="https://…" /></Champ>}
            <div className="pa-actions">
              <button type="button" className="pa-bouton pa-discret" onClick={() => setForm(null)}>Annuler</button>
              <button className="pa-bouton">{form.id ? 'Enregistrer' : 'Créer l\'événement'}</button>
            </div>
          </form>
        </Modale>
      )}
      {confirmer && (
        <Confirmation titre="Annuler cet événement ?" action="Annuler l'événement"
          texte={`« ${choix.titre} » restera affiché dans l'agenda, barré, avec la mention « Annulé ».`}
          onConfirmer={annuler} onFermer={() => setConfirmer(false)} />
      )}
    </div>
  )
}
