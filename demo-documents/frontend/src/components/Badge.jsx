// type : 'info' | 'ok' | 'attente' | 'danger' | 'neutre' | 'officiel'
export default function Badge({ type = 'neutre', children }) {
  return <span className={`badge ${type}`}>{children}</span>;
}
