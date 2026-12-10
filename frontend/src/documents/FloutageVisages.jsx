import { useEffect, useRef, useState } from 'react'
import { Eraser, ScanFace, Undo2 } from 'lucide-react'
import { BoutonIcone } from './Elements.jsx'
import { detecterVisages } from './visages.js'

const BLOCS = 8 // nombre de « carrés » en largeur dans une zone floutée

// Floute une zone en mosaïque : on la réduit à 8 pixels de large puis on la réagrandit sans lissage
function pixeliser(ctx, image, zone) {
  const x = Math.max(0, Math.round(zone.x))
  const y = Math.max(0, Math.round(zone.y))
  const w = Math.min(image.naturalWidth - x, Math.round(zone.w))
  const h = Math.min(image.naturalHeight - y, Math.round(zone.h))
  if (w <= 0 || h <= 0) return

  const petit = document.createElement('canvas')
  petit.width = BLOCS
  petit.height = Math.max(1, Math.round((BLOCS * h) / w))
  petit.getContext('2d').drawImage(image, x, y, w, h, 0, 0, petit.width, petit.height)

  ctx.save()
  ctx.imageSmoothingEnabled = false
  ctx.drawImage(petit, 0, 0, petit.width, petit.height, x, y, w, h)
  ctx.restore()
}

// Photo + zones floutées (+ cadres de couleur à l'écran uniquement)
function dessiner(canvas, image, zones, avecCadres, zoneEnCours) {
  const ctx = canvas.getContext('2d')
  ctx.drawImage(image, 0, 0)
  zones.filter((z) => z.floute).forEach((z) => pixeliser(ctx, image, z))
  if (!avecCadres) return

  ctx.lineWidth = Math.max(2, canvas.width / 250)
  zones.forEach((z) => {
    ctx.strokeStyle = z.floute ? '#2E7D32' : '#F5B400' // vert = flouté, jaune = détecté
    ctx.strokeRect(z.x, z.y, z.w, z.h)
  })
  if (zoneEnCours) {
    ctx.setLineDash([10, 6])
    ctx.strokeStyle = '#2C6CA8'
    ctx.strokeRect(zoneEnCours.x, zoneEnCours.y, zoneEnCours.w, zoneEnCours.h)
    ctx.setLineDash([])
  }
}

const rectangle = (a, b) => ({ x: Math.min(a.x, b.x), y: Math.min(a.y, b.y), w: Math.abs(b.x - a.x), h: Math.abs(b.y - a.y) })

/**
 * fichier : la photo d'origine choisie
 * onChange(fichierFloute) : la photo floutée (envoyée à la place de l'originale), ou null si rien n'est flouté
 */
