/** Cliente HTTP do app: Bearer JWT, timeout, erros tipados, retry de sessão e modo offline. */

import {
  arquivoGuardado,
  guardarArquivo,
  guardarLeitura,
  leituraGuardada,
  mudarEstado,
  tratarEnvioSemRede,
} from './offline';

export class ApiError extends Error {
  readonly status: number;

  constructor(message: string, status: number) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
  }

  /**
   * Sessão inválida/expirada — o app deve voltar para o login.
   *
   * Vários controllers devolvem 401 também para falta de permissão
   * ("Você não está autorizado a Visualizar Clientes"), com a sessão ainda
   * válida. Por isso o status sozinho não basta: só a mensagem de token/login
   * derruba a sessão. As áreas do técnico e do colaborador usam 403 com a mesma
   * mensagem, e ficam cobertas pelo mesmo teste.
   */
  get isAuthFailure(): boolean {
    if (this.status !== 401 && this.status !== 403) return false;
    return /fa[çc]a (o )?login|login novamente|token (inv[áa]lido|expirado)|n[ãa]o autenticado/i.test(
      this.message,
    );
  }
}

export interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
  body?: unknown;
  token?: string | null;
  timeoutMs?: number;
  signal?: AbortSignal;
  /** Identificador do envio: o servidor não grava o mesmo duas vezes. */
  envioId?: string;
}

/**
 * Renova o acesso vencido (store). Devolve o token novo, null se a sessão não
 * tem como ser renovada, e lança ApiError(0) se não há rede para renovar.
 */
let renovador: ((tokenUsado: string) => Promise<string | null>) | null = null;

export function definirRenovador(fn: typeof renovador): void {
  renovador = fn;
}

export function novoEnvioId(): string {
  return globalThis.crypto?.randomUUID?.() ?? `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`;
}

const DEFAULT_TIMEOUT = 20000;

/**
 * Instalações sem mod_rewrite (caso comum em hospedagem compartilhada) respondem
 * 404 em /api/v1 e só aceitam /index.php/api/v1. Guardamos por URL qual forma
 * funcionou para não pagar o 404 em toda requisição.
 */
const needsIndexPhp = new Map<string, boolean>();

/** Mescla sinais do chamador com o timeout interno (sem depender de AbortSignal.any). */
function withTimeout(signal: AbortSignal | undefined, timeoutMs: number) {
  const controller = new AbortController();
  const timer = window.setTimeout(() => controller.abort(), timeoutMs);
  if (signal) {
    if (signal.aborted) controller.abort();
    else signal.addEventListener('abort', () => controller.abort(), { once: true });
  }
  return { signal: controller.signal, done: () => window.clearTimeout(timer) };
}

/**
 * Normaliza o caminho do endpoint.
 *
 * A API devolve caminhos relativos à API v1 (fotos, PDF do holerite), como
 * "tecnico/foto/12". Sem barra inicial, a concatenação com a base virava
 * "https://host/mapostecnico/foto/12" e a imagem nunca carregava.
 */
