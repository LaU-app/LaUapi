#!/usr/bin/env node
/**
 * Servidor de tiempo real SOLO PARA DESARROLLO, compatible con el subconjunto del protocolo de Pusher
 * que usa LaU (canales privados, eventos del servidor y eventos `client-*`).
 *
 * Existe para probar el chat sin credenciales de Pusher. Laravel (pusher-php-server) y pusher-js hablan
 * con él sin cambios de código: solo cambian PUSHER_HOST/PUSHER_PORT y VITE_PUSHER_*.
 * Valida las mismas firmas HMAC que Pusher, así que también sirve para comprobar permisos.
 *
 * Uso: node scripts/dev/pusher-local.mjs   (lee PUSHER_APP_* de .env; escucha en 127.0.0.1)
 */
import { createServer } from 'node:http';
import { createHash, createHmac, randomInt, timingSafeEqual } from 'node:crypto';
import { existsSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const envFile = fileURLToPath(new URL('../../.env', import.meta.url));
const fileEnv = existsSync(envFile)
  ? Object.fromEntries(
      readFileSync(envFile, 'utf8')
        .split('\n')
        .map((line) => line.match(/^(PUSHER_\w+)=(.*)$/))
        .filter(Boolean)
        .map(([, key, value]) => [key, value.trim().replace(/^"|"$/g, '')]),
    )
  : {};
const env = { ...fileEnv, ...process.env };
const APP_ID = env.PUSHER_APP_ID;
const KEY = env.PUSHER_APP_KEY;
const SECRET = env.PUSHER_APP_SECRET;
const PORT = Number(env.PUSHER_PORT || 6001);

if (env.APP_ENV === 'production' || !APP_ID || !KEY || !SECRET) {
  console.error('Falta PUSHER_APP_ID/KEY/SECRET en .env, o el entorno es producción. No se inicia.');
  process.exit(1);
}

const sign = (text) => createHmac('sha256', SECRET).update(text).digest('hex');
const sameHex = (a, b) => {
  const left = Buffer.from(String(a), 'utf8');
  const right = Buffer.from(String(b), 'utf8');
  return left.length === right.length && timingSafeEqual(left, right);
};

/** canal -> Set<cliente> */
const channels = new Map();

function encodeFrame(text, opcode = 1) {
  const payload = Buffer.from(text);
  const size = payload.length;
  let header;
  if (size < 126) header = Buffer.from([0x80 | opcode, size]);
  else if (size < 65536) {
    header = Buffer.alloc(4);
    header[0] = 0x80 | opcode;
    header[1] = 126;
    header.writeUInt16BE(size, 2);
  } else {
    header = Buffer.alloc(10);
    header[0] = 0x80 | opcode;
    header[1] = 127;
    header.writeBigUInt64BE(BigInt(size), 2);
  }
  return Buffer.concat([header, payload]);
}

const send = (client, event, data, channel) => {
  if (client.socket.destroyed) return;
  client.socket.write(
    encodeFrame(JSON.stringify({ event, ...(channel ? { channel } : {}), data: typeof data === 'string' ? data : JSON.stringify(data) })),
  );
};

function broadcast(channel, event, data, exceptId) {
  for (const client of channels.get(channel) ?? []) if (client.id !== exceptId) send(client, event, data, channel);
}

function onMessage(client, raw) {
  let message;
  try {
    message = JSON.parse(raw);
  } catch {
    return;
  }
  const { event } = message;
  const data = typeof message.data === 'string' && message.data.startsWith('{') ? JSON.parse(message.data) : message.data;

  if (event === 'pusher:ping') return send(client, 'pusher:pong', {});
  if (event === 'pusher:subscribe') {
    const { channel, auth } = data ?? {};
    if (/^(private|presence)-/.test(channel ?? '') && !sameHex(auth, `${KEY}:${sign(`${client.id}:${channel}`)}`)) {
      console.log(`[rt] rechazado ${client.id} -> ${channel}`);
      return send(client, 'pusher:subscription_error', { type: 'AuthError', error: 'Firma inválida', status: 401 }, channel);
    }
    if (!channels.has(channel)) channels.set(channel, new Set());
    channels.get(channel).add(client);
    client.channels.add(channel);
    console.log(`[rt] ${client.id} + ${channel} (${channels.get(channel).size})`);
    return send(client, 'pusher_internal:subscription_succeeded', {}, channel);
  }
  if (event === 'pusher:unsubscribe') {
    channels.get(data?.channel)?.delete(client);
    client.channels.delete(data?.channel);
    return console.log(`[rt] ${client.id} - ${data?.channel}`);
  }
  // Igual que Pusher: solo quien está suscrito a un canal privado puede emitir client-*
  if (event?.startsWith('client-') && client.channels.has(message.channel)) broadcast(message.channel, event, data, client.id);
}

function readFrames(client, chunk) {
  client.buffer = Buffer.concat([client.buffer, chunk]);
  while (client.buffer.length >= 2) {
    const opcode = client.buffer[0] & 0x0f;
    let size = client.buffer[1] & 0x7f;
    let offset = 2;
    if (size === 126) {
      if (client.buffer.length < 4) return;
      size = client.buffer.readUInt16BE(2);
      offset = 4;
    } else if (size === 127) {
      if (client.buffer.length < 10) return;
      size = Number(client.buffer.readBigUInt64BE(2));
      offset = 10;
    }
    if (client.buffer.length < offset + 4 + size) return;
    const mask = client.buffer.subarray(offset, offset + 4);
    const payload = Buffer.from(client.buffer.subarray(offset + 4, offset + 4 + size)).map((byte, i) => byte ^ mask[i % 4]);
    client.buffer = client.buffer.subarray(offset + 4 + size);
    if (opcode === 8) return client.socket.end(encodeFrame('', 8));
    if (opcode === 9) client.socket.write(encodeFrame(payload, 10));
    if (opcode === 1) onMessage(client, payload.toString('utf8'));
  }
}

const server = createServer((req, res) => {
  const url = new URL(req.url, `http://${req.headers.host}`);
  const reply = (status, body) => {
    res.writeHead(status, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify(body));
  };
  if (req.method === 'GET' && url.pathname === '/') return reply(200, { ok: true, canales: [...channels.keys()] });

  let body = '';
  req.on('data', (chunk) => (body += chunk));
  req.on('end', () => {
    const params = new URLSearchParams(url.search);
    const signature = params.get('auth_signature');
    params.delete('auth_signature');
    const query = [...params].sort(([a], [b]) => (a < b ? -1 : 1)).map(([k, v]) => `${k}=${v}`).join('&');
    if (!signature || !sameHex(signature, sign(`${req.method}\n${url.pathname}\n${query}`))) return reply(401, { error: 'Firma inválida' });
    if (req.method === 'POST' && url.pathname === `/apps/${APP_ID}/events`) {
      const { name, data, channels: targets = [], channel, socket_id: except } = JSON.parse(body);
      for (const target of channel ? [channel] : targets) broadcast(target, name, data, except);
      return reply(200, {});
    }
    return reply(404, { error: 'Ruta no emulada' });
  });
});

server.on('upgrade', (req, socket) => {
  if (!req.url.startsWith(`/app/${KEY}`)) return socket.destroy();
  const accept = createHash('sha1').update(`${req.headers['sec-websocket-key']}258EAFA5-E914-47DA-95CA-C5AB0DC85B11`).digest('base64');
  socket.write(`HTTP/1.1 101 Switching Protocols\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Accept: ${accept}\r\n\r\n`);
  const client = { id: `${randomInt(1e6)}.${randomInt(1e6)}`, socket, channels: new Set(), buffer: Buffer.alloc(0) };
  socket.on('data', (chunk) => readFrames(client, chunk));
  const leave = () => client.channels.forEach((name) => channels.get(name)?.delete(client));
  socket.on('close', leave);
  socket.on('error', leave);
  send(client, 'pusher:connection_established', { socket_id: client.id, activity_timeout: 120 });
});

server.listen(PORT, '127.0.0.1', () => console.log(`[rt] Pusher local en 127.0.0.1:${PORT} (app ${APP_ID})`));
