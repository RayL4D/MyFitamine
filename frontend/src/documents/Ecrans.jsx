import { useState } from 'react'
import {
  AlertTriangle, ArrowLeft, CheckCheck, Clock, Download, EyeOff, FileText, Image, Landmark, Lock, Plus,
  RotateCcw, Search, Send, ShieldCheck, Trash2, Upload, X,
} from 'lucide-react'
import * as api from './api.js'
import { AccesRefuse, Badge, BoutonIcone, useMessage } from './Elements.jsx'
import { FenetreDemande, FenetreDepot, FenetreSuppression, FenetreVersion } from './Formulaires.jsx'
import { formatDate, libellePortee, libelleReponse, mesGroupes, MOTIFS, nomComplet, STATUTS, useRafraichir } from './outils.js'

/* Les écrans de la partie Documents : liste, détail, mes demandes, mes données, bureau */

// ---------------------------------------------------------------- Liste
export function ListeDocuments({ moi, groupes, onOuvrir }) {
  const [docs, setDocs] = useState([])
  const [filtre, setFiltre] = useState('tous')
  const [recherche, setRecherche] = useState('')
  const [depot, setDepot] = useState(false)
  const [message, afficher] = useMessage()

  const charger = () => api.getDocuments().then(setDocs).catch(console.error)
  useRafraichir(charger, [moi.id]) // les dépôts faits ailleurs apparaissent en 3 s

  const filtres = [
    { cle: 'tous', texte: 'Tous' },
    { cle: 'club', texte: 'Tout le club' },
    ...mesGroupes(moi, groupes).map((g) => ({ cle: `g${g.id}`, texte: g.nom })),
    ...(moi.estBureau ? [{ cle: 'bureau', texte: 'Bureau' }] : []),
  ]
  const correspond = (d) => filtre === 'tous' || d.portee === filtre || (d.portee === 'groupe' && `g${d.groupe}` === filtre)
  const officiels = docs.filter((d) => d.officiel)
  const autres = docs
    .filter((d) => !d.officiel && correspond(d))
    .filter((d) => d.titre.toLowerCase().includes(recherche.toLowerCase()))

  return (
    <section>
      <div className="doc-titre-page">
        <h1>Documents</h1>
        <BoutonIcone icone={Plus} libelle="Déposer un document" variante="principal" onClick={() => setDepot(true)} />
      </div>

      {officiels.length > 0 && (
        <>
          <h2 className="doc-titre-section"><Landmark size={20} /> Documents officiels du bureau</h2>
          <div className="doc-officiels">
            {officiels.map((d) => (
              <button key={d.id} className="doc-carte-officielle" onClick={() => onOuvrir(d.id)}>
                <Badge type="officiel">{d.typeOfficiel}</Badge>
                <strong>{d.titre}</strong>
                <small>Mis à jour le {formatDate(d.versions.at(-1)?.date)}</small>
              </button>
            ))}
          </div>
        </>
      )}

      <h2>Tous les documents</h2>
      <div className="doc-filtres">
        {filtres.map((f) => (
          <button key={f.cle} className={filtre === f.cle ? 'doc-filtre doc-actif' : 'doc-filtre'} onClick={() => setFiltre(f.cle)}>{f.texte}</button>
        ))}
      </div>
      <div className="doc-recherche">
        <Search size={18} />
        <input placeholder="Rechercher un document" value={recherche} onChange={(e) => setRecherche(e.target.value)} />
      </div>

      {autres.length === 0 && <p className="doc-aide">Aucun document.</p>}
      <ul className="doc-liste">
        {autres.map((d) => {
          const derniere = d.versions.at(-1)
          const Icone = /\.(jpe?g|png)$/i.test(derniere?.nom ?? '') ? Image : FileText
          return (
            <li key={d.id}>
              <button className="doc-ligne" onClick={() => onOuvrir(d.id)}>
                <Icone size={24} className="doc-icone" />
                <span className="doc-ligne-texte">
                  <strong>{d.titre}</strong>
                  <small>v{derniere?.numero} · {formatDate(derniere?.date)} · {derniere?.auteur}</small>
                </span>
                {d.masque && <Badge type="danger"><EyeOff size={12} /> Masqué</Badge>}
                <Badge type="info">{libellePortee(d, groupes)}</Badge>
              </button>
            </li>
          )
        })}
      </ul>

      {depot && (
        <FenetreDepot moi={moi} groupes={groupes} onFermer={() => setDepot(false)}
          onDepose={() => { setDepot(false); charger(); afficher('Document publié') }} />
      )}
      {message}
    </section>
  )
}

