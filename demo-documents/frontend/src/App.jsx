import { BrowserRouter, Routes, Route, Navigate, Outlet } from 'react-router-dom';
import { getCurrentUser } from './services/userService';
import Header from './components/Header';
import ChoixRole from './pages/ChoixRole';
import ListeDocuments from './pages/ListeDocuments';
import DetailDocument from './pages/DetailDocument';
import MesDemandes from './pages/MesDemandes';
import MesDonnees from './pages/MesDonnees';
import Bureau from './pages/Bureau';

// Mise en page commune : en-tête + contenu. Sans profil choisi, retour à l'accueil.
function Layout() {
  const user = getCurrentUser();
  if (!user) return <Navigate to="/" replace />;
  return (
    <>
      <Header user={user} />
      <main className="contenu">
        <Outlet />
      </main>
    </>
  );
}

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<ChoixRole />} />
        <Route element={<Layout />}>
          <Route path="/documents" element={<ListeDocuments />} />
          <Route path="/documents/:id" element={<DetailDocument />} />
          <Route path="/mes-demandes" element={<MesDemandes />} />
          <Route path="/mes-donnees" element={<MesDonnees />} />
          <Route path="/bureau" element={<Bureau />} />
        </Route>
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </BrowserRouter>
  );
}
