import React from 'react';
import { NavLink } from 'react-router-dom';
import { useAuth, ROLES } from '../hooks/useAuth';
import './Sidebar.css';

const Sidebar = () => {
  const { user, switchRole, canAccess } = useAuth();

  return (
    <aside className="glass sidebar">
      <div className="logo">
        <span style={{ fontSize: '2rem' }}>🪵</span>
        <div>
          <div style={{ lineHeight: '1' }}>MARCENARIA</div>
          <div style={{ fontSize: '0.7rem', color: 'var(--text-muted)' }}>INTELIGENTE 4.0</div>
        </div>
      </div>
      
      <nav className="nav-links">
        {canAccess('dashboard') && (
          <li className="nav-item">
            <NavLink to="/" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
              <span>📊</span> Dashboard
            </NavLink>
          </li>
        )}
        
        {canAccess('projects') && (
          <li className="nav-item">
            <NavLink to="/projects" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
              <span>📁</span> Projetos
            </NavLink>
          </li>
        )}

        {canAccess('chat') && (
          <li className="nav-item">
            <NavLink to="/chat" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
              <span>🤖</span> Projetista IA
            </NavLink>
          </li>
        )}

        {canAccess('projects') && (
          <li className="nav-item">
            <NavLink to="/create" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
              <span>➕</span> Novo Projeto
            </NavLink>
          </li>
        )}

        {canAccess('cutting') && (
          <li className="nav-item">
            <NavLink to="/cutting" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
              <span>🪓</span> Plano de Corte
            </NavLink>
          </li>
        )}

        {canAccess('budget') && (
          <li className="nav-item">
            <NavLink to="/budget" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
              <span>💰</span> Orçamento
            </NavLink>
          </li>
        )}
      </nav>
      
      <div className="sidebar-footer">
        <div className="role-switcher" style={{ marginBottom: '1rem', padding: '0 0.5rem' }}>
          <label style={{ fontSize: '0.65rem', color: 'var(--text-muted)', display: 'block', marginBottom: '0.5rem' }}>SIMULAR PERFIL:</label>
          <select 
            value={user.role} 
            onChange={(e) => switchRole(e.target.value)}
            style={{ 
              width: '100%', 
              background: 'rgba(255,255,255,0.05)', 
              border: '1px solid var(--border-color)', 
              color: 'var(--text-primary)',
              borderRadius: '4px',
              padding: '4px',
              fontSize: '0.75rem'
            }}
          >
            <option value={ROLES.MASTER}>Admin Master</option>
            <option value={ROLES.SELLER}>Vendedor</option>
            <option value={ROLES.CARPENTER}>Marceneiro</option>
            <option value={ROLES.ASSEMBLER}>Montador</option>
          </select>
        </div>

        <div className="user-profile">
          <div className="avatar">{user.name.substring(0, 2).toUpperCase()}</div>
          <div>
            <div style={{ fontWeight: 'bold', fontSize: '0.9rem' }}>{user.name}</div>
            <div style={{ fontSize: '0.75rem', color: 'var(--text-secondary)' }}>{user.roleName}</div>
          </div>
        </div>
      </div>
    </aside>
  );
};

export default Sidebar;