// ---------------------------------------------------------------- Détail
export function DetailDocument({ moi, groupes, idDocument, onRetour }) {
  const [doc, setDoc] = useState(null)
  const [statut, setStatut] = useState(null) // 403 / 404 / message
  const [fenetre, setFenetre] = useState(null) // demande | version | suppression
  const [message, afficher] = useMessage()

  const charger = () =>
    api.getDocument(idDocument)
      .then((d) => { setDoc(d); setStatut(null) })
      .catch((err) => setStatut(err.types?.includes('ACCES_REFUSE') ? 403 : err.message))
  useRafraichir(charger, [idDocument, moi.id])

  async function telecharger(version) {
    try {
      await api.telecharger(idDocument, version)
    } catch (err) {
      afficher(err.message)
    }
  }

  if (statut === 403) return <AccesRefuse onRetour={onRetour} />
  if (statut) return <div className="doc-vide"><p>{statut}</p><button className="doc-lien" onClick={onRetour}>Retour aux documents</button></div>
  if (!doc) return <p className="doc-aide">Chargement…</p>

  const versions = [...doc.versions].reverse()
  const enAttente = (doc.demandesEnCours ?? []).filter((d) => d.statut === 'en_attente')

  return (
    <section>
      <button className="doc-lien" onClick={onRetour}><ArrowLeft size={18} /> Retour aux documents</button>

      <div className="doc-titre-page">
        <div>
          <h1>{doc.titre}</h1>
          <div className="doc-badges">
            {doc.officiel && <Badge type="officiel">{doc.typeOfficiel}</Badge>}
            <Badge type="info">{libellePortee(doc, groupes)}</Badge>
            {doc.masque && <Badge type="danger">Masqué (données personnelles)</Badge>}
          </div>
        </div>
        <div className="doc-actions">
          <BoutonIcone icone={Download} libelle="Télécharger" onClick={() => telecharger(versions[0])} />
          {doc.peutGerer && <BoutonIcone icone={Upload} libelle="Publier une nouvelle version" onClick={() => setFenetre('version')} />}
          {moi.estBureau
            ? <BoutonIcone icone={Trash2} libelle="Supprimer le document" variante="danger" onClick={() => setFenetre('suppression')} />
            : <BoutonIcone icone={Trash2} libelle="Demander la suppression" variante="danger" onClick={() => setFenetre('demande')} />}
        </div>
      </div>

      {enAttente.length > 0 && (
        <div className="doc-bloc doc-bloc-attention">
          <div className="doc-bloc-titre"><Clock size={20} /> <strong>Demande de suppression en cours</strong></div>
          {enAttente.map((d) => <p key={d.id}>{d.demandeur} — {MOTIFS[d.motif]} : « {d.explication} »</p>)}
          {!moi.estBureau && <small>Vous pouvez publier une version corrigée : le bureau sera prévenu.</small>}
        </div>
      )}

      <h2>Versions</h2>
      <div className="doc-tableau-cadre">
        <table className="doc-tableau">
          <thead>
            <tr><th>Version</th><th>Fichier</th><th>Déposé par</th><th>Date</th><th>Commentaire</th><th></th></tr>
          </thead>
          <tbody>
            {versions.map((v, i) => (
              <tr key={v.numero}>
                <td>v{v.numero} {i === 0 && <Badge type="ok">Actuelle</Badge>}</td>
                <td>
                  {v.nom}
                  {v.imageVerifiee && <small className="doc-verifie"><ShieldCheck size={14} /> Droit à l'image vérifié par {v.imageVerifiee.par}</small>}
                </td>
                <td>{v.auteur}</td>
                <td>{formatDate(v.date)}</td>
                <td>{v.commentaire || '—'}</td>
                <td><BoutonIcone icone={Download} libelle={`Télécharger la v${v.numero}`} onClick={() => telecharger(v)} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {fenetre === 'demande' && (
        <FenetreDemande doc={doc} onFermer={() => setFenetre(null)} onEnvoyee={() => { setFenetre(null); afficher('Demande envoyée au bureau') }} />
      )}
      {fenetre === 'version' && (
        <FenetreVersion doc={doc} demandeEnCours={enAttente.length > 0} onFermer={() => setFenetre(null)}
          onPubliee={() => { setFenetre(null); charger(); afficher('Nouvelle version publiée') }} />
      )}
      {fenetre === 'suppression' && <FenetreSuppression doc={doc} onFermer={() => setFenetre(null)} onSupprime={onRetour} />}
      {message}
    </section>
  )
}

// ---------------------------------------------------------------- Mes demandes
export function MesDemandes({ moi }) {
  const [demandes, setDemandes] = useState([])
  useRafraichir(() => api.getMesDemandes().then(setDemandes).catch(console.error), [moi.id])

  return (
    <section>
      <h1>Mes demandes de suppression</h1>
      {demandes.length === 0 && <p className="doc-aide">Vous n'avez fait aucune demande.</p>}
      <ul className="doc-liste">
        {demandes.map((d) => (
          <li key={d.id} className="doc-carte">
            <div className="doc-carte-entete">
              <strong>{d.docTitre}</strong>
              <div className="doc-badges">
                {d.enRetard && <Badge type="danger">En retard</Badge>}
                <Badge type={STATUTS[d.statut].type}>{STATUTS[d.statut].texte}</Badge>
              </div>
            </div>
            <small>{MOTIFS[d.motif]} · envoyée le {formatDate(d.date)}</small>
            <p>{d.explication}</p>
            {d.statut === 'en_attente' && (
              <small>{d.enRetard
                ? 'Le délai de 7 jours est dépassé : le président du club a été prévenu.'
                : `Le bureau doit répondre avant le ${formatDate(d.dateLimite)}.`}</small>
            )}
            {d.reponse && (
              <p className={d.statut === 'acceptee' ? 'doc-reponse doc-reponse-supprime' : 'doc-reponse'}>
                <strong>{libelleReponse(d.statut)}</strong> {d.reponse}
              </p>
            )}
          </li>
        ))}
      </ul>
    </section>
  )
}

// ---------------------------------------------------------------- Mes données
export function MesDonnees({ moi, groupes }) {
  const nomsGroupes = groupes.filter((g) => moi.groupes.includes(g.id)).map((g) => g.nom)
  return (
    <section>
      <h1>Mes données</h1>
      <div className="doc-carte doc-fiche">
        <div className="doc-fiche-ligne"><span>Nom</span><strong>{nomComplet(moi)}</strong></div>
        <div className="doc-fiche-ligne"><span>Groupes</span><strong>{nomsGroupes.join(', ') || '—'}</strong></div>
        <div className="doc-fiche-ligne"><span>Mineur·e</span><strong>{moi.estMineur ? 'Oui' : 'Non'}</strong></div>
        <div className="doc-fiche-ligne">
          <span>Droit à l'image</span>
          {moi.droitImage ? <Badge type="ok">Accordé</Badge> : <Badge type="danger">Refusé</Badge>}
        </div>
      </div>
      <p className="doc-info doc-lecture-seule">
        <Lock size={16} /> Le droit à l'image est donné à l'inscription (partie Adhésions). Pour le modifier, contactez le bureau.
      </p>
    </section>
  )
}

// ---------------------------------------------------------------- Bureau
export function EspaceBureau({ moi, onOuvrir }) {
  const [onglet, setOnglet] = useState('demandes')
  const [demandes, setDemandes] = useState([])
  const [corbeille, setCorbeille] = useState([])
  const [journal, setJournal] = useState([])
  const [reponseEnCours, setReponseEnCours] = useState(null) // { id, type: 'refus' | 'suppression' }
  const [reponse, setReponse] = useState('')
  const [erreur, setErreur] = useState('')
  const [message, afficher] = useMessage()

  async function charger() {
    try {
      const [d, c, j] = await Promise.all([api.getDemandesBureau(), api.getCorbeille(), api.getJournal()])
      setDemandes(d)
      setCorbeille(c)
      setJournal(j)
    } catch (err) {
      console.error(err)
    }
  }
  useRafraichir(charger, [moi.id]) // les nouvelles demandes arrivent toutes seules

  if (!moi.estBureau) return <AccesRefuse onRetour={() => onOuvrir(null)} />

  async function action(fonction, texte) {
    try {
      await fonction()
      afficher(texte)
    } catch (err) {
      afficher(err.message)
    }
    charger()
  }

  function ouvrirReponse(id, type) {
    setReponseEnCours({ id, type })
    setReponse('')
    setErreur('')
  }

  // Refus ou suppression : dans les deux cas, le texte est envoyé au demandeur
  async function validerReponse() {
    setErreur('')
    try {
      if (reponseEnCours.type === 'refus') {
        await api.refuserDemande(reponseEnCours.id, reponse)
        afficher('Refus envoyé au demandeur')
      } else {
        await api.accepterDemande(reponseEnCours.id, reponse)
        afficher('Document mis à la corbeille, motif envoyé au demandeur')
      }
      setReponseEnCours(null)
      charger()
    } catch (err) {
      setErreur(err.message)
    }
  }

  const aTraiter = demandes
    .filter((d) => d.statut === 'en_attente' || d.statut === 'corrigee')
    .sort((a, b) => Number(b.enRetard) - Number(a.enRetard))
  const traitees = demandes.filter((d) => ['refusee', 'acceptee', 'cloturee'].includes(d.statut))
  const nbRetard = aTraiter.filter((d) => d.enRetard).length

  return (
    <section>
      <h1>Espace bureau</h1>

      {nbRetard > 0 && (
        <div className="doc-bloc doc-bloc-danger">
          <div className="doc-bloc-titre">
            <AlertTriangle size={20} />
            <strong>{nbRetard} demande{nbRetard > 1 ? 's' : ''} en retard (plus de 7 jours) — le président a été prévenu</strong>
          </div>
        </div>
      )}

      <div className="doc-onglets" role="tablist">
        <button className={onglet === 'demandes' ? 'doc-actif' : ''} onClick={() => setOnglet('demandes')}>Demandes ({aTraiter.length})</button>
        <button className={onglet === 'corbeille' ? 'doc-actif' : ''} onClick={() => setOnglet('corbeille')}>Corbeille ({corbeille.length})</button>
        <button className={onglet === 'journal' ? 'doc-actif' : ''} onClick={() => setOnglet('journal')}>Journal</button>
      </div>

      {onglet === 'demandes' && (
        <>
          {aTraiter.length === 0 && <p className="doc-aide">Aucune demande à traiter.</p>}
          <ul className="doc-liste">
            {aTraiter.map((d) => (
              <li key={d.id} className={d.enRetard ? 'doc-carte doc-carte-retard' : 'doc-carte'}>
                <div className="doc-carte-entete">
                  <div>
                    <strong>{d.docTitre}</strong>
                    <div className="doc-badges">
                      {d.enRetard && <Badge type="danger">En retard</Badge>}
                      {d.enRetard && d.motif === 'donnees_personnelles' && <Badge type="danger">Document masqué</Badge>}
                      <Badge type={STATUTS[d.statut].type}>{STATUTS[d.statut].texte}</Badge>
                    </div>
                  </div>
                  <div className="doc-actions">
                    <BoutonIcone icone={FileText} libelle="Voir le document" onClick={() => onOuvrir(d.docId)} />
                    {d.statut === 'corrigee'
                      ? <BoutonIcone icone={CheckCheck} libelle="Clôturer la demande" variante="principal"
                          onClick={() => action(() => api.cloturerDemande(d.id), 'Demande clôturée')} />
                      : <BoutonIcone icone={X} libelle="Refuser" onClick={() => ouvrirReponse(d.id, 'refus')} />}
                    <BoutonIcone icone={Trash2} libelle="Supprimer le document" variante="danger" onClick={() => ouvrirReponse(d.id, 'suppression')} />
                  </div>
                </div>
                <small>Demandé par {d.demandeur} le {formatDate(d.date)} · {MOTIFS[d.motif]} · réponse avant le {formatDate(d.dateLimite)}</small>
                <p>« {d.explication} »</p>
                {d.statut === 'corrigee' && <p className="doc-reponse">{d.reponse}</p>}

                {reponseEnCours?.id === d.id && (
                  <div className={reponseEnCours.type === 'suppression' ? 'doc-formulaire doc-bloc doc-bloc-attention' : 'doc-formulaire'}>
                    <label>
                      {reponseEnCours.type === 'refus' ? 'Explication du refus (envoyée au demandeur)' : 'Motif de la suppression (envoyé au demandeur)'}
                      <textarea rows={3} value={reponse} onChange={(e) => setReponse(e.target.value)} />
                    </label>
                    {reponseEnCours.type === 'suppression' && <small>Le document ira dans la corbeille pendant 30 jours.</small>}
                    {erreur && <p className="doc-erreur" role="alert">{erreur}</p>}
                    <div className="doc-actions">
                      <BoutonIcone icone={X} libelle="Annuler" onClick={() => setReponseEnCours(null)} />
                      {reponseEnCours.type === 'refus'
                        ? <BoutonIcone icone={Send} libelle="Envoyer le refus" variante="principal" onClick={validerReponse} />
                        : <BoutonIcone icone={Trash2} libelle="Supprimer et envoyer le motif" variante="danger" onClick={validerReponse} />}
                    </div>
                  </div>
                )}
              </li>
            ))}
          </ul>

          {traitees.length > 0 && (
            <>
              <h2>Demandes traitées</h2>
              <ul className="doc-liste">
                {traitees.map((d) => (
                  <li key={d.id} className="doc-carte">
                    <div className="doc-carte-entete">
                      <strong>{d.docTitre}</strong>
                      <Badge type={STATUTS[d.statut].type}>{STATUTS[d.statut].texte}</Badge>
                    </div>
                    <small>{d.demandeur} · {MOTIFS[d.motif]}</small>
                    {d.reponse && <p className="doc-reponse"><strong>{libelleReponse(d.statut)}</strong> {d.reponse}</p>}
                  </li>
                ))}
              </ul>
            </>
          )}
        </>
      )}

      {onglet === 'corbeille' && (
        <>
          <p className="doc-info">Les documents restent 30 jours dans la corbeille. Seul le bureau peut les restaurer.</p>
          {corbeille.length === 0 && <p className="doc-aide">La corbeille est vide.</p>}
          <ul className="doc-liste">
            {corbeille.map((d) => (
              <li key={d.id} className="doc-carte doc-carte-entete">
                <div>
                  <strong>{d.titre}</strong><br />
                  <small>Supprimé le {formatDate(d.dateSuppression)} · suppression définitive le {formatDate(d.suppressionDefinitive)}</small>
                </div>
                <BoutonIcone icone={RotateCcw} libelle="Restaurer" variante="principal"
                  onClick={() => action(() => api.restaurerDocument(d.id), 'Document restauré')} />
              </li>
            ))}
          </ul>
        </>
      )}

      {onglet === 'journal' && (
        <div className="doc-tableau-cadre">
          <table className="doc-tableau">
            <thead><tr><th>Date</th><th>Qui</th><th>Action</th><th>Document</th></tr></thead>
            <tbody>
              {journal.map((j) => (
                <tr key={j.id}><td>{j.date}</td><td>{j.user}</td><td>{j.action}</td><td>{j.doc}</td></tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      {message}
    </section>
  )
}