export default function FloutageVisages({ fichier, onChange }) {
  const canvasRef = useRef(null)
  const imageRef = useRef(null)
  const debutRef = useRef(null)
  const [zones, setZones] = useState([]) // { x, y, w, h, floute, auto }
  const [chargee, setChargee] = useState(false)
  const [analyse, setAnalyse] = useState(false)
  const [message, setMessage] = useState('')

  // 1. Charger la photo dans le canvas
  useEffect(() => {
    setChargee(false)
    setZones([])
    setMessage('')
    const url = URL.createObjectURL(fichier)
    const image = new Image()
    image.onload = () => {
      imageRef.current = image
      canvasRef.current.width = image.naturalWidth
      canvasRef.current.height = image.naturalHeight
      setChargee(true)
    }
    image.src = url
    return () => URL.revokeObjectURL(url)
  }, [fichier])

  // 2. À chaque changement : redessiner + fabriquer le fichier flouté (sans les cadres)
  useEffect(() => {
    if (!chargee) return
    const image = imageRef.current
    dessiner(canvasRef.current, image, zones, true)

    if (!zones.some((z) => z.floute)) {
      onChange(null)
      return
    }
    const exportCanvas = document.createElement('canvas')
    exportCanvas.width = image.naturalWidth
    exportCanvas.height = image.naturalHeight
    dessiner(exportCanvas, image, zones, false)

    const type = fichier.type === 'image/png' ? 'image/png' : 'image/jpeg'
    exportCanvas.toBlob((blob) => {
      const nom = fichier.name.replace(/(\.[^.]+)$/, '_floute$1')
      onChange(new File([blob], nom, { type }))
    }, type, 0.92)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [zones, chargee])

  // 3. Détection automatique des visages (MediaPipe)
  async function detecter() {
    setAnalyse(true)
    setMessage('')
    try {
      const trouves = await detecterVisages(imageRef.current)
      setZones((z) => [...z.filter((zz) => !zz.auto), ...trouves.map((t) => ({ ...t, floute: false, auto: true }))])
      setMessage(trouves.length === 0
        ? 'Aucun visage détecté. Encadrez-les à la souris si besoin.'
        : `${trouves.length} visage(s) détecté(s) : cliquez sur ceux à flouter.`)
    } catch (err) {
      console.error(err)
      setMessage(`La détection n'a pas fonctionné (${err.message}). Encadrez les visages à la souris.`)
    }
    setAnalyse(false)
  }

  // 4. Souris / doigt : clic = flouter ou non un cadre ; glisser = ajouter une zone floutée
  function position(e) {
    const c = canvasRef.current
    const r = c.getBoundingClientRect()
    return { x: ((e.clientX - r.left) * c.width) / r.width, y: ((e.clientY - r.top) * c.height) / r.height }
  }

  function appui(e) {
    if (!chargee) return
    debutRef.current = position(e)
    e.currentTarget.setPointerCapture(e.pointerId)
  }

  function deplacement(e) {
    if (!debutRef.current) return
    dessiner(canvasRef.current, imageRef.current, zones, true, rectangle(debutRef.current, position(e)))
  }

  function relache(e) {
    const debut = debutRef.current
    if (!debut) return
    debutRef.current = null
    const fin = position(e)
    const r = rectangle(debut, fin)
    const seuil = canvasRef.current.width / 60

    if (r.w > seuil && r.h > seuil) {
      setZones((z) => [...z, { ...r, floute: true, auto: false }])
      return
    }
    const i = zones.findIndex((z) => fin.x >= z.x && fin.x <= z.x + z.w && fin.y >= z.y && fin.y <= z.y + z.h)
    if (i === -1) {
      dessiner(canvasRef.current, imageRef.current, zones, true) // efface le cadre pointillé
      return
    }
    setZones(zones.map((z, j) => (j === i ? { ...z, floute: !z.floute } : z)))
  }

  const nbFloutes = zones.filter((z) => z.floute).length

  return (
    <div className="doc-floutage">
      <div className="doc-floutage-entete">
        <strong>Flouter des visages</strong>
        <div className="doc-actions">
          <BoutonIcone icone={ScanFace} libelle="Détecter les visages" variante="principal" onClick={detecter} disabled={!chargee || analyse} />
          <BoutonIcone icone={Undo2} libelle="Annuler la dernière zone" onClick={() => setZones((z) => z.slice(0, -1))} disabled={zones.length === 0} />
          <BoutonIcone icone={Eraser} libelle="Tout effacer" onClick={() => setZones([])} disabled={zones.length === 0} />
        </div>
      </div>

      <canvas
        ref={canvasRef}
        onPointerDown={appui}
        onPointerMove={deplacement}
        onPointerUp={relache}
        aria-label="Photo : cliquez sur un visage pour le flouter, ou glissez pour encadrer une zone"
      />

      <small>{analyse ? 'Analyse en cours…' : message || 'Cliquez sur « Détecter les visages », ou glissez sur la photo pour encadrer un visage.'}</small>
      <small>
        Jaune = visage détecté · Vert = flouté · {nbFloutes} zone{nbFloutes > 1 ? 's' : ''} floutée{nbFloutes > 1 ? 's' : ''}
        {nbFloutes > 0 && " — la photo floutée sera envoyée à la place de l'originale."}
      </small>
    </div>
  )
}
