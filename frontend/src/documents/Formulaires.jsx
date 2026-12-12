import { useEffect, useState } from 'react'
import { Camera, Send, ShieldCheck, Trash2, Upload } from 'lucide-react'
import { deposer, demanderSuppression, getSansDroitImage, publierVersion, supprimerDocument } from './api.js'
import { Badge, BoutonIcone, Fenetre } from './Elements.jsx'
import FloutageVisages from './FloutageVisages.jsx'
import { estImage, mesGroupes, MOTIFS, TYPES_OFFICIELS, verifierFichier } from './outils.js'

/* Fenêtres de saisie : dépôt, nouvelle version, demande de suppression, suppression par le bureau */

/** Droit à l'image : liste des personnes de l'espace sans accord + case à cocher */
function VerificationImage({ portee, groupeId, confirme, onChange }) {
  const [personnes, setPersonnes] = useState(null)

  useEffect(() => {
    setPersonnes(null)
    getSansDroitImage(portee, groupeId).then(setPersonnes).catch(() => setPersonnes([]))
  }, [portee, groupeId])

  if (personnes === null) return <p className="doc-aide">Vérification du droit à l'image…</p>
  if (personnes.length === 0) {
    return (
      <div className="doc-bloc doc-bloc-ok">
        <ShieldCheck size={20} /> Toutes les personnes de cet espace ont donné leur droit à l'image.
      </div>
    )
  }
  return (
    <div className="doc-bloc doc-bloc-attention">
      <div className="doc-bloc-titre">
        <Camera size={20} />
        <strong>Droit à l'image — {personnes.length} personne{personnes.length > 1 ? 's' : ''} sans accord</strong>
      </div>
      <ul className="doc-personnes">
        {personnes.map((p) => (
          <li key={p.id}>{p.nom} {p.mineur && <Badge>Mineur</Badge>}</li>
        ))}
      </ul>
      <label className="doc-case">
        <input type="checkbox" checked={confirme} onChange={(e) => onChange(e.target.checked)} />
        Aucune de ces personnes n'est reconnaissable sur la photo (absente ou floutée)
      </label>
      <small>Si l'une d'elles apparaît, floutez son visage ci-dessous avant de publier.</small>
    </div>
  )
}

/** Choix du fichier + vérification de l'image + floutage, partagé par le dépôt et la nouvelle version */
function ChampFichier({ fichier, setFichier, setFichierFloute, setConfirmation, portee, groupeId, confirmation }) {
  return (
    <>
      <label>
        Fichier (PDF, Word, ODT, Excel, JPG, PNG — 20 Mo max)
        <input type="file" onChange={(e) => { setFichier(e.target.files[0] ?? null); setFichierFloute(null); setConfirmation(false) }} />
      </label>
      {estImage(fichier) && (
        <>
          <VerificationImage portee={portee} groupeId={groupeId} confirme={confirmation} onChange={setConfirmation} />
          <FloutageVisages fichier={fichier} onChange={setFichierFloute} />
        </>
      )}
    </>
  )
}

function CaseSante({ coche, onChange }) {
  return (
    <label className="doc-case">
      <input type="checkbox" checked={coche} onChange={(e) => onChange(e.target.checked)} />
      Ce document ne contient pas de données médicales
    </label>
  )
}

export function FenetreDepot({ moi, groupes, onFermer, onDepose }) {
  const possibles = mesGroupes(moi, groupes)
  const [titre, setTitre] = useState('')
  const [portee, setPortee] = useState(possibles.length > 0 ? 'groupe' : 'club')
  const [groupeId, setGroupeId] = useState(possibles[0]?.id ?? null)
  const [fichier, setFichier] = useState(null)
  const [fichierFloute, setFichierFloute] = useState(null)
  const [officiel, setOfficiel] = useState(false)
  const [typeOfficiel, setTypeOfficiel] = useState(TYPES_OFFICIELS[0])
  const [sansSante, setSansSante] = useState(false)
  const [confirmation, setConfirmation] = useState(false)
  const [erreur, setErreur] = useState('')

  async function envoyer(e) {
    e.preventDefault()
    const probleme = verifierFichier(fichier)
    if (probleme) return setErreur(probleme)
    setErreur('')
    try {
      await deposer({ titre, portee, groupeId, fichier: fichierFloute ?? fichier, officiel, typeOfficiel, sansSante, confirmationImage: confirmation })
      onDepose()
    } catch (err) {
      setErreur(err.message)
    }
  }

  return (
    <Fenetre titre="Déposer un document" onFermer={onFermer}>
      <form onSubmit={envoyer} className="doc-formulaire">
        <label>
          Titre
          <input value={titre} onChange={(e) => setTitre(e.target.value)} placeholder="Ex : Planning des matchs" />
        </label>
        <label>
          Qui peut voir ce document ?
          <select value={portee} onChange={(e) => { setPortee(e.target.value); setConfirmation(false) }}>
            {possibles.length > 0 && <option value="groupe">Un groupe</option>}
            <option value="club">Tout le club{moi.estBureau ? '' : ' (photos uniquement)'}</option>
            {moi.estBureau && <option value="bureau">Bureau uniquement</option>}
          </select>
        </label>
        {portee === 'groupe' && (
          <label>
            Groupe
            <select value={groupeId ?? ''} onChange={(e) => { setGroupeId(Number(e.target.value)); setConfirmation(false) }}>
              {possibles.map((g) => <option key={g.id} value={g.id}>{g.nom}</option>)}
            </select>
          </label>
        )}
        <ChampFichier fichier={fichier} setFichier={setFichier} setFichierFloute={setFichierFloute} setConfirmation={setConfirmation}
          portee={portee} groupeId={groupeId} confirmation={confirmation} />
        {moi.estBureau && portee === 'club' && (
          <>
            <label className="doc-case">
              <input type="checkbox" checked={officiel} onChange={(e) => setOfficiel(e.target.checked)} />
              Document officiel du bureau (mis en avant pour tous)
            </label>
            {officiel && (
              <label>
                Type de document officiel
                <select value={typeOfficiel} onChange={(e) => setTypeOfficiel(e.target.value)}>
                  {TYPES_OFFICIELS.map((t) => <option key={t}>{t}</option>)}
                </select>
              </label>
            )}
          </>
        )}
        <CaseSante coche={sansSante} onChange={setSansSante} />
        {erreur && <p className="doc-erreur" role="alert">{erreur}</p>}
        <div className="doc-actions">
          <BoutonIcone icone={Upload} libelle="Déposer" type="submit" variante="principal" />
        </div>
      </form>
    </Fenetre>
  )
}

