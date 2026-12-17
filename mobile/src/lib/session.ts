/** Sessão persistida: token JWT + perfil + permissões do usuário. */

import type { LoginResult, Usuario } from './types';

const KEY = 'mapos.session';

export interface Session {
  token: string;
  user: Usuario;
  permissions: Record<string, string>;
  createdAt: number;
  /** Renova o access token sem novo login (uso único, API v5). */
  refreshToken?: string;
  /** Quando o access token vence (ms desde 1970). */
  expiraEm?: number;
}

export interface RenovacaoSessao {
  refreshToken?: string;
  expiraEm?: number;
}

function read(): Session | null {
  try {
    const raw = window.localStorage.getItem(KEY);
    if (!raw) return null;
    return JSON.parse(raw) as Session;
  } catch {
    return null;
  }
}

export function getSession(): Session | null {
  return read();
}

export function saveSession(token: string, user: Usuario, permissions: Record<string, string>, renovacao: RenovacaoSessao = {}): Session {
  const session: Session = { token, user, permissions, createdAt: Date.now(), ...renovacao };
  try {
    window.localStorage.setItem(KEY, JSON.stringify(session));
  } catch {
    /* storage indisponível: sessão fica só em memória */
  }
  return session;
}

/** Dados de renovação de um LoginResult (login ou refresh). */
export function renovacaoDe(result: LoginResult, agora = Date.now()): RenovacaoSessao {
  return {
    refreshToken: result.refresh_token,
    expiraEm: typeof result.expires_in === 'number' ? agora + result.expires_in * 1000 : undefined,
  };
}

/** true quando falta menos de `margemMs` para o access token vencer. */
export function venceEm(session: Session | null, margemMs = 60_000, agora = Date.now()): boolean {
  return Boolean(session?.refreshToken && session.expiraEm && session.expiraEm - agora <= margemMs);
}

export function clearSession(): void {
  try {
    window.localStorage.removeItem(KEY);
  } catch {
    /* ignora */
  }
}

/** O login devolve permissions: [ { vOs: "1", ... } ]; achatamos para consulta direta. */
export function flattenPermissions(result: LoginResult): Record<string, string> {
  const merged: Record<string, string> = {};
  for (const group of result.permissions ?? []) {
    if (!group || typeof group !== 'object') continue;
    for (const [key, value] of Object.entries(group)) {
      merged[key] = String(value);
    }
  }
  return merged;
}

export function can(session: Session | null, permission: string): boolean {
  if (!session) return false;
  return session.permissions[permission] === '1';
}
