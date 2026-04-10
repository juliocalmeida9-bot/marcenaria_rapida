import React, { useState, useEffect } from 'react';
import { useParams } from 'react-router-dom';
import '../styles/chat.css';

const AssemblyViewer = () => {
  const { projectId, qrId } = useParams();
  const [pieces, setPieces] = useState([]);
  const [selectedPiece, setSelectedPiece] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    const fetchData = async () => {
      try {
        const id = projectId || (qrId ? qrId.split('-')[1] : null);
        if (!id) throw new Error('ID do projeto não encontrado.');

        const response = await fetch(`/src/production_data.php?project_id=${id}&stage=assembly`);
        if (!response.ok) throw new Error('Falha ao carregar dados de montagem.');
        
        const data = await response.json();
        setPieces(data.pieces || []);
        
        // If we came from a specific QR code, highlight that piece
        if (qrId) {
          const piece = data.pieces.find(p => p.qr_id === qrId);
          if (piece) setSelectedPiece(piece);
        }
      } catch (err) {
        setError(err.message);
      } finally {
        setIsLoading(false);
      }
    };

    fetchData();
  }, [projectId, qrId]);

  const handlePieceSelect = (piece) => {
    setSelectedPiece(piece);
    // In a real app, this would also post a message to the iframe or update the 3D scene state
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  if (isLoading) return <div className="page-content"><div className="loading">Carregando guia de montagem...</div></div>;
  if (error) return <div className="page-content"><div className="error">❌ {error}</div></div>;

  return (
    <div className="page-content">
      <div className="assembly-container" style={{ display: 'grid', gridTemplateColumns: '1fr 350px', gap: '1.5rem', height: 'calc(100vh - 8rem)' }}>
        
        {/* Left: 3D Scene View */}
        <div className="viewer-section" style={{ background: '#111827', borderRadius: '12px', overflow: 'hidden', position: 'relative', border: '1px solid var(--border-color)' }}>
          <div className="viewer-placeholder" style={{ width: '100%', height: '100%', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', color: 'var(--text-muted)' }}>
            {selectedPiece ? (
              <div style={{ textAlign: 'center', animation: 'fadeIn 0.5s ease' }}>
                <div style={{ fontSize: '4rem', marginBottom: '1rem' }}>🏗️</div>
                <h2 style={{ color: 'var(--bg-accent)' }}>FOCADO EM: {selectedPiece.name}</h2>
                <p>Posição: {selectedPiece.position || 'Calculando no modelo 3D...'}</p>
                <div style={{ marginTop: '2rem', padding: '1rem', background: 'rgba(56, 189, 248, 0.1)', borderRadius: '8px', border: '1px dashed var(--bg-accent)' }}>
                   DICA: Encaixe esta peça no fundo do armário pela lateral direita.
                </div>
              </div>
            ) : (
              <>
                <div style={{ fontSize: '4rem', marginBottom: '1rem' }}>📦</div>
                <h2>Selecione uma peça para ver sua posição</h2>
                <p>Escaneie o QR Code da peça ou selecione na lista ao lado.</p>
              </>
            )}
          </div>
          
          {/* Legend Overlay */}
          <div style={{ position: 'absolute', bottom: '1rem', left: '1rem', background: 'rgba(0,0,0,0.6)', padding: '0.75rem', borderRadius: '8px', fontSize: '0.8rem', border: '1px solid rgba(255,255,255,0.1)' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', marginBottom: '0.4rem' }}>
              <div style={{ width: '12px', height: '12px', background: 'var(--bg-accent)', borderRadius: '2px' }}></div>
              <span>Peça Selecionada</span>
            </div>
            <div style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
              <div style={{ width: '12px', height: '12px', background: 'rgba(56, 189, 248, 0.2)', borderRadius: '2px', border: '1px solid var(--bg-accent)' }}></div>
              <span>Estrutura Restante</span>
            </div>
          </div>
        </div>

        {/* Right: Piece List & Labels */}
        <div className="sidebar-section" style={{ display: 'flex', flexDirection: 'column', gap: '1rem', overflowY: 'auto' }}>
          
          <h3 style={{ margin: 0, fontSize: '1.2rem' }}>Lista de Peças</h3>
          
          <div className="piece-grid" style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
            {pieces.map((piece) => (
              <div 
                key={piece.id} 
                className={`piece-card ${selectedPiece?.id === piece.id ? 'active' : ''}`}
                onClick={() => handlePieceSelect(piece)}
                style={{
                  padding: '1rem',
                  background: selectedPiece?.id === piece.id ? 'rgba(56, 189, 248, 0.1)' : 'var(--bg-secondary)',
                  borderRadius: '10px',
                  border: `1px solid ${selectedPiece?.id === piece.id ? 'var(--bg-accent)' : 'var(--border-color)'}`,
                  cursor: 'pointer',
                  transition: 'all 0.2s'
                }}
              >
                <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '0.5rem' }}>
                  <span style={{ fontWeight: '600', color: selectedPiece?.id === piece.id ? 'var(--bg-accent)' : 'inherit' }}>{piece.name}</span>
                  <span style={{ fontSize: '0.7rem', opacity: 0.6 }}>{piece.qr_id}</span>
                </div>
                <div style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>
                  Dim: {piece.dimensions}
                </div>
                {selectedPiece?.id === piece.id && (
                  <div style={{ marginTop: '0.75rem', display: 'flex', justifyContent: 'center' }}>
                    <img src={piece.qr_url} alt="QR Code" style={{ width: '80px', height: '80px', borderRadius: '4px', background: 'white', padding: '4px' }} />
                  </div>
                )}
              </div>
            ))}
          </div>

          <button 
            className="btn btn-primary" 
            style={{ marginTop: 'auto', padding: '1rem', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '0.5rem' }}
            onClick={() => window.print()}
          >
            🖨️ Imprimir Todas Etiquetas
          </button>
        </div>

      </div>
    </div>
  );
};

export default AssemblyViewer;
