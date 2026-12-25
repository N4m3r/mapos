/**
 * No app instalado: confirma que a versão atual abriu (senão o plugin volta à
 * anterior), procura versão nova no servidor e avisa. A troca acontece ao abrir
 * o app de novo, antes de qualquer digitação, ou no botão "Atualizar agora".
 */

import { useEffect, useState } from 'react';
import { CapacitorUpdater } from '@capgo/capacitor-updater';
import { isNativeApp } from '../lib/config';
import { useApp } from '../lib/store';
import { verificarAtualizacao, type Atualizador, type Resultado } from '../lib/atualizacao';
import { Alert, Button } from './ui';

const INTERVALO_MS = 6 * 60 * 60 * 1000;
const CHAVE_PENDENTE = 'mapos.atualizacao';
const plugin = CapacitorUpdater as unknown as Atualizador;

async function buscarJson(url: string): Promise<unknown> {
  const r = await fetch(url, { cache: 'no-store' });
  return r.ok ? r.json() : null;
}

/** Chamado uma vez, antes de desenhar as telas. */
export async function aplicarAoAbrir(): Promise<void> {
  if (!isNativeApp()) return;
  await plugin.notifyAppReady().catch(() => undefined);
  const id = localStorage.getItem(CHAVE_PENDENTE);
  if (!id) return;
  // Apaga antes de trocar: se o pacote falhar, não entra em laço.
  localStorage.removeItem(CHAVE_PENDENTE);
  await plugin.set({ id }).catch(() => undefined);
}

export function Atualizacao() {
  const { serverUrl } = useApp();
  const [resultado, setResultado] = useState<Resultado>({ tipo: 'nada' });

  useEffect(() => {
    if (!isNativeApp() || !serverUrl) return;
    let ativo = true;
    const verificar = () =>
      verificarAtualizacao(plugin, serverUrl, __APP_VERSION__, buscarJson)
        .then((r) => {
          if (!ativo) return;
          if (r.tipo === 'pronta') localStorage.setItem(CHAVE_PENDENTE, r.pacote.id);
          setResultado(r);
        })
        .catch(() => undefined); // sem internet ou servidor sem pacote: tenta depois
    void verificar();
    const timer = setInterval(verificar, INTERVALO_MS);
    return () => {
      ativo = false;
      clearInterval(timer);
    };
  }, [serverUrl]);

  if (resultado.tipo === 'apk') {
    return <Alert kind="info">Há uma versão nova ({resultado.versao}) que precisa de um APK novo. Peça o instalador ao administrador.</Alert>;
  }
  if (resultado.tipo !== 'pronta') return null;
  const { pacote } = resultado;

  return (
    <Alert kind="info">
      Versão {pacote.version} pronta. Ela entra na próxima abertura do app.
      <Button
        onClick={() => {
          localStorage.removeItem(CHAVE_PENDENTE);
          void plugin.set({ id: pacote.id });
        }}
      >
        Atualizar agora
      </Button>
    </Alert>
  );
}
