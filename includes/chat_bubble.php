<?php
/**
 * includes/chat_bubble.php
 * Burbuja de chat flotante — badge persistente estilo WhatsApp.
 *
 * Incluir en includes/footer.php antes del </body>:
 *   <?php require_once __DIR__ . '/chat_bubble.php'; ?>
 */

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id'])) return;

$_chatBasePath = rtrim($basePath ?? '', '/');
$_chatMiId     = (int)$_SESSION['user_id'];
?>

<style>
#farmy-chat *{box-sizing:border-box;font-family:'Poppins',sans-serif;}

/* ── Botón flotante ───────────────────────────────────────── */
#chat-fab{
  position:fixed;bottom:1.6rem;right:1.6rem;z-index:8000;
  width:58px;height:58px;border-radius:50%;
  background:#2563eb;color:#fff;border:none;cursor:pointer;
  display:flex;align-items:center;justify-content:center;
  font-size:1.45rem;
  box-shadow:0 4px 18px rgba(37,99,235,.5);
  transition:transform .2s,background .2s;
}
#chat-fab:hover{background:#1d4ed8;transform:scale(1.07);}

/* ── Badge estilo WhatsApp ────────────────────────────────── */
#chat-fab-badge{
  position:absolute;
  top:-5px;right:-5px;
  min-width:22px;height:22px;
  background:#25d366;          /* verde WhatsApp */
  color:#fff;
  font-size:.72rem;font-weight:800;
  border-radius:50%;
  display:none;                /* se muestra via JS */
  align-items:center;
  justify-content:center;
  padding:0 4px;
  border:2.5px solid #fff;
  box-shadow:0 2px 8px rgba(0,0,0,.25);
  animation:badge-pop .3s cubic-bezier(.34,1.56,.64,1);
  z-index:1;
  pointer-events:none;
  line-height:1;
}
@keyframes badge-pop{
  from{transform:scale(0);opacity:0;}
  to  {transform:scale(1);opacity:1;}
}
/* Pulso cuando hay mensajes nuevos y el panel está cerrado */
#chat-fab.tiene-mensajes{
  animation:fab-pulse 2s ease-in-out infinite;
}
@keyframes fab-pulse{
  0%,100%{box-shadow:0 4px 18px rgba(37,99,235,.5);}
  50%     {box-shadow:0 4px 28px rgba(37,211,102,.7),0 0 0 8px rgba(37,211,102,.12);}
}

/* ── Panel principal ──────────────────────────────────────── */
#farmy-chat{
  position:fixed;bottom:5.2rem;right:1.6rem;z-index:8001;
  width:340px;max-height:520px;
  background:#fff;border-radius:18px;
  box-shadow:0 8px 40px rgba(0,0,0,.18);
  display:none;flex-direction:column;overflow:hidden;
}
#farmy-chat.open{display:flex;}

/* Cabecera */
#chat-header{
  background:linear-gradient(135deg,#2563eb,#1e40af);
  color:#fff;padding:.85rem 1rem;
  display:flex;align-items:center;gap:.6rem;
  border-radius:18px 18px 0 0;
  flex-shrink:0;
}
#chat-header .ch-title{font-weight:700;font-size:.95rem;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
#chat-back{background:none;border:none;color:#fff;cursor:pointer;font-size:1rem;padding:0;display:none;margin-right:.2rem;}
#chat-header-sub{font-size:.75rem;opacity:.82;display:none;margin-top:1px;}
#chat-close{background:none;border:none;color:#fff;cursor:pointer;font-size:1.1rem;padding:0;flex-shrink:0;}

