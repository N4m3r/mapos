/** Hooks compartilhados pelas telas do técnico e do colaborador. */

import { useCallback, useEffect, useState } from 'react';
import { useApi } from './store';
import { useImageUrl } from '../components/Fotos';

/** Último resultado das telas de consulta, só em memória (some ao fechar o app). */
const ultimos = new Map<string, unknown>();

export function esquecerTelas(): void {
  ultimos.clear();
}

/**
 * Carrega um recurso da API com estado de carregando/erro e recarga manual.
 *
 * Com `lembrar`, a tela mostra na hora o último resultado e atualiza por trás.
 * Use só em telas de consulta: nunca onde o dado decide uma gravação (ponto,
 * formulários), porque o que aparece primeiro pode estar velho.
 */
export function useCarga<T>(fn: (baseUrl: string, token: string) => Promise<T>, deps: unknown[] = [], lembrar?: string) {
  const { baseUrl, token, handle } = useApi();
  // O token entra na chave: outro usuário nunca vê o que este carregou.
  const chave = lembrar ? JSON.stringify([baseUrl, token, lembrar, deps]) : null;
  const guardado = () => (chave ? ((ultimos.get(chave) as T | undefined) ?? null) : null);
  const [data, setData] = useState<T | null>(guardado);
  const [loading, setLoading] = useState(() => guardado() === null);
  const [error, setError] = useState<string | null>(null);
  const [tick, setTick] = useState(0);

  useEffect(() => {
    let cancelado = false;
    const antes = guardado();
    if (antes !== null) setData(antes);
    setLoading(antes === null);
    setError(null);
    handle(() => fn(baseUrl, token))
      .then((result) => {
        if (chave) ultimos.set(chave, result);
        if (!cancelado) setData(result);
      })
      .catch((err: Error) => {
        if (!cancelado) setError(err.message);
      })
      .finally(() => {
        if (!cancelado) setLoading(false);
      });
    return () => {
      cancelado = true;
    };
    // fn é recriada a cada render pelas telas; as dependências reais vêm em deps.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [baseUrl, token, handle, tick, ...deps]);

  const recarregar = useCallback(() => setTick((t) => t + 1), []);

  return { data, loading, error, setData, recarregar };
}

/** Foto de perfil vinda de um endpoint autenticado (ex.: tecnico/perfil/foto). */
export function useFotoPerfil(path: string | null | undefined) {
  const { baseUrl, token } = useApi();
  return useImageUrl(baseUrl, token, path);
}

/** Relógio de 1 em 1 segundo (tela do ponto). */
export function useRelogio(): Date {
  const [agora, setAgora] = useState(() => new Date());
  useEffect(() => {
    const timer = window.setInterval(() => setAgora(new Date()), 1000);
    return () => window.clearInterval(timer);
  }, []);
  return agora;
}
