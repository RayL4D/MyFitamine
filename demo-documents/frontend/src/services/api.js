import axios from 'axios';

// Toutes les requêtes partent vers /api, que Vite redirige vers CodeIgniter (voir vite.config.js)
const api = axios.create({ baseURL: '/api' });

// On envoie l'id du profil choisi dans chaque requête (faux login de la démo)
api.interceptors.request.use((config) => {
  const user = sessionStorage.getItem('demoUser');
  if (user) config.headers['X-Demo-User'] = JSON.parse(user).id;
  return config;
});

// Transforme une erreur de l'API en Error JavaScript avec un message lisible
export async function appel(requete) {
  try {
    const reponse = await requete;
    return reponse.data;
  } catch (err) {
    const statut = err.response?.status;
    if (statut === 401) {
      sessionStorage.removeItem('demoUser');
      window.location.href = '/';
    }
    const messages = err.response?.data?.messages;
    let texte = 'Le serveur ne répond pas. Docker est bien lancé ?';
    if (messages) texte = Object.values(messages)[0];
    else if (statut) texte = `Erreur ${statut} du serveur`;
    const erreur = new Error(texte);
    erreur.statut = statut;
    throw erreur;
  }
}

export default api;
