// Détection de visages dans le navigateur avec MediaPipe.
// DÉTECTION uniquement (où sont les visages), jamais de reconnaissance (qui est-ce).
// La photo n'est jamais envoyée ailleurs : tout se passe sur l'ordinateur de l'utilisateur.
import { FaceDetector, FilesetResolver } from '@mediapipe/tasks-vision';

let detecteur = null; // chargé une seule fois, au premier clic

async function getDetecteur() {
  if (detecteur) return detecteur;
  // Fichiers copiés dans public/mediapipe (étapes 2 et 3)
  const vision = await FilesetResolver.forVisionTasks('/mediapipe/wasm');
  detecteur = await FaceDetector.createFromOptions(vision, {
    baseOptions: { modelAssetPath: '/mediapipe/blaze_face_short_range.tflite' },
    runningMode: 'IMAGE',
    minDetectionConfidence: 0.4,
  });
  return detecteur;
}

// Renvoie une liste de rectangles { x, y, w, h } en pixels de l'image
export async function detecterVisages(image) {
  const d = await getDetecteur();
  const resultat = d.detect(image);

  return resultat.detections.map(({ boundingBox: b }) => {
    // On agrandit un peu le cadre pour couvrir aussi le front et les cheveux
    const marge = 0.2;
    const x = Math.max(0, b.originX - b.width * marge);
    const y = Math.max(0, b.originY - b.height * marge * 1.5);
    return { x, y, w: b.width * (1 + 2 * marge), h: b.height * (1 + 2.5 * marge) };
  });
}