function normalizePath(path: string): string {
  const p = path.trim();
  if (!p) return p;
  if (/^https?:\/\//i.test(p)) return p;
  if (p.startsWith('/')) return p;
  return `/api/v1/${p}`;
}

/** Executa a requisição, descobrindo uma vez por servidor se precisa de /index.php. */
async function rawRequest(baseUrl: string, path: string, options: RequestOptions): Promise<Response> {
  const { method = 'GET', body, token, timeoutMs = DEFAULT_TIMEOUT, signal, envioId } = options;
  const headers: Record<string, string> = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (token) headers.Authorization = `Bearer ${token}`;
  if (envioId) headers['X-Envio-Id'] = envioId;

  const attempt = async (useIndexPhp: boolean): Promise<Response> => {
    const { signal: merged, done } = withTimeout(signal, timeoutMs);
    try {
      return await fetch(`${baseUrl}${useIndexPhp ? '/index.php' : ''}${normalizePath(path)}`, {
        method,
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
        signal: merged,
        mode: 'cors',
        credentials: 'omit',
        cache: 'no-store',
      });
    } catch (error) {
      if ((error as Error).name === 'AbortError') {
        throw new ApiError('Tempo de resposta esgotado. Verifique sua conexão.', 0);
      }
      throw new ApiError(
        'Não foi possível falar com o servidor. Verifique a URL e se a API está liberada para este aplicativo.',
        0,
      );
    } finally {
      done();
    }
  };

  let useIndexPhp = needsIndexPhp.get(baseUrl) ?? false;
  let response = await attempt(useIndexPhp);

  // 404 na forma "bonita" = servidor sem rewrite: tenta pelo index.php e memoriza.
  if (response.status === 404 && !useIndexPhp) {
    const retry = await attempt(true);
    if (retry.ok || retry.status !== 404) {
      needsIndexPhp.set(baseUrl, true);
      useIndexPhp = true;
      response = retry;
    }
  }

  return response;
}

/** Mensagem de erro do envelope, já sem HTML de validation_errors(). */
function mensagemDeErro(payload: unknown, status: number, bruto = ''): string {
  if (payload && typeof payload === 'object' && 'message' in payload) {
    const texto = String((payload as { message: unknown }).message);
    if (texto.trim()) return stripTags(texto);
  }
  const detalhe = status >= 500 ? detalheDoErro(bruto) : '';
  return detalhe ? `Falha na requisição (HTTP ${status}): ${detalhe}` : `Falha na requisição (HTTP ${status}).`;
}

/**
 * Erro fatal/banco do CodeIgniter vem em HTML. Extrai a linha útil ("Table
 * ... doesn't exist", "Class ... not found") para quem estiver testando saber
 * o que corrigir no servidor, em vez de um 500 sem explicação.
 */
function detalheDoErro(bruto: string): string {
  if (!bruto) return '';
  const semComentario = bruto.replace(/<!--([\s\S]*?)-->/g, ' $1 ');
  const texto = stripTags(
    semComentario
      .replace(/<(style|script)[\s\S]*?<\/\1>/gi, ' ')
      .replace(/<\/?(p|h\d|div|br)[^>]*>/gi, ' ')
      .replace(/&quot;/g, '"')
      .replace(/&#0?39;/g, "'"),
  );
  const achado =
    texto.match(/(Error Number:.*?)(?:Filename:|SELECT |INSERT |UPDATE |$)/i) ??
    texto.match(/(?:Message|Error):\s*(.*?)(?:Filename:| in \/|$)/i);
  const linha = (achado?.[1] ?? '').trim();
  return linha.length > 220 ? `${linha.slice(0, 220)}…` : linha;
}

/** Falha de rede (sem sinal, servidor fora do ar ou tempo esgotado), não recusa do servidor. */
function semRede(err: unknown): boolean {
  return err instanceof ApiError && err.status === 0;
}

function aparelhoOffline(): boolean {
  return typeof navigator !== 'undefined' && navigator.onLine === false;
}

const PRECISA_INTERNET = 'Sem internet: esta ação precisa de conexão com o servidor. Tente de novo quando a internet voltar.';

/**
 * Requisição com o modo offline: leitura que dá certo é guardada no aparelho
 * e, sem rede, a tela recebe a última cópia; envio sem rede entra na fila
 * quando a ação permite (offline-regras.ts).
 */
export async function request<T>(baseUrl: string, path: string, options: RequestOptions = {}): Promise<T> {
  const metodo = options.method ?? 'GET';
  if (!options.token) return requestRede<T>(baseUrl, path, options);

  if (metodo === 'GET') {
    const usarGuardado = async (): Promise<T | null> => {
      const guardado = await leituraGuardada(baseUrl, path);
      if (!guardado) return null;
      mudarEstado({ semRede: true, usandoGuardado: guardado.salvoEm });
      return guardado.dados as T;
    };
    if (aparelhoOffline()) {
      const guardado = await usarGuardado();
      if (guardado !== null) return guardado;
    }
    try {
      const payload = await requestRede<T>(baseUrl, path, options);
      const recusado = payload && typeof payload === 'object' && (payload as { status?: unknown }).status === false;
      if (!recusado) void guardarLeitura(baseUrl, path, payload);
      mudarEstado({ semRede: false, usandoGuardado: null });
      return payload;
    } catch (err) {
      if (semRede(err)) {
        const guardado = await usarGuardado();
        if (guardado !== null) return guardado;
        throw new ApiError('Sem internet e esta tela ainda não foi baixada no aparelho. Conecte-se e use "Baixar para usar offline".', 0);
      }
      throw err;
    }
  }

  // O mesmo identificador vale para esta tentativa e para a da fila: se a
  // resposta se perder, o servidor reconhece a repetição.
  const envioId = novoEnvioId();
  const envioSemRede = async (): Promise<T> => {
    const envelope = await tratarEnvioSemRede(baseUrl, path, metodo, options.body, envioId);
    if (envelope) return envelope as T;
    throw new ApiError(PRECISA_INTERNET, 0);
  };
  if (aparelhoOffline()) return envioSemRede();
  try {
    const payload = await requestRede<T>(baseUrl, path, { ...options, envioId });
    mudarEstado({ semRede: false });
    return payload;
  } catch (err) {
    if (semRede(err)) return envioSemRede();
    throw err;
  }
}

/** Só a rede, sem cópia guardada nem fila (usado também pela sincronização). */
export async function requestRede<T>(baseUrl: string, path: string, options: RequestOptions = {}): Promise<T> {
  try {
    return await umaTentativa<T>(baseUrl, path, options);
  } catch (err) {
    // Acesso vencido enquanto estava sem internet: renova e repete uma vez,
    // em vez de mandar a pessoa para o login.
    if (!(err instanceof ApiError && err.isAuthFailure && options.token && renovador)) throw err;
    const novo = await renovador(options.token);
    if (!novo || novo === options.token) throw err;
    return umaTentativa<T>(baseUrl, path, { ...options, token: novo });
  }
}

async function umaTentativa<T>(baseUrl: string, path: string, options: RequestOptions): Promise<T> {
  const response = await rawRequest(baseUrl, path, options);
  const text = await response.text();
  const payload = lerJson(text);

  if (!response.ok) {
    throw new ApiError(mensagemDeErro(payload, response.status, text), response.status);
  }
  if (payload === null) {
    const detalhe = detalheDoErro(text) || resumoTexto(text);
    throw new ApiError(
      detalhe ? `Resposta inválida do servidor (não é JSON): ${detalhe}` : 'Resposta inválida do servidor (não é JSON).',
      response.status,
    );
  }

  return payload as T;
}

/**
 * Lê o JSON da resposta. Servidor com display_errors ligado imprime avisos do
 * PHP (Warning, Deprecated) antes do JSON; a resposta continua válida depois
 * deles, então o envelope é recuperado em vez de virar "não é JSON".
 */
export function lerJson(text: string): unknown {
  if (!text) return null;
  try {
    return JSON.parse(text);
  } catch {
    /* tenta achar o envelope depois do aviso */
  }
  const inicio = text.search(/\{\s*"status"\s*:/);
  if (inicio < 0) return null;
  const fim = text.lastIndexOf('}');
  if (fim <= inicio) return null;
  try {
    const payload = JSON.parse(text.slice(inicio, fim + 1));
    console.warn('[api] aviso do servidor antes do JSON:', resumoTexto(text.slice(0, inicio)));
    return payload;
  } catch {
    return null;
  }
}

/** Primeiros caracteres úteis de uma resposta que não é JSON (sem HTML). */
function resumoTexto(text: string): string {
  const limpo = stripTags(text.replace(/<(style|script)[\s\S]*?<\/\1>/gi, ' '));
  return limpo.length > 200 ? `${limpo.slice(0, 200)}…` : limpo;
}

/**
 * Baixa um endpoint binário (foto, assinatura, PDF de holerite) com o token no
 * cabeçalho — <img src> não carrega Authorization, então a imagem vem por blob.
 */
export async function requestBlob(
  baseUrl: string,
  path: string,
  options: RequestOptions = {},
): Promise<Blob> {
  const guardavel = Boolean(options.token) && (options.method ?? 'GET') === 'GET';
  if (guardavel && aparelhoOffline()) {
    const guardado = await arquivoGuardado(baseUrl, path);
    if (guardado) return guardado;
  }
  let response: Response;
  try {
    response = await rawRequest(baseUrl, path, options);
  } catch (err) {
    if (guardavel && semRede(err)) {
      const guardado = await arquivoGuardado(baseUrl, path);
      if (guardado) return guardado;
    }
    throw err;
  }
  if (!response.ok) {
    const text = await response.text();
    throw new ApiError(mensagemDeErro(lerJson(text), response.status, text), response.status);
  }

  const blob = await response.blob();
  if (guardavel) void guardarArquivo(baseUrl, path, blob);
  return blob;
}

/** Os controllers devolvem HTML em validation_errors(); limpamos para exibir texto. */
export function stripTags(value: string): string {
  return value
    .replace(/<br\s*\/?>/gi, ' ')
    .replace(/<\/?[^>]+>/g, '')
    .replace(/\s+/g, ' ')
    .trim();
}