/* ── Lista usuarios ───────────────────────────────────────── */
#chat-lista{flex:1;overflow-y:auto;padding:.5rem 0;}
.chat-user-item{
  display:flex;align-items:center;gap:.7rem;
  padding:.65rem 1rem;cursor:pointer;transition:background .12s;
  border-bottom:1px solid #f1f5f9;
}
.chat-user-item:hover{background:#f0f7ff;}
.chat-user-item:last-child{border-bottom:none;}
.chat-avatar{width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.88rem;flex-shrink:0;color:#fff;}
.avatar-admin{background:#7c3aed;}
.avatar-operativo{background:#0891b2;}
.chat-user-info{flex:1;min-width:0;}
.chat-user-name{font-weight:600;font-size:.87rem;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.chat-user-rol{font-size:.71rem;color:#94a3b8;text-transform:capitalize;}

/* Badge de no-leídos por usuario — también verde WhatsApp */
.chat-nr-badge{
  min-width:20px;height:20px;background:#25d366;color:#fff;
  font-size:.68rem;font-weight:800;border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  padding:0 3px;flex-shrink:0;
  box-shadow:0 1px 4px rgba(0,0,0,.2);
}

#chat-lista-empty{text-align:center;padding:2rem 1rem;color:#94a3b8;font-size:.85rem;}

/* ── Panel mensajes ───────────────────────────────────────── */
#chat-mensajes-panel{display:none;flex-direction:column;flex:1;overflow:hidden;}
#chat-msgs{flex:1;overflow-y:auto;padding:.8rem 1rem;display:flex;flex-direction:column;gap:.45rem;background:#f8fafc;}

/* Burbujas */
.msg-wrap{display:flex;flex-direction:column;}
.msg-burbuja{max-width:78%;padding:.5rem .85rem;border-radius:14px;font-size:.83rem;line-height:1.48;word-break:break-word;}
.msg-yo{align-self:flex-end;background:#2563eb;color:#fff;border-bottom-right-radius:4px;}
.msg-otro{align-self:flex-start;background:#fff;color:#0f172a;border-bottom-left-radius:4px;box-shadow:0 1px 3px rgba(0,0,0,.08);}
.msg-hora{font-size:.63rem;opacity:.6;margin-top:.2rem;}
.msg-yo   .msg-hora{text-align:right;}
.msg-otro .msg-hora{text-align:left;}

/* Input envío */
#chat-input-wrap{display:flex;gap:.5rem;padding:.65rem .8rem;border-top:1px solid #f1f5f9;background:#fff;flex-shrink:0;}
#chat-input{flex:1;border:1.5px solid #e2e8f0;border-radius:22px;padding:.45rem .9rem;font-size:.85rem;outline:none;transition:border-color .2s;background:#f8fafc;font-family:'Poppins',sans-serif;resize:none;max-height:80px;overflow-y:auto;}
#chat-input:focus{border-color:#2563eb;background:#fff;}
#chat-send{width:36px;height:36px;border-radius:50%;background:#2563eb;color:#fff;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.95rem;flex-shrink:0;transition:background .15s;align-self:flex-end;}
#chat-send:hover{background:#1d4ed8;}
#chat-send:disabled{background:#94a3b8;cursor:not-allowed;}
</style>

<!-- Botón flotante -->
<button id="chat-fab" title="Chat interno">
  <i class="bi bi-chat-dots-fill"></i>
  <span id="chat-fab-badge"></span>
</button>

<!-- Panel -->
<div id="farmy-chat">
  <div id="chat-header">
    <button id="chat-back" title="Volver"><i class="bi bi-arrow-left"></i></button>
    <div style="flex:1;min-width:0;">
      <div class="ch-title" id="chat-header-title">Chat interno</div>
      <div id="chat-header-sub"></div>
    </div>
    <button id="chat-close" title="Cerrar"><i class="bi bi-x-lg"></i></button>
  </div>

  <div id="chat-lista">
    <div id="chat-lista-empty" style="display:none;">
      <i class="bi bi-people" style="font-size:2rem;display:block;margin-bottom:.4rem;"></i>
      No hay otros usuarios disponibles
    </div>
  </div>

  <div id="chat-mensajes-panel">
    <div id="chat-msgs"></div>
    <div id="chat-input-wrap">
      <textarea id="chat-input" rows="1" placeholder="Escribe un mensaje…"></textarea>
      <button id="chat-send"><i class="bi bi-send-fill"></i></button>
    </div>
  </div>
</div>

<script>
(function () {
  /* ── DOM ─────────────────────────────────────────────── */
  const fab         = document.getElementById('chat-fab');
  const fabBadge    = document.getElementById('chat-fab-badge');
  const panel       = document.getElementById('farmy-chat');
  const btnClose    = document.getElementById('chat-close');
  const btnBack     = document.getElementById('chat-back');
  const headerTitle = document.getElementById('chat-header-title');
  const headerSub   = document.getElementById('chat-header-sub');
  const listaWrap   = document.getElementById('chat-lista');
  const listaEmpty  = document.getElementById('chat-lista-empty');
  const msgsPanel   = document.getElementById('chat-mensajes-panel');
  const msgsWrap    = document.getElementById('chat-msgs');
  const inputMsg    = document.getElementById('chat-input');
  const btnSend     = document.getElementById('chat-send');

  const API  = '<?= $_chatBasePath ?>/api/chat/';
  const MI_ID = <?= $_chatMiId ?>;

  /* ── Estado ──────────────────────────────────────────── */
  let destinatarioId  = null;
  let ultimoMsgId     = 0;
  let pollTimer       = null;
  let badgeTimer      = null;
  let panelAbierto    = false;
  let totalNoLeidos   = 0;

  /* ── Helpers ─────────────────────────────────────────── */
  function esc(s){ return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
  function inicial(n){ return (n||'?').trim()[0].toUpperCase(); }

  /* ── Badge global (fab) ──────────────────────────────── */
  function mostrarBadge(n) {
    totalNoLeidos = n;
    if (n > 0) {
      fabBadge.textContent  = n > 99 ? '99+' : n;
      fabBadge.style.display = 'flex';
      // pulso solo si el panel está cerrado
      if (!panelAbierto) fab.classList.add('tiene-mensajes');
    } else {
      fabBadge.style.display = 'none';
      fab.classList.remove('tiene-mensajes');
    }
  }

  async function actualizarBadgeGlobal() {
    // No actualizar si estamos dentro de una conversación (se actualizará al volver)
    try {
      const r = await fetch(API + 'no_leidos.php');
      const d = await r.json();
      mostrarBadge(d.total || 0);
    } catch (_) {}
  }

  /* ── Lista de usuarios ───────────────────────────────── */
  async function cargarUsuarios() {
    // Limpiar lista (excepto el empty placeholder)
    Array.from(listaWrap.children).forEach(c => { if (c.id !== 'chat-lista-empty') c.remove(); });
    listaEmpty.style.display = 'none';

    try {
      const r = await fetch(API + 'listar_usuarios.php');
      const d = await r.json();

      if (!d.success || !d.usuarios.length) {
        listaEmpty.style.display = 'block'; return;
      }

      d.usuarios.forEach(u => {
        const div = document.createElement('div');
        div.className = 'chat-user-item';
        div.dataset.uid = u.id;

        const avatarCls = u.rol === 'admin' ? 'avatar-admin' : 'avatar-operativo';
        const rolLabel  = u.rol === 'admin' ? 'Administrador' : 'Operativo';

        div.innerHTML = `
          <div class="chat-avatar ${avatarCls}">${esc(inicial(u.nombre))}</div>
          <div class="chat-user-info">
            <div class="chat-user-name">${esc(u.nombre)}</div>
            <div class="chat-user-rol">${rolLabel}</div>
          </div>
          ${u.no_leidos > 0
            ? `<span class="chat-nr-badge">${u.no_leidos > 99 ? '99+' : u.no_leidos}</span>`
            : ''}
        `;
        div.addEventListener('click', () => abrirConversacion(u.id, u.nombre, u.rol));
        listaWrap.appendChild(div);
      });

    } catch (_) {
      listaEmpty.style.display = 'block';
    }
  }

  /* ── Abrir conversación ──────────────────────────────── */
  async function abrirConversacion(uid, nombre, rol) {
    destinatarioId = uid;
    ultimoMsgId    = 0;

    listaWrap.style.display  = 'none';
    msgsPanel.style.display  = 'flex';
    btnBack.style.display    = 'inline-flex';
    headerTitle.textContent  = nombre;
    headerSub.style.display  = 'block';
    headerSub.textContent    = rol === 'admin' ? 'Administrador' : 'Operativo';

    msgsWrap.innerHTML = '';
    inputMsg.focus();

    // Quitar pulso mientras estamos dentro
    fab.classList.remove('tiene-mensajes');

    await cargarMensajes(true);
    clearInterval(pollTimer);
    pollTimer = setInterval(() => cargarMensajes(false), 3000);
  }

  /* ── Cargar mensajes ─────────────────────────────────── */
  async function cargarMensajes(inicial) {
    try {
      const desde = inicial ? 0 : ultimoMsgId;
      const r = await fetch(`${API}mensajes.php?con=${destinatarioId}&desde=${desde}`);
      const d = await r.json();
      if (!d.success) return;

      d.mensajes.forEach(m => {
        if (m.id > ultimoMsgId) ultimoMsgId = m.id;
        renderBurbuja(m);
      });

      if (inicial || d.mensajes.length) {
        msgsWrap.scrollTop = msgsWrap.scrollHeight;
      }

      // Actualizar badge global silenciosamente
      actualizarBadgeGlobal();

    } catch (_) {}
  }

  /* ── Renderizar burbuja ──────────────────────────────── */
  function renderBurbuja(m) {
    // Evitar duplicados
    if (document.querySelector(`[data-mid="${m.id}"]`)) return;

    const soyYo = m.remitente_id == MI_ID;
    const wrap  = document.createElement('div');
    wrap.className = 'msg-wrap';
    wrap.dataset.mid = m.id;
    wrap.innerHTML = `
      <div class="msg-burbuja ${soyYo ? 'msg-yo' : 'msg-otro'}">
        ${esc(m.contenido)}
        <div class="msg-hora">${esc(m.hora)}</div>
      </div>`;
    msgsWrap.appendChild(wrap);
  }

  /* ── Enviar ──────────────────────────────────────────── */
  async function enviar() {
    const txt = inputMsg.value.trim();
    if (!txt || !destinatarioId) return;

    btnSend.disabled = true;
    inputMsg.value   = '';
    inputMsg.style.height = 'auto';

    try {
      await fetch(API + 'enviar.php', {
        method : 'POST',
        headers: {'Content-Type': 'application/json'},
        body   : JSON.stringify({ destinatario_id: destinatarioId, contenido: txt })
      });
      await cargarMensajes(false);
    } catch (_) {}

    btnSend.disabled = false;
    inputMsg.focus();
  }

  /* ── Volver a lista ──────────────────────────────────── */
  function volverALista() {
    clearInterval(pollTimer);
    destinatarioId = null;

    listaWrap.style.display  = 'block';
    msgsPanel.style.display  = 'none';
    btnBack.style.display    = 'none';
    headerTitle.textContent  = 'Chat interno';
    headerSub.style.display  = 'none';

    cargarUsuarios();
    actualizarBadgeGlobal();
  }

  /* ── Toggle panel ────────────────────────────────────── */
  fab.addEventListener('click', () => {
    panelAbierto = panel.classList.toggle('open');
    if (panelAbierto) {
      fab.classList.remove('tiene-mensajes'); // quitar pulso al abrir
      cargarUsuarios();
    } else {
      clearInterval(pollTimer);
      // Restaurar pulso si quedan mensajes
      if (totalNoLeidos > 0) fab.classList.add('tiene-mensajes');
    }
  });

  btnClose.addEventListener('click', () => {
    panel.classList.remove('open');
    panelAbierto = false;
    clearInterval(pollTimer);
    if (totalNoLeidos > 0) fab.classList.add('tiene-mensajes');
  });

  btnBack.addEventListener('click', volverALista);

  /* ── Input ───────────────────────────────────────────── */
  btnSend.addEventListener('click', enviar);
  inputMsg.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey){ e.preventDefault(); enviar(); }
  });
  inputMsg.addEventListener('input', () => {
    inputMsg.style.height = 'auto';
    inputMsg.style.height = Math.min(inputMsg.scrollHeight, 80) + 'px';
  });

  /* ── Badge periódico ─────────────────────────────────── */
  actualizarBadgeGlobal(); // inmediato al cargar la página
  badgeTimer = setInterval(actualizarBadgeGlobal, 8000); // cada 8s

})();
</script>