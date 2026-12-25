/** Estado global do app: servidor, sessão, área, branding e permissões. */

import { limparDadosLocais } from './offline';
import { definirRenovador } from './http';
import { esquecerTelas } from './hooks';
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import * as api from './api';
import { ApiError } from './http';
import { clearBrand, clearServerUrl, getAreaPreferida, getBrand, setAreaPreferida, getServerUrl, resolveServerUrl, setBrand, setServerUrl, type Brand } from './config';
import { can as canPermission, clearSession, flattenPermissions, getSession, renovacaoDe, saveSession, venceEm, type Session } from './session';
import { areasDisponiveis, detectArea, homePathFor, type Area } from './area';
import { navigate } from './router';

export type Status = 'booting' | 'no-server' | 'logged-out' | 'ready';

interface AppState {
  status: Status;
  serverUrl: string | null;
  session: Session | null;
  area: Area;
  areas: Area[];
  trocarArea: (area: Area) => void;
  brand: Brand | null;
  error: string | null;
  twoFactor: boolean;
  signIn: (email: string, password: string, codigo?: string) => Promise<void>;
  signOut: () => void;
  connect: (url: string) => Promise<void>;
  disconnect: () => void;
  can: (permission: string) => boolean;
  refreshBrand: () => Promise<void>;
  clearError: () => void;
}

const AppContext = createContext<AppState | null>(null);


/** Cópias de clientes, OS e RH não ficam no aparelho depois de sair da conta. */
function apagarCopias(): void {
  esquecerTelas();
  void limparDadosLocais();
}

