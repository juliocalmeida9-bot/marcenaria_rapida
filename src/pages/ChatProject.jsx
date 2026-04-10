import React, { useState, useRef, useEffect, useCallback } from 'react';
import '../styles/chat.css';

const STAGES = [
  { key: 'chat', label: 'Chat', icon: '💬' },
  { key: 'image_analysis', label: 'Imagem', icon: '📸' },
  { key: 'validation', label: 'Validação', icon: '✅' },
  { key: 'project', label: 'Projeto 3D', icon: '🏗️' },
  { key: 'viewer', label: 'Visualizar', icon: '👁️' },
  { key: 'production', label: 'Produção', icon: '🏭' },
  { key: 'assembly', label: 'Montagem', icon: '🔧' },
];

const API_URL = '/src/chat_endpoint.php';

function generateSessionId() {
  return 'session-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
}

// Simple markdown-like parser for chat messages
function renderMessage(text) {
  if (!text) return '';
  let html = text
    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
    .replace(/`([^`]+)`/g, '<code>$1</code>')
    .replace(/\n\n/g, '<br/><br/>')
    .replace(/\n/g, '<br/>');

  // Parse tables
  if (html.includes('|')) {
    const lines = text.split('\n');
    let inTable = false;
    let tableHtml = '<table>';
    let resultLines = [];

    for (const line of lines) {
      const trimmed = line.trim();
      if (trimmed.startsWith('|') && trimmed.endsWith('|')) {
        if (trimmed.replace(/[\|\-\s]/g, '') === '') continue; // separator row
        const cells = trimmed.split('|').filter(c => c.trim() !== '');
        if (!inTable) {
          inTable = true;
          tableHtml += '<thead><tr>' + cells.map(c => `<th>${c.trim()}</th>`).join('') + '</tr></thead><tbody>';
        } else {
          tableHtml += '<tr>' + cells.map(c => `<td>${c.trim()}</td>`).join('') + '</tr>';
        }
      } else {
        if (inTable) {
          tableHtml += '</tbody></table>';
          resultLines.push(tableHtml);
          tableHtml = '<table>';
          inTable = false;
        }
        let processed = trimmed
          .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
          .replace(/`([^`]+)`/g, '<code>$1</code>');
        resultLines.push(processed);
      }
    }
    if (inTable) {
      tableHtml += '</tbody></table>';
      resultLines.push(tableHtml);
    }
    html = resultLines.join('<br/>');
  }

  return html;
}

const ChatProject = () => {
  const [sessionId] = useState(() => generateSessionId());
  const [messages, setMessages] = useState([]);
  const [input, setInput] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const [currentStage, setCurrentStage] = useState('chat');
  const [suggestions, setSuggestions] = useState([]);
  const [imageFile, setImageFile] = useState(null);
  const [imagePreview, setImagePreview] = useState(null);
  const [projectData, setProjectData] = useState(null);
  const messagesEndRef = useRef(null);
  const fileInputRef = useRef(null);
  const inputRef = useRef(null);

  // Scroll to bottom on new messages
  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages, isLoading]);

  // Welcome message
  useEffect(() => {
    setMessages([{
      role: 'ai',
      content: '👋 Olá! Sou seu **Projetista Virtual de Marcenaria**.\n\nEstou aqui para transformar suas ideias em projetos técnicos completos — do briefing à montagem.\n\nMe conte: **que tipo de ambiente** você quer projetar?',
      timestamp: new Date().toISOString()
    }]);
    setSuggestions(['🍳 Cozinha', '🛏️ Quarto', '🚿 Banheiro', '📺 Sala / Painel', '🏢 Home Office']);
  }, []);

  // Convert image file to base64
  const fileToBase64 = (file) => {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.readAsDataURL(file);
      reader.onload = () => {
        const base64 = reader.result.split(',')[1];
        resolve(base64);
      };
      reader.onerror = reject;
    });
  };

  const handleImageSelect = (e) => {
    const file = e.target.files?.[0];
    if (file) {
      setImageFile(file);
      setImagePreview(URL.createObjectURL(file));
    }
  };

  const removeImage = () => {
    setImageFile(null);
    setImagePreview(null);
    if (fileInputRef.current) fileInputRef.current.value = '';
  };

  const sendMessage = useCallback(async (overrideMessage = null) => {
    const msg = overrideMessage || input.trim();
    if ((!msg && !imageFile) || isLoading) return;

    // Add user message
    const userMsg = { role: 'user', content: msg, timestamp: new Date().toISOString() };
    if (imagePreview) userMsg.imagePreview = imagePreview;
    setMessages(prev => [...prev, userMsg]);
    setInput('');
    setSuggestions([]);
    setIsLoading(true);

    try {
      let imageBase64 = null;
      if (imageFile) {
        imageBase64 = await fileToBase64(imageFile);
        removeImage();
      }

      const body = {
        session_id: sessionId,
        message: msg || 'Enviando imagem do ambiente',
      };
      if (imageBase64) body.image = imageBase64;

      const response = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
      });

      if (!response.ok) throw new Error(`HTTP ${response.status}`);

      const data = await response.json();

      if (data.status === 'error') {
        setMessages(prev => [...prev, {
          role: 'ai',
          content: `⚠️ ${data.message}`,
          timestamp: new Date().toISOString()
        }]);
      } else {
        const aiMsg = {
          role: 'ai',
          content: data.message,
          timestamp: new Date().toISOString(),
          data: data.data
        };
        setMessages(prev => [...prev, aiMsg]);
        setCurrentStage(data.stage || currentStage);
        setSuggestions(data.suggestions || []);

        if (data.data?.project_id) {
          setProjectData(prev => ({ ...prev, project_id: data.data.project_id }));
        }
        if (data.data?.viewer_url) {
          setProjectData(prev => ({ ...prev, viewer_url: data.data.viewer_url }));
        }
      }
    } catch (err) {
      setMessages(prev => [...prev, {
        role: 'ai',
        content: `❌ Erro de conexão: ${err.message}.\nVerifique se o servidor PHP (Laragon) está rodando e tente novamente.`,
        timestamp: new Date().toISOString()
      }]);
      setSuggestions(['🔄 Tentar novamente']);
    } finally {
      setIsLoading(false);
      inputRef.current?.focus();
    }
  }, [input, imageFile, sessionId, isLoading, currentStage, imagePreview]);

  const handleKeyDown = (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      sendMessage();
    }
  };

  const handleSuggestionClick = (suggestion) => {
    sendMessage(suggestion);
  };

  // Get stage completion index
  const currentStageIdx = STAGES.findIndex(s => s.key === currentStage);

  return (
    <div className="page-content">
      <div className="chat-container">
        {/* Stage Progress */}
        <div className="stage-progress">
          {STAGES.map((stage, i) => (
            <React.Fragment key={stage.key}>
              <div className={`stage-item ${stage.key === currentStage ? 'active' : ''} ${i < currentStageIdx ? 'completed' : ''}`}>
                <span className="stage-dot"></span>
                <span>{stage.icon} {stage.label}</span>
              </div>
              {i < STAGES.length - 1 && (
                <div className={`stage-connector ${i < currentStageIdx ? 'completed' : ''}`}></div>
              )}
            </React.Fragment>
          ))}
        </div>

        {/* Messages */}
        <div className="chat-messages" id="chat-messages">
          {messages.length === 0 ? (
            <div className="chat-welcome">
              <div className="chat-welcome-icon">🪵</div>
              <h2>Projetista IA de Marcenaria</h2>
              <p>Transforme suas ideias em projetos técnicos completos em minutos, não em horas.</p>
            </div>
          ) : (
            messages.map((msg, i) => (
              <div key={i} className={`chat-bubble ${msg.role}`}>
                <span className="bubble-label">{msg.role === 'ai' ? '🤖 Projetista IA' : '👤 Você'}</span>
                {msg.imagePreview && (
                  <img src={msg.imagePreview} alt="Foto do ambiente" style={{ maxWidth: '200px', borderRadius: '8px', marginBottom: '0.5rem', display: 'block' }} />
                )}
                <div dangerouslySetInnerHTML={{ __html: renderMessage(msg.content) }} />
                {/* Viewer embed */}
                {msg.data?.viewer_url && (
                  <div className="chat-data-card">
                    <h4>Visualizador 3D</h4>
                    <a href={msg.data.viewer_url} target="_blank" rel="noopener noreferrer" 
                       style={{ color: 'var(--bg-accent)', textDecoration: 'underline' }}>
                      🖥️ Abrir Projeto 3D em nova aba
                    </a>
                  </div>
                )}
                {/* QR Codes info */}
                {msg.data?.qr_codes && (
                  <div className="chat-data-card" style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
                    <h4>Guia de Montagem Interativo</h4>
                    <p style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>
                      {msg.data.qr_codes.length} peças mapeadas para montagem técnica.
                    </p>
                    <button 
                      className="suggestion-chip" 
                      style={{ background: 'var(--bg-accent)', color: 'white', border: 'none', padding: '0.6rem 1rem' }}
                      onClick={() => window.open(`/assembly/${msg.data.project_id}`, '_blank')}
                    >
                      📱 Abrir Mapa de Montagem 3D
                    </button>
                    <div style={{ fontSize: '0.7rem', opacity: 0.6, fontStyle: 'italic' }}>
                      Dica: Você pode escanear o QR code em cada peça física para realçá-la no modelo.
                    </div>
                  </div>
                )}
              </div>
            ))
          )}

          {isLoading && (
            <div className="typing-indicator">
              <div className="typing-dot"></div>
              <div className="typing-dot"></div>
              <div className="typing-dot"></div>
            </div>
          )}
          <div ref={messagesEndRef} />
        </div>

        {/* Suggestions */}
        {suggestions.length > 0 && !isLoading && (
          <div className="suggestions-bar">
            {suggestions.map((s, i) => (
              <button key={i} className="suggestion-chip" onClick={() => handleSuggestionClick(s)}>
                {s}
              </button>
            ))}
          </div>
        )}

        {/* Image Preview */}
        {imagePreview && (
          <div className="image-preview-bar">
            <img src={imagePreview} alt="Preview" className="image-preview-thumb" />
            <div className="image-preview-info">
              📸 {imageFile?.name}
            </div>
            <button className="image-preview-remove" onClick={removeImage}>✕ Remover</button>
          </div>
        )}

        {/* Input Area */}
        <div className="chat-input-area">
          <div className="chat-input-row">
            <input 
              type="file" 
              accept="image/*" 
              ref={fileInputRef} 
              onChange={handleImageSelect}
              style={{ display: 'none' }}
              id="chat-image-input"
            />
            <button 
              className="chat-btn chat-btn-image" 
              onClick={() => fileInputRef.current?.click()}
              title="Enviar foto do ambiente"
              id="chat-btn-image"
            >
              📷
            </button>
            <textarea
              ref={inputRef}
              className="chat-input"
              value={input}
              onChange={e => setInput(e.target.value)}
              onKeyDown={handleKeyDown}
              placeholder="Descreva seu projeto de marcenaria..."
              rows={1}
              disabled={isLoading}
              id="chat-input-field"
            />
            <button
              className="chat-btn chat-btn-send"
              onClick={() => sendMessage()}
              disabled={isLoading || (!input.trim() && !imageFile)}
              title="Enviar mensagem"
              id="chat-btn-send"
            >
              ➤
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default ChatProject;
