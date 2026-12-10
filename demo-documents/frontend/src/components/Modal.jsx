import { X } from 'lucide-react';
import IconButton from './IconButton';

export default function Modal({ titre, onClose, children }) {
  return (
    <div className="modal-fond" onClick={onClose}>
      <div className="modal" role="dialog" aria-label={titre} onClick={(e) => e.stopPropagation()}>
        <div className="modal-entete">
          <h2>{titre}</h2>
          <IconButton icon={X} label="Fermer" onClick={onClose} />
        </div>
        {children}
      </div>
    </div>
  );
}