export function FenetreVersion({ doc, demandeEnCours, onFermer, onPubliee }) {
  const [fichier, setFichier] = useState(null)
  const [fichierFloute, setFichierFloute] = useState(null)
  const [commentaire, setCommentaire] = useState('')
  const [sansSante, setSansSante] = useState(false)
  const [confirmation, setConfirmation] = useState(false)
  const [erreur, setErreur] = useState('')

  async function envoyer(e) {
    e.preventDefault()
    const probleme = verifierFichier(fichier)
    if (probleme) return setErreur(probleme)
    setErreur('')
    try {
      await publierVersion(doc.id, { fichier: fichierFloute ?? fichier, commentaire, sansSante, confirmationImage: confirmation })
      onPubliee()
    } catch (err) {
      setErreur(err.message)
    }
  }

  return (
    <Fenetre titre={`Nouvelle version (v${doc.versions.length + 1})`} onFermer={onFermer}>
      <form onSubmit={envoyer} className="doc-formulaire">
        {demandeEnCours && (
          <p className="doc-info">Une demande de suppression est en cours. Publier une version corrigée la passe en « Corrigée » : le bureau pourra la clôturer.</p>
        )}
        <ChampFichier fichier={fichier} setFichier={setFichier} setFichierFloute={setFichierFloute} setConfirmation={setConfirmation}
          portee={doc.portee} groupeId={doc.groupe} confirmation={confirmation} />
        <label>
          Qu'est-ce qui change ?
          <input value={commentaire} onChange={(e) => setCommentaire(e.target.value)} placeholder="Ex : numéro de téléphone retiré" />
        </label>
        <CaseSante coche={sansSante} onChange={setSansSante} />
        {erreur && <p className="doc-erreur" role="alert">{erreur}</p>}
        <div className="doc-actions">
          <BoutonIcone icone={Upload} libelle="Publier la version" type="submit" variante="principal" />
        </div>
      </form>
    </Fenetre>
  )
}

export function FenetreDemande({ doc, onFermer, onEnvoyee }) {
  const [motif, setMotif] = useState('')
  const [explication, setExplication] = useState('')
  const [erreur, setErreur] = useState('')

  async function envoyer(e) {
    e.preventDefault()
    setErreur('')
    try {
      await demanderSuppression(doc.id, motif, explication)
      onEnvoyee()
    } catch (err) {
      setErreur(err.message)
    }
  }

  return (
    <Fenetre titre="Demander la suppression" onFermer={onFermer}>
      <form onSubmit={envoyer} className="doc-formulaire">
        <p className="doc-info">Le bureau décide sous 7 jours. Le document reste visible en attendant.</p>
        <label>
          Motif
          <select value={motif} onChange={(e) => setMotif(e.target.value)}>
            <option value="">— Choisir —</option>
            {Object.entries(MOTIFS).map(([cle, texte]) => <option key={cle} value={cle}>{texte}</option>)}
          </select>
        </label>
        <label>
          Explication
          <textarea rows={4} value={explication} onChange={(e) => setExplication(e.target.value)} />
          <small className={explication.trim().length < 10 ? 'doc-compteur doc-rouge' : 'doc-compteur'}>
            {explication.trim().length} / 10 caractères minimum
          </small>
        </label>
        {erreur && <p className="doc-erreur" role="alert">{erreur}</p>}
        <div className="doc-actions">
          <BoutonIcone icone={Send} libelle="Envoyer la demande" type="submit" variante="principal" />
        </div>
      </form>
    </Fenetre>
  )
}

export function FenetreSuppression({ doc, onFermer, onSupprime }) {
  const [motif, setMotif] = useState('')
  const [erreur, setErreur] = useState('')

  async function valider(e) {
    e.preventDefault()
    setErreur('')
    try {
      await supprimerDocument(doc.id, motif)
      onSupprime()
    } catch (err) {
      setErreur(err.message)
    }
  }

  return (
    <Fenetre titre="Supprimer le document" onFermer={onFermer}>
      <form onSubmit={valider} className="doc-formulaire">
        <p className="doc-info">« {doc.titre} » ira dans la corbeille pendant 30 jours. Le bureau pourra le restaurer.</p>
        <label>
          Motif (écrit dans le journal et envoyé aux demandeurs éventuels)
          <textarea rows={3} value={motif} onChange={(e) => setMotif(e.target.value)} />
        </label>
        {erreur && <p className="doc-erreur" role="alert">{erreur}</p>}
        <div className="doc-actions">
          <BoutonIcone icone={Trash2} libelle="Mettre à la corbeille" type="submit" variante="danger" />
        </div>
      </form>
    </Fenetre>
  )
}
