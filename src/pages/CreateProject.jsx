import React from 'react';

const CreateProject = () => {
  return (
    <div className="page-content">
      <div style={{ marginBottom: '2rem' }}>
        <h1 style={{ fontSize: '2rem', fontWeight: 'bold' }}>Novo Projeto</h1>
        <p style={{ color: 'var(--text-secondary)' }}>A IA está pronta para transformar suas ideias em projetos técnicos.</p>
      </div>

      <div style={{ maxWidth: '800px' }}>
        <div className="card" style={{ padding: '2rem' }}>
          <form style={{ display: 'flex', flexDirection: 'column', gap: '1.5rem' }}>
            <div>
              <label style={{ display: 'block', marginBottom: '0.5rem', color: 'var(--text-secondary)' }}>Descrição do Ambiente</label>
              <textarea 
                placeholder="Ex: Cozinha em L com armários superiores e balcão americano..." 
                style={{ width: '100%', padding: '1rem', background: 'var(--bg-primary)', border: '1px solid var(--border-color)', borderRadius: 'var(--radius-md)', color: 'var(--text-primary)', minHeight: '120px' }}
              />
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1.5rem' }}>
              <div>
                <label style={{ display: 'block', marginBottom: '0.5rem', color: 'var(--text-secondary)' }}>Medidas (Largura x Altura cm)</label>
                <input 
                  type="text" 
                  placeholder="300 x 260" 
                  style={{ width: '100%', padding: '0.75rem', background: 'var(--bg-primary)', border: '1px solid var(--border-color)', borderRadius: 'var(--radius-md)', color: 'var(--text-primary)' }}
                />
              </div>
              <div>
                <label style={{ display: 'block', marginBottom: '0.5rem', color: 'var(--text-secondary)' }}>Tipo de Móvel</label>
                <select style={{ width: '100%', padding: '0.75rem', background: 'var(--bg-primary)', border: '1px solid var(--border-color)', borderRadius: 'var(--radius-md)', color: 'var(--text-primary)' }}>
                  <option>Cozinha</option>
                  <option>Dormitório</option>
                  <option>Banheiro</option>
                  <option>Sala / Painel</option>
                </select>
              </div>
            </div>

            <div style={{ padding: '2rem', border: '2px dashed var(--border-color)', borderRadius: 'var(--radius-lg)', textAlign: 'center', cursor: 'pointer' }}>
              <div style={{ fontSize: '2rem', marginBottom: '1rem' }}>📸</div>
              <div style={{ fontWeight: 'bold' }}>Arraste a foto do ambiente ou clique aqui</div>
              <div style={{ fontSize: '0.875rem', color: 'var(--text-muted)', marginTop: '0.5rem' }}>A IA usará a foto para identificar pontos de eletricidade e hidráulica.</div>
            </div>

            <button type="button" className="glass" style={{ padding: '1rem', borderRadius: 'var(--radius-md)', background: 'var(--bg-accent)', color: 'var(--bg-primary)', fontWeight: 'bold', fontSize: '1.125rem' }}>
              ⚡ Gerar Projeto Inteligente
            </button>
          </form>
        </div>
      </div>
    </div>
  );
};

export default CreateProject;
