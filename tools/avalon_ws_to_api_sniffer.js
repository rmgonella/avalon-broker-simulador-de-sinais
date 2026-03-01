/**
 * AvalonBroker WebSocket -> API Candle Ingest (Browser Sniffer)
 * ----------------------------------------------------------
 * Como usar:
 * 1) Abra a sala/gráfico da Avalon no navegador (onde o WebSocket do broker conecta).
 * 2) Abra o DevTools (F12) > Console.
 * 3) Cole este script e pressione Enter.
 * 4) Mantenha a aba aberta. Ele vai capturar mensagens do WebSocket e enviar OHLC para seu sistema.
 *
 * Segurança:
 * - Este script roda APENAS no seu navegador.
 * - Ele NÃO "instala" nada no servidor e não cria backdoors.
 *
 * Ajustes rápidos:
 * - Se seu sistema não estiver em http://trade.techinnovationbr.com.br, altere API_BASE.
 * - Se você mudou APP_KEY no config/config.php, altere API_KEY.
 */

(function () {
  const API_BASE = 'http://trade.techinnovationbr.com.br';
  const API_ENDPOINT = API_BASE.replace(/\/$/, '') + '/api/candles';
  const API_KEY = 'avalonbroker_secret_key_change_in_production_2024';

  // throttle para evitar flood no servidor
  const SEND_EVERY_MS = 900; // 0.9s
  let lastSend = 0;

  // Fila simples para agrupar candles
  let queue = [];
  let flushTimer = null;

  function nowMs() { return Date.now(); }

  function safeJsonParse(str) {
    try { return JSON.parse(str); } catch (e) { return null; }
  }

  // Heurística: tentar encontrar candles em formatos diferentes
  function extractCandlesFromMessage(msg) {
    // Retorna array de candles normalizados: {symbol,timeframe,time,open,high,low,close,volume}
    const out = [];

    // Caso 1: mensagem já vem como objeto com candles
    if (msg && typeof msg === 'object') {
      // possíveis caminhos comuns
      const candidates = [
        msg.candles,
        msg.data && msg.data.candles,
        msg.payload && msg.payload.candles,
        msg.kline ? [msg.kline] : null,
        msg.ohlc ? [msg.ohlc] : null,
      ].filter(Boolean);

      for (const cset of candidates) {
        if (!Array.isArray(cset)) continue;
        for (const c of cset) {
          const candle = normalizeCandleLike(c, msg);
          if (candle) out.push(candle);
        }
      }

      // Algumas APIs mandam arrays tipo: [t,o,h,l,c,v]
      if (Array.isArray(msg) && msg.length >= 5) {
        const candle = normalizeArrayCandle(msg, null);
        if (candle) out.push(candle);
      }

      return out;
    }

    return out;
  }

  function normalizeArrayCandle(arr, meta) {
    // arr: [time, open, high, low, close, volume?]
    const t = Number(arr[0]);
    if (!Number.isFinite(t)) return null;
    const o = Number(arr[1]), h = Number(arr[2]), l = Number(arr[3]), c = Number(arr[4]);
    if (![o,h,l,c].every(Number.isFinite)) return null;
    const v = arr.length >= 6 ? Number(arr[5]) : 0;
    return {
      symbol: (meta && meta.symbol) || (meta && meta.asset) || 'UNKNOWN',
      timeframe: (meta && meta.timeframe) || (meta && meta.tf) || 'M5',
      time: t,
      open: o, high: h, low: l, close: c,
      volume: Number.isFinite(v) ? v : 0,
    };
  }

  function normalizeCandleLike(c, meta) {
    if (!c || typeof c !== 'object') return null;

    // Mapear nomes comuns
    const t = Number(c.time ?? c.t ?? c.timestamp ?? c.ts ?? c.openTime ?? c.open_time);
    const o = Number(c.open ?? c.o);
    const h = Number(c.high ?? c.h);
    const l = Number(c.low ?? c.l);
    const cl = Number(c.close ?? c.c);
    const v = Number(c.volume ?? c.v ?? 0);

    if (!Number.isFinite(t) || ![o,h,l,cl].every(Number.isFinite)) return null;

    const symbol = c.symbol ?? c.asset ?? (meta && (meta.symbol ?? meta.asset)) ?? 'UNKNOWN';
    const timeframe = c.timeframe ?? c.tf ?? (meta && (meta.timeframe ?? meta.tf)) ?? 'M5';

    return {
      symbol: String(symbol),
      timeframe: String(timeframe),
      time: t,
      open: o, high: h, low: l, close: cl,
      volume: Number.isFinite(v) ? v : 0,
    };
  }

  async function flush() {
    flushTimer = null;
    if (!queue.length) return;

    // Agrupar e enviar até 200 candles por request
    const batch = queue.splice(0, 200);

    try {
      const res = await fetch(API_ENDPOINT, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-API-KEY': API_KEY,
        },
        body: JSON.stringify({ candles: batch }),
        credentials: 'omit',
      });

      if (!res.ok) {
        const txt = await res.text().catch(() => '');
        console.warn('[Sniffer] Falha ao enviar candles:', res.status, txt.slice(0, 200));
        return;
      }

      const data = await res.json().catch(() => ({}));
      console.log('[Sniffer] Enviado:', batch.length, 'candles | resp:', data);

    } catch (e) {
      console.warn('[Sniffer] Erro de rede ao enviar candles:', e);
    }
  }

  function scheduleFlush() {
    if (flushTimer) return;
    flushTimer = setTimeout(flush, 400);
  }

  function enqueueCandles(candles) {
    if (!candles || !candles.length) return;

    // Throttle simples
    const t = nowMs();
    if (t - lastSend < SEND_EVERY_MS) {
      // ainda assim guarda, mas evita log demais
    } else {
      lastSend = t;
    }

    // Filtros básicos (evitar UNKNOWN se possível)
    for (const c of candles) {
      if (!c || !Number.isFinite(Number(c.time))) continue;
      queue.push(c);
    }
    scheduleFlush();
  }

  // Monkey patch WebSocket para capturar mensagens
  const OriginalWebSocket = window.WebSocket;
  if (!OriginalWebSocket) {
    console.warn('[Sniffer] WebSocket não encontrado neste navegador.');
    return;
  }

  if (window.__AVALON_SNIFFER_INSTALLED__) {
    console.log('[Sniffer] Já está instalado nesta aba.');
    return;
  }
  window.__AVALON_SNIFFER_INSTALLED__ = true;

  window.WebSocket = function (url, protocols) {
    const ws = protocols ? new OriginalWebSocket(url, protocols) : new OriginalWebSocket(url);

    ws.addEventListener('message', (ev) => {
      // payload pode vir em string, blob, arraybuffer
      if (!ev) return;

      const handleText = (text) => {
        const msg = safeJsonParse(text);
        if (!msg) return;
        const candles = extractCandlesFromMessage(msg);
        if (candles.length) enqueueCandles(candles);
      };

      if (typeof ev.data === 'string') {
        handleText(ev.data);
        return;
      }

      if (ev.data instanceof Blob) {
        ev.data.text().then(handleText).catch(() => {});
        return;
      }

      if (ev.data instanceof ArrayBuffer) {
        try {
          const text = new TextDecoder('utf-8').decode(new Uint8Array(ev.data));
          handleText(text);
        } catch (e) {}
        return;
      }
    });

    return ws;
  };

  window.WebSocket.prototype = OriginalWebSocket.prototype;

  console.log('%c[Sniffer] Instalado!\n- Abra/atualize a página do gráfico da Avalon\n- Verifique o Console por logs de envio\n- O endpoint é: ' + API_ENDPOINT, 'color: #22c55e; font-weight: bold;');
})();
