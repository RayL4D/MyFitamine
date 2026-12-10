import { useState } from 'react';
import { CheckCircle } from 'lucide-react';

// Petit message vert qui disparaît après 3 secondes
export function useToast() {
  const [message, setMessage] = useState(null);

  function afficher(texte) {
    setMessage(texte);
    setTimeout(() => setMessage(null), 3000);
  }

  const toast = message ? (
    <div className="toast" role="status">
      <CheckCircle size={18} /> {message}
    </div>
  ) : null;

  return [toast, afficher];
}