export function AppProvider({ children }: { children: ReactNode }) {
  const [serverUrl, setServer] = useState<string | null>(() => resolveServerUrl());
  const [session, setSessionState] = useState<Session | null>(() => getSession());
  const [brand, setBrandState] = useState<Brand | null>(() => getBrand());
  const [status, setStatus] = useState<Status>('booting');
  const [error, setError] = useState<string | null>(null);
  const [twoFactor, setTwoFactor] = useState(false);
  const [areaPreferida, setAreaPreferidaState] = useState<Area | null>(() => getAreaPreferida() as Area | null);

  const refreshBrand = useCallback(async () => {
    const url = serverUrl;
    const token = session?.token;
    if (!url) return;
    if (!token) {
      // Antes do login só a marca pública: assim a logo trocada no sistema
      // já aparece na tela de login, sem esperar o usuário entrar.
      try {
        const marca = await api.marca(url);
        setBrandState((prev) => {
          const next: Brand = {
            appName: marca.appName || marca.nome || 'MAPOS',
            emitente: { ...(prev?.emitente ?? {}), nome: marca.nome || prev?.emitente?.nome, url_logo: marca.url_logo ?? undefined },
          };
          setBrand(next);
          return next;
        });
      } catch {
        /* servidor sem /marca (versão antiga): mantém o que já havia */
      }
      return;
    }
    try {
      const data = await api.emitente(url, token);
      const emitente = data.emitente === false ? null : data.emitente;
      const next: Brand = {
        appName: data.appName || emitente?.nome || 'MAPOS',
        emitente: emitente
          ? {
              nome: emitente.nome,
              telefone: emitente.telefone,
              email: emitente.email,
              url_logo: emitente.url_logo,
              cidade: emitente.cidade,
              estado: emitente.estado,
            }
          : null,
      };
      setBrandState(next);
      setBrand(next);
    } catch {
      /* branding é opcional: mantém o que já havia */
    }
  }, [serverUrl, session?.token]);

  useEffect(() => {
    if (!serverUrl) {
      setStatus('no-server');
      return;
    }
    setStatus(session ? 'ready' : 'logged-out');
    void refreshBrand();
  }, [serverUrl, session, refreshBrand]);

  // Permissões guardadas no login ficam velhas quando o perfil muda no
  // sistema (ex.: liberar a Área do Colaborador). Relê de /conta ao abrir e ao
  // voltar ao primeiro plano; servidor antigo não manda a lista e nada muda.
  const refreshPermissions = useCallback(async () => {
    const url = serverUrl;
    const atual = session;
    if (!url || !atual) return;
    try {
      const conta = await api.conta(url, atual.token);
      if (!conta.permissions) return;
      const novas = flattenPermissions({ permissions: conta.permissions } as Parameters<typeof flattenPermissions>[0]);
      if (JSON.stringify(novas) === JSON.stringify(atual.permissions)) return;
      setSessionState(saveSession(atual.token, atual.user, novas, { refreshToken: atual.refreshToken, expiraEm: atual.expiraEm }));
    } catch {
      /* sem rede ou token vencido: as telas tratam; mantém as permissões guardadas */
    }
  }, [serverUrl, session]);

  useEffect(() => {
    void refreshPermissions();
    // só ao abrir com a sessão (token): refreshPermissions muda a cada sessão salva
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [serverUrl, session?.token]);

  // A logo e as permissões podem mudar no sistema com o app aberto: busca de
  // novo quando ele volta ao primeiro plano.
  useEffect(() => {
    const onVisible = () => {
      if (document.visibilityState === 'visible') {
        void refreshBrand();
        void refreshPermissions();
      }
    };
    document.addEventListener('visibilitychange', onVisible);
    return () => document.removeEventListener('visibilitychange', onVisible);
  }, [refreshBrand, refreshPermissions]);

  // Ícone da aba/PWA acompanha a logo da empresa.
  useEffect(() => {
    const logo = brand?.emitente?.url_logo;
    document.querySelectorAll<HTMLLinkElement>('link[rel="icon"], link[rel="apple-touch-icon"]').forEach((link) => {
      if (!link.dataset.padrao) link.dataset.padrao = link.getAttribute('href') ?? '';
      link.href = logo || link.dataset.padrao;
      if (link.rel === 'icon') link.type = logo ? '' : 'image/svg+xml';
    });
  }, [brand?.emitente?.url_logo]);

  // Renova o access token com o refresh token (uso único) um minuto antes de vencer,
  // ao voltar ao primeiro plano e quando o app abre. Falha de rede mantém a sessão;
  // refresh recusado (401/403) encerra a sessão.
  // Uma renovação por vez: o refresh token é de uso único, e uma segunda chamada
  // com o mesmo token (montagem, intervalo e volta ao primeiro plano juntos)
  // receberia 401 e derrubaria a sessão.
  const renovando = useRef<Promise<void> | null>(null);
  const renovarSessao = useCallback((forcar = false): Promise<void> => {
    if (renovando.current) return renovando.current;
    const atual = getSession();
    if (!serverUrl || !atual?.refreshToken || (!forcar && !venceEm(atual))) return Promise.resolve();
    const refreshToken = atual.refreshToken;
    const tarefa = (async () => {
      try {
        const result = await api.refresh(serverUrl, refreshToken);
        setSessionState(saveSession(result.access_token, atual.user, atual.permissions, renovacaoDe(result)));
      } catch (err) {
        if (err instanceof ApiError && err.isAuthFailure) {
          clearSession();
          setSessionState(null);
          setStatus('logged-out');
        }
      } finally {
        renovando.current = null;
      }
    })();
    renovando.current = tarefa;
    return tarefa;
  }, [serverUrl]);

  // Pedido recusado por acesso vencido (fila enviada quando o sinal volta): o
  // http renova por aqui e repete, sem derrubar a sessão.
  useEffect(() => {
    definirRenovador(async (usado) => {
      const antes = getSession();
      if (antes && antes.token !== usado) return antes.token;
      if (!antes?.refreshToken) return null;
      await renovarSessao(true);
      const depois = getSession();
      if (!depois) return null;
      if (depois.token === usado) throw new ApiError('Sem internet para renovar o acesso.', 0);
      return depois.token;
    });
    return () => definirRenovador(null);
  }, [renovarSessao]);

  useEffect(() => {
    if (!session?.refreshToken) return undefined;
    void renovarSessao();
    const intervalo = window.setInterval(() => void renovarSessao(), 30_000);
    const onVisible = () => { if (document.visibilityState === 'visible') void renovarSessao(); };
    document.addEventListener('visibilitychange', onVisible);
    return () => {
      window.clearInterval(intervalo);
      document.removeEventListener('visibilitychange', onVisible);
    };
  }, [session?.refreshToken, renovarSessao]);

  const signIn = useCallback(
    async (email: string, password: string, codigo?: string) => {
      if (!serverUrl) throw new Error('Configure a URL do servidor.');
      setError(null);
      try {
        const result = await api.login(serverUrl, { email, password, codigo });
        const permissions = flattenPermissions(result);
        const conta = await api.conta(serverUrl, result.access_token);
        const next = saveSession(result.access_token, conta.usuario, permissions, renovacaoDe(result));
        setSessionState(next);
        setTwoFactor(false);
        setStatus('ready');
        // Cada perfil cai na sua área — a URL antiga do hash não pode manter
        // um técnico numa tela administrativa que ele não enxerga.
        navigate(homePathFor(detectArea(next, areaPreferida)));
      } catch (err) {
        if (err instanceof ApiError) {
          setTwoFactor(/duas etapas|codigo/i.test(err.message));
          setError(err.message);
        } else {
          setError('Não foi possível efetuar o login.');
        }
        throw err;
      }
    },
    [serverUrl, areaPreferida],
  );

  const signOut = useCallback(() => {
    clearSession();
    apagarCopias();
    setSessionState(null);
    setStatus(serverUrl ? 'logged-out' : 'no-server');
  }, [serverUrl]);

  const connect = useCallback(async (url: string) => {
    clearSession();
    apagarCopias();
    clearBrand();
    setSessionState(null);
    setBrandState(null);
    setServerUrl(url);
    const normalized = getServerUrl();
    setServer(normalized);
    setStatus(normalized ? 'logged-out' : 'no-server');
  }, []);

  const disconnect = useCallback(() => {
    clearSession();
    apagarCopias();
    clearServerUrl();
    clearBrand();
    setSessionState(null);
    setBrandState(null);
    setServer(null);
    setStatus('no-server');
  }, []);

  const can = useCallback((permission: string) => canPermission(session, permission), [session]);
  const area = useMemo(() => detectArea(session, areaPreferida), [session, areaPreferida]);
  const areas = useMemo(() => areasDisponiveis(session), [session]);
  const trocarArea = useCallback((nova: Area) => {
    setAreaPreferida(nova);
    setAreaPreferidaState(nova);
    navigate(homePathFor(nova));
  }, []);

  const value = useMemo<AppState>(
    () => ({
      status,
      serverUrl,
      session,
      area,
      areas,
      trocarArea,
      brand,
      error,
      twoFactor,
      signIn,
      signOut,
      connect,
      disconnect,
      can,
      refreshBrand,
      clearError: () => setError(null),
    }),
    [status, serverUrl, session, area, areas, trocarArea, brand, error, twoFactor, signIn, signOut, connect, disconnect, can, refreshBrand],
  );

  return <AppContext.Provider value={value}>{children}</AppContext.Provider>;
}

export function useApp(): AppState {
  const ctx = useContext(AppContext);
  if (!ctx) throw new Error('useApp deve ser usado dentro de <AppProvider>');
  return ctx;
}

/**
 * Hook para telas que exigem servidor + sessão.
 * `handle` é estável entre renders: as telas o usam em useCallback/useEffect, e
 * uma identidade nova a cada render disparava o efeito em loop (fetch infinito).
 */
export function useApi() {
  const { serverUrl, session, signOut } = useApp();
  const baseUrl = serverUrl ?? '';
  const token = session?.token ?? '';

  const handle = useCallback(
    async <T,>(fn: () => Promise<T>): Promise<T> => {
      try {
        return await fn();
      } catch (err) {
        if (err instanceof ApiError && err.isAuthFailure) signOut();
        throw err;
      }
    },
    [signOut],
  );

  if (!serverUrl || !session) throw new Error('Sessão indisponível');

  return { baseUrl, token, session, handle };
}
