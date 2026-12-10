/*
 * Détection de visages dans le navigateur avec MediaPipe (@mediapipe/tasks-vision).
 * DÉTECTION uniquement (où sont les visages), jamais de reconnaissance (qui est-ce) : RGPD.
 * La photo n'est envoyée nulle part pour l'analyse : tout se passe sur l'ordinateur de l'utilisateur.
 * Le moteur (wasm) et le modèle BlazeFace sont dans public/mediapipe : pas besoin d'Internet.
 */
import { FaceDetector, FilesetResolver } from '@mediapipe/tasks-vision'

let detecteur = null // chargé une seule fois, au premier clic

async function getDetecteur() {
  if (detecteur) return detecteur
  const vision = await FilesetResolver.forVisionTasks('/mediapipe/wasm')
  detecteur = await FaceDetector.createFromOptions(vision, {
    baseOptions: { modelAssetPath: '/mediapipe/blaze_face_short_range.tflite' },
    runningMode: 'IMAGE',
    minDetectionConfidence: 0.4,
  })
  return detecteur
}

/** Rectangles { x, y, w, h } des visages trouvés, en pixels de l'image */
export async function detecterVisages(image) {
  const d = await getDetecteur()
  return d.detect(image).detections.map(({ boundingBox: b }) => {
    // On agrandit un peu le cadre pour couvrir aussi le front et les cheveux
    const marge = 0.2
    return {
      x: Math.max(0, b.originX - b.width * marge),
      y: Math.max(0, b.originY - b.height * marge * 1.5),
      w: b.width * (1 + 2 * marge),
      h: b.height * (1 + 2.5 * marge),
    }
  })
}
