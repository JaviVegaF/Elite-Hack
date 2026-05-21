
<style>
#chat-fab{
  position:fixed;bottom:28px;right:28px;z-index:1000;
  width:52px;height:52px;border-radius:0;
  background:var(--green);border:none;cursor:pointer;
  clip-path:polygon(10px 0%,100% 0%,calc(100% - 10px) 100%,0% 100%);
  display:flex;align-items:center;justify-content:center;
  transition:background .2s,transform .2s;
  box-shadow:0 0 24px rgba(0,255,159,.35);
}
#chat-fab:hover{background:#fff;transform:translateY(-2px);}
#chat-fab svg{width:22px;height:22px;fill:#080b10;}
#chat-fab .chat-badge{
  position:absolute;top:-4px;right:-4px;
  background:var(--red);color:#fff;font-size:9px;
  width:16px;height:16px;border-radius:50%;
  display:none;align-items:center;justify-content:center;
  font-family:var(--display);
}

/* Chaat */
#chat-window{
  position:fixed;bottom:92px;right:28px;z-index:1000;
  width:340px;max-height:500px;
  background:var(--surface);border:1px solid var(--border);
  display:flex;flex-direction:column;
  transform:translateY(12px) scale(.97);opacity:0;
  pointer-events:none;transition:all .22s cubic-bezier(.4,0,.2,1);
}
#chat-window.open{transform:translateY(0) scale(1);opacity:1;pointer-events:all;}
#chat-window::before{
  content:'';position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,var(--green),var(--cyan));
}

/* Cabecera */
#chat-header{
  padding:14px 16px;border-bottom:1px solid var(--border);
  display:flex;align-items:center;gap:10px;flex-shrink:0;
}
.chat-avatar{
  width:32px;height:32px;background:var(--bg);border:1px solid var(--green);
  display:flex;align-items:center;justify-content:center;
  font-size:14px;flex-shrink:0;
}
.chat-header-info{flex:1;}
.chat-header-name{font-family:var(--display);font-size:11px;letter-spacing:2px;color:var(--text);}
.chat-header-status{font-size:9px;color:var(--green);letter-spacing:1px;display:flex;align-items:center;gap:5px;margin-top:2px;}
.chat-dot{width:6px;height:6px;border-radius:50%;background:var(--green);animation:chatPulse 2s ease-in-out infinite;}
@keyframes chatPulse{0%,100%{opacity:1;}50%{opacity:.3;}}
#chat-close{background:none;border:none;cursor:pointer;color:var(--dim);font-size:16px;padding:4px;line-height:1;transition:color .2s;}
#chat-close:hover{color:var(--red);}

/* Mensajes */
#chat-messages{
  flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:10px;
  scrollbar-width:thin;scrollbar-color:var(--border) transparent;
}
#chat-messages::-webkit-scrollbar{width:4px;}
#chat-messages::-webkit-scrollbar-track{background:transparent;}
#chat-messages::-webkit-scrollbar-thumb{background:var(--border);border-radius:2px;}

.chat-msg{max-width:85%;display:flex;flex-direction:column;gap:3px;animation:msgIn .18s ease both;}
@keyframes msgIn{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:translateY(0);}}
.chat-msg.user{align-self:flex-end;align-items:flex-end;}
.chat-msg.bot {align-self:flex-start;align-items:flex-start;}
.chat-bubble{
  padding:9px 13px;font-size:12px;line-height:1.6;word-break:break-word;
  font-family:var(--mono);
}
.chat-msg.user .chat-bubble{
  background:rgba(0,255,159,.1);border:1px solid rgba(0,255,159,.3);
  color:var(--text);
}
.chat-msg.bot .chat-bubble{
  background:var(--bg);border:1px solid var(--border);
  color:var(--text);
}
.chat-msg-label{font-size:9px;color:var(--dim);letter-spacing:1px;}

/* Indicador de escribiendo */
.chat-typing .chat-bubble{display:flex;align-items:center;gap:4px;padding:12px 16px;}
.chat-typing .dot{width:5px;height:5px;border-radius:50%;background:var(--dim);animation:typingDot 1.2s ease-in-out infinite;}
.chat-typing .dot:nth-child(2){animation-delay:.2s;}
.chat-typing .dot:nth-child(3){animation-delay:.4s;}
@keyframes typingDot{0%,80%,100%{transform:scale(.7);opacity:.4;}40%{transform:scale(1);opacity:1;}}

/* Input */
#chat-input-wrap{
  padding:12px;border-top:1px solid var(--border);
  display:flex;gap:8px;align-items:flex-end;flex-shrink:0;
}
#chat-input{
  flex:1;background:var(--bg);border:1px solid var(--border);
  color:var(--text);font-family:var(--mono);font-size:12px;
  padding:9px 12px;outline:none;resize:none;
  max-height:80px;line-height:1.5;transition:border-color .2s;
  scrollbar-width:none;
}
#chat-input:focus{border-color:rgba(0,207,255,.5);}
#chat-input::placeholder{color:var(--dim);}
#chat-send{
  width:34px;height:34px;flex-shrink:0;
  background:var(--green);border:none;cursor:pointer;
  clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%);
  display:flex;align-items:center;justify-content:center;
  transition:background .2s;
}
#chat-send:hover{background:#fff;}
#chat-send:disabled{opacity:.4;cursor:not-allowed;}
#chat-send svg{width:14px;height:14px;fill:#080b10;}

/* Mensaje de error */
.chat-error{
  font-size:11px;color:var(--red);background:rgba(255,45,90,.08);
  border:1px solid rgba(255,45,90,.2);padding:8px 12px;text-align:center;
}

