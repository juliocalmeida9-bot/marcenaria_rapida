import React from 'react';

const CuttingPlan = () => (
  <div className="page-content">
    <div style={{ marginBottom: '2rem' }}>
      <h1 style={{ fontSize: '2rem', fontWeight: 'bold' }}>Plano de Corte</h1>
      <p style={{ color: 'var(--text-secondary)' }}>Otimização automática de chapas para redução de desperdício.</p>
    </div>
    
    <div style={{ display: 'grid', gridTemplateColumns: '1fr 300px', gap: '2rem' }}>
      <div className="card" style={{ height: '400px', display: 'flex', alignItems: 'center', justifyContent: 'center', border: '2px dashed var(--border-color)' }}>
        <div style={{ textAlign: 'center' }}>
          <div style={{ fontSize: '3rem', marginBottom: '1rem' }}>📐</div>
          <p>Simulação Visual da Chapa Otimizada</p>
          <p style={{ fontSize: '0.875rem', color: 'var(--text-muted)' }}>MDF Branco TX - 18mm (2750 x 1840)</p>
        </div>
      </div>
      
      <div className="glass" style={{ borderRadius: 'var(--radius-lg)', padding: '1.5rem' }}>
        <h3 style={{ marginBottom: '1rem' }}>Resumo Técnico</h3>
        <div style={{ fontSize: '0.875rem', marginBottom: '1rem' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '0.5rem' }}>
            <span>Total de Peças:</span>
            <span style={{ fontWeight: 'bold' }}>24</span>
          </div>
          <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '0.5rem' }}>
            <span>Chapas Necessárias:</span>
            <span style={{ fontWeight: 'bold' }}>2.5</span>
          </div>
          <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '0.5rem' }}>
            <span>Aproveitamento:</span>
            <span style={{ fontWeight: 'bold', color: '#10b981' }}>94.2%</span>
          </div>
        </div>
        <button className="glass" style={{ width: '100%', padding: '0.75rem', borderRadius: 'var(--radius-md)', background: 'var(--bg-accent)', color: 'var(--bg-primary)', fontWeight: 'bold' }}>
          Imprimir Etiquetas
        </button>
      </div>
    </div>

    <div style={{ marginTop: '2rem' }}>
      <h3 style={{ marginBottom: '1rem' }}>Relação de Peças</h3>
      <div className="glass" style={{ borderRadius: 'var(--radius-lg)', overflow: 'hidden' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse', textAlign: 'left', fontSize: '0.875rem' }}>
          <thead style={{ background: 'rgba(255,255,255,0.05)' }}>
            <tr>
              <th style={{ padding: '0.75rem 1rem' }}>Peça</th>
              <th style={{ padding: '0.75rem 1rem' }}>Dimensões (mm)</th>
              <th style={{ padding: '0.75rem 1rem' }}>Material</th>
              <th style={{ padding: '0.75rem 1rem' }}>Borda</th>
            </tr>
          </thead>
          <tbody>
            {[
              { name: 'Lateral Esquerda', dim: '720 x 550', mat: 'MDF 18mm', border: '4 lados' },
              { name: 'Base Inferior', dim: '1200 x 550', mat: 'MDF 18mm', border: '1 lado' },
              { name: 'Frente Gaveta', dim: '150 x 600', mat: 'MDF 15mm', border: '4 lados' },
            ].map((p, i) => (
              <tr key={i} style={{ borderBottom: '1px solid var(--border-color)' }}>
                <td style={{ padding: '0.75rem 1rem' }}>{p.name}</td>
                <td style={{ padding: '0.75rem 1rem' }}>{p.dim}</td>
                <td style={{ padding: '0.75rem 1rem', color: 'var(--text-secondary)' }}>{p.mat}</td>
                <td style={{ padding: '0.75rem 1rem', color: 'var(--text-muted)' }}>{p.border}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  </div>
);

export default CuttingPlan;
