import React from 'react';
import { BrowserRouter as Router, Routes, Route } from 'react-router-dom';
import Sidebar from './components/Sidebar';
import Dashboard from './pages/Dashboard';
import Projects from './pages/Projects';
import CreateProject from './pages/CreateProject';
import ChatProject from './pages/ChatProject';
import AssemblyViewer from './pages/AssemblyViewer';
import CuttingPlan from './pages/CuttingPlan';
import Budget from './pages/Budget';
import AccessGuard from './components/AccessGuard';
import { AuthProvider } from './hooks/useAuth';
import './styles/global.css';

// Componente Layout simples
const Layout = ({ children }) => (
  <div className="app-container">
    <Sidebar />
    <main style={{ marginLeft: '260px', padding: '2rem' }}>
      {children}
    </main>
  </div>
);

function App() {
  return (
    <AuthProvider>
      <Router>
        <Layout>
          <Routes>
            <Route path="/" element={<Dashboard />} />
            <Route path="/projects" element={
              <AccessGuard resource="projects">
                <Projects />
              </AccessGuard>
            } />
            <Route path="/create" element={
              <AccessGuard resource="projects">
                <CreateProject />
              </AccessGuard>
            } />
            <Route path="/chat" element={
              <AccessGuard resource="chat">
                <ChatProject />
              </AccessGuard>
            } />
            <Route path="/cutting" element={
              <AccessGuard resource="cutting">
                <CuttingPlan />
              </AccessGuard>
            } />
            <Route path="/budget" element={
              <AccessGuard resource="budget">
                <Budget />
              </AccessGuard>
            } />
            <Route path="/assembly/:projectId" element={<AssemblyViewer />} />
            <Route path="/assembly/view/:qrId" element={<AssemblyViewer />} />
          </Routes>
        </Layout>
      </Router>
    </AuthProvider>
  );
}

export default App;
