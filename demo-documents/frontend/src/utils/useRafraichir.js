import { useEffect } from 'react';

// Appelle « charger » tout de suite, puis toutes les 3 secondes.
// En plus, l'événement « storage » prévient quand une AUTRE fenêtre modifie le localStorage :
// en mode local, le changement apparaît alors immédiatement.
export function useRafraichir(charger, deps = [], ms = 3000) {
  useEffect(() => {
    charger();
    const id = setInterval(charger, ms);
    window.addEventListener('storage', charger);
    return () => {
      clearInterval(id);
      window.removeEventListener('storage', charger);
    };
  }, deps);
}
