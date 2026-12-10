// 2026-11-25 -> 25/11/2026
export function formatDate(iso) {
  if (!iso) return '';
  const [a, m, j] = iso.split('-');
  return `${j}/${m}/${a}`;
}

export function aujourdhui() {
  return new Date().toISOString().slice(0, 10);
}

export function plusJours(iso, n) {
  const d = new Date(iso);
  d.setDate(d.getDate() + n);
  return d.toISOString().slice(0, 10);
}
