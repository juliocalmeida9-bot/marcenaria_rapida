import React from 'react';

const Budget = () => (
  <div className="page-content">
    <div style={{ marginBottom: '2rem' }}>
      <h1 style={{ fontSize: '2rem', fontWeight: 'bold' }}>Orçamento</h1>
      <p style={{ color: 'var(--text-secondary)' }}>Custos detalhados e sugestão de preço de venda.</p>
    </div>

    <div style={{ maxWidth: '700px' }}>
      <div className="card" style={{ padding: '0' }}>
        <div style={{ padding: '1.5rem', background: 'rgba(255,255,255,0.02)', borderBottom: '1px solid var(--border-color)' }}>
          <h3 style={{ fontSize: '1.125rem' }}>Detalhamento Financeiro - Cozinha Ricardo</h3>
        </div>
        <div style={{ padding: '1.5rem' }}>
          <div style={{ display: 'grid', gap: '1rem' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', paddingBottom: '0.75rem', borderBottom: '1px solid rgba(255,255,255,0.05)' }}>
              <span>Materiais (MDF, Fórmica, Bordas)</span>
              <span style={{ fontWeight: '500' }}>R$ 2.450,00</span>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', paddingBottom: '0.75rem', borderBottom: '1px solid rgba(255,255,255,0.05)' }}>
              <span>Ferragens (Corrediças, Dobradiças)</span>
              <span style={{ fontWeight: '500' }}>R$ 890,00</span>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', paddingBottom: '0.75rem', borderBottom: '1px solid rgba(255,255,255,0.05)' }}>
              <span>Mão de Obra Sugerida (30%)</span>
              <span style={{ fontWeight: '500' }}>R$ 1.002,00</span>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', paddingBottom: '0.75rem', borderBottom: '1px solid rgba(255,255,255,0.05)' }}>
              <span>Custos Fixos / Impostos</span>
              <span style={{ fontWeight: '500' }}>R$ 450,00</span>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '1.25rem', fontWeight: 'bold', marginTop: '1rem', color: 'var(--bg-accent)' }}>
              <span>PREÇO TOTAL SUGERIDO</span>
              <span>R$ 4.792,00</span>
            </div>
          </div>
        </div>
        <div style={{ padding: '1.5rem', display: 'flex', gap: '1rem', borderTop: '1px solid var(--border-color)' }}>
          <button className="glass" style={{ flex: 1, padding: '0.75rem', borderRadius: 'var(--radius-md)', border: '1px solid var(--border-color)', color: 'var(--text-primary)' }}>Exportar PDF</button>
          <button className="glass" style={{ flex: 1, padding: '0.75rem', borderRadius: 'var(--radius-md)', background: 'var(--bg-accent)', color: 'var(--bg-primary)', fontWeight: 'bold' }}>Aprovar e Mandar Produção</button>
        </div>
      </div>
    </div>
  </div>
);

export default Budget;
