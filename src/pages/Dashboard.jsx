import React from 'react';

const Dashboard = () => (
  <div className="page-content">
    <div style={{ marginBottom: '2rem' }}>
      <h1 style={{ fontSize: '2rem', fontWeight: 'bold' }}>Dashboard</h1>
      <p style={{ color: 'var(--text-secondary)' }}>Bem-vindo de volta! Aqui está o resumo da sua produção hoje.</p>
    </div>
    
    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '1.5rem' }}>
      <div className="card">
        <div style={{ fontSize: '0.875rem', color: 'var(--text-secondary)' }}>Projetos Ativos</div>
        <div style={{ fontSize: '2rem', fontWeight: 'bold', marginTop: '0.5rem' }}>12</div>
        <div style={{ fontSize: '0.75rem', color: '#10b981', marginTop: '0.5rem' }}>+2 novos hoje</div>
      </div>
      <div className="card">
        <div style={{ fontSize: '0.875rem', color: 'var(--text-secondary)' }}>MDF Utilizado (m²)</div>
        <div style={{ fontSize: '2rem', fontWeight: 'bold', marginTop: '0.5rem' }}>45.8</div>
        <div style={{ fontSize: '0.75rem', color: 'var(--bg-accent)', marginTop: '0.5rem' }}>Otimização: 92%</div>
      </div>
      <div className="card">
        <div style={{ fontSize: '0.875rem', color: 'var(--text-secondary)' }}>Orçamentos Pendentes</div>
        <div style={{ fontSize: '2rem', fontWeight: 'bold', marginTop: '0.5rem' }}>R$ 15,2k</div>
        <div style={{ fontSize: '0.75rem', color: 'var(--text-muted)', marginTop: '0.5rem' }}>Aguardando aprovação</div>
      </div>
    </div>

    <div style={{ marginTop: '3rem' }}>
      <h2 style={{ fontSize: '1.25rem', marginBottom: '1.5rem' }}>Atividades Recentes</h2>
      <div className="glass" style={{ borderRadius: 'var(--radius-lg)', padding: '1rem' }}>
        <ul style={{ listStyle: 'none' }}>
          {[
            { id: 1, action: 'Projeto "Cozinha Minimalista" atualizado', time: 'Há 10 min' },
            { id: 2, action: 'Plano de corte gerado para "Armário Quarto"', time: 'Há 45 min' },
            { id: 3, action: 'Novo orçamento enviado para Cliente João', time: 'Há 2 horas' },
          ].map(item => (
            <li key={item.id} style={{ padding: '1rem', borderBottom: item.id !== 3 ? '1px solid var(--border-color)' : 'none', display: 'flex', justifyContent: 'space-between' }}>
              <span>{item.action}</span>
              <span style={{ fontSize: '0.875rem', color: 'var(--text-muted)' }}>{item.time}</span>
            </li>
          ))}
        </ul>
      </div>
    </div>
  </div>
);

export default Dashboard;
