import React from 'react';

const Projects = () => {
  const projects = [
    { id: 1, name: 'Cozinha Planejada - Ap 202', client: 'Ricardo Silva', status: 'Em Produção', date: '01/04/2026' },
    { id: 2, name: 'Closet Master', client: 'Camila Santos', status: 'Aguardando Material', date: '03/04/2026' },
    { id: 3, name: 'Home Office Industrial', client: 'Pedro Rocha', status: 'Orçamento', date: '05/04/2026' },
    { id: 4, name: 'Painel TV Ripado', client: 'Beatriz Lima', status: 'Concluído', date: '28/03/2026' },
  ];

  return (
    <div className="page-content">
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '2rem' }}>
        <div>
          <h1 style={{ fontSize: '2rem', fontWeight: 'bold' }}>Projetos</h1>
          <p style={{ color: 'var(--text-secondary)' }}>Gerencie e acompanhe todos os projetos da sua marcenaria.</p>
        </div>
        <button className="glass" style={{ padding: '0.75rem 1.5rem', borderRadius: 'var(--radius-md)', background: 'var(--bg-accent)', color: 'var(--bg-primary)', fontWeight: 'bold' }}>
          + Novo Projeto
        </button>
      </div>

      <div className="glass" style={{ borderRadius: 'var(--radius-lg)', overflow: 'hidden' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'left' }}>
          <thead style={{ background: 'rgba(255,255,255,0.05)' }}>
            <tr>
              <th style={{ padding: '1rem' }}>Projeto</th>
              <th style={{ padding: '1rem' }}>Cliente</th>
              <th style={{ padding: '1rem' }}>Status</th>
              <th style={{ padding: '1rem' }}>Data</th>
              <th style={{ padding: '1rem' }}>Ações</th>
            </tr>
          </thead>
          <tbody>
            {projects.map(p => (
              <tr key={p.id} style={{ borderBottom: '1px solid var(--border-color)' }}>
                <td style={{ padding: '1rem', fontWeight: '500' }}>{p.name}</td>
                <td style={{ padding: '1rem', color: 'var(--text-secondary)' }}>{p.client}</td>
                <td style={{ padding: '1rem' }}>
                  <span style={{ 
                    padding: '0.25rem 0.75rem', 
                    borderRadius: '1rem', 
                    fontSize: '0.75rem', 
                    background: p.status === 'Concluído' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(56, 189, 248, 0.1)',
                    color: p.status === 'Concluído' ? '#10b981' : 'var(--bg-accent)'
                  }}>
                    {p.status}
                  </span>
                </td>
                <td style={{ padding: '1rem', color: 'var(--text-muted)' }}>{p.date}</td>
                <td style={{ padding: '1rem' }}>
                  <button style={{ color: 'var(--bg-accent)', fontSize: '0.875rem' }}>Ver Detalhes</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
};

export default Projects;