@media(max-width:400px){
  #chat-window{width:calc(100vw - 24px);right:12px;bottom:80px;}
  #chat-fab{right:16px;bottom:16px;}
}
</style>

<!-- Botón flotante -->
<button id="chat-fab" aria-label="Abrir chat" title="Alice — Asistente IA">
  <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
    <path d="M12 2C6.48 2 2 6.03 2 11c0 2.7 1.24 5.12 3.2 6.8L4 22l4.55-1.52C9.62 20.8 10.78 21 12 21c5.52 0 10-4.03 10-9S17.52 2 12 2zm-1 13H7v-2h4v2zm6 0h-4v-2h4v2zm0-4H7V9h10v2z"/>
  </svg>
  <span class="chat-badge" id="chat-badge">1</span>
</button>

<!-- Ventana de chat -->
<div id="chat-window" role="dialog" aria-label="Chat con Alice">
  <div id="chat-header">
    <div class="chat-avatar">🤖</div>
    <div class="chat-header-info">
      <div class="chat-header-name">Alice</div>
      <div class="chat-header-status">
        <span class="chat-dot"></span>
        <span>Asistente IA · Online</span>
      </div>
    </div>
    <button id="chat-close" aria-label="Cerrar chat">✕</button>
  </div>

  <div id="chat-messages">
    <!-- El mensaje de bienvenida se inyecta por JS -->
  </div>

  <div id="chat-input-wrap">
    <textarea id="chat-input" placeholder="Escribe tu pregunta..." rows="1" maxlength="800" aria-label="Mensaje"></textarea>
    <button id="chat-send" aria-label="Enviar" disabled>
      <svg viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
    </button>
  </div>
</div>

<script>
(function () {
  var fab      = document.getElementById('chat-fab');
  var win      = document.getElementById('chat-window');
  var msgs     = document.getElementById('chat-messages');
  var input    = document.getElementById('chat-input');
  var sendBtn  = document.getElementById('chat-send');
  var closeBtn = document.getElementById('chat-close');
  var badge    = document.getElementById('chat-badge');

  // Historial de conversación
  var history = [];
  var isOpen  = false;
  var waiting = false;
  var welcomed = false;

  function addMessage(role, text) {
    var wrap = document.createElement('div');
    wrap.className = 'chat-msg ' + role;

    var label = document.createElement('div');
    label.className = 'chat-msg-label';
    label.textContent = role === 'user' ? '// tú' : '// Alice';

    var bubble = document.createElement('div');
    bubble.className = 'chat-bubble';
    bubble.textContent = text;

    wrap.appendChild(label);
    wrap.appendChild(bubble);
    msgs.appendChild(wrap);
    msgs.scrollTop = msgs.scrollHeight;
    return wrap;
  }

  function addTyping() {
    var wrap = document.createElement('div');
    wrap.className = 'chat-msg bot chat-typing';
    wrap.innerHTML = '<div class="chat-msg-label">// Alice</div>'
      + '<div class="chat-bubble"><span class="dot"></span><span class="dot"></span><span class="dot"></span></div>';
    msgs.appendChild(wrap);
    msgs.scrollTop = msgs.scrollHeight;
    return wrap;
  }

  function addError(text) {
    var el = document.createElement('div');
    el.className = 'chat-error';
    el.textContent = text;
    msgs.appendChild(el);
    msgs.scrollTop = msgs.scrollHeight;
    setTimeout(function(){ el.remove(); }, 5000);
  }

  function setWaiting(v) {
    waiting = v;
    sendBtn.disabled = v || input.value.trim() === '';
    input.disabled = v;
  }

  function welcome() {
    if (welcomed) return;
    welcomed = true;
    addMessage('bot', '⚡ Hey, I\'m Alice, the ELITE HACK assistant. I can help you with the platform, CTF challenges and cybersecurity concepts. What can I do for you?');
  }

  // Envío de mensaje 
  async function sendMessage() {
    var text = input.value.trim();
    if (!text || waiting) return;

    input.value = '';
    input.style.height = 'auto';
    sendBtn.disabled = true;

    addMessage('user', text);
    history.push({ role: 'user', content: text });

    setWaiting(true);
    var typingEl = addTyping();

    try {
      var res = await fetch('<?= $depth ?>chat_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ messages: history, lang: '<?= $lang ?>' }),
      });
      var data = await res.json();
      typingEl.remove();

      if (data.error) {
        addError('⚠ ' + data.error);
        history.pop();
      } else {
        addMessage('bot', data.reply);
        history.push({ role: 'assistant', content: data.reply });
      }
    } catch (e) {
      typingEl.remove();
      addError('⚠ Error de conexión. Inténtalo de nuevo.');
      history.pop();
    }

    setWaiting(false);
    input.focus();
  }

  //  Eventossssssssssssssssssssss 😮‍💨
  fab.addEventListener('click', function () {
    isOpen = !isOpen;
    win.classList.toggle('open', isOpen);
    badge.style.display = 'none';
    if (isOpen) { welcome(); input.focus(); }
  });

  closeBtn.addEventListener('click', function () {
    isOpen = false;
    win.classList.remove('open');
  });

  sendBtn.addEventListener('click', sendMessage);

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      sendMessage();
    }
  });

  input.addEventListener('input', function () {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 80) + 'px';
    sendBtn.disabled = this.value.trim() === '' || waiting;
  });

  // Mostrar badge 
  setTimeout(function () {
    if (!isOpen && !welcomed) {
      badge.style.display = 'flex';
    }
  }, 8000);
})();
</script>
