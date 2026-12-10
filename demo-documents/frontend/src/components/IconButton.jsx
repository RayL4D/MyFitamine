// Bouton icône : le texte est dans title (infobulle) et aria-label (lecteur d'écran)
export default function IconButton({ icon: Icon, label, onClick, variant = 'normal', type = 'button', disabled }) {
  return (
    <button
      type={type}
      className={`icon-btn ${variant}`}
      aria-label={label}
      title={label}
      onClick={onClick}
      disabled={disabled}
    >
      <Icon size={20} />
    </button>
  );
}
