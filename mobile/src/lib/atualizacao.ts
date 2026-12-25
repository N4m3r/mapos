/**
 * Atualização do app pelo próprio servidor (sem loja e sem reinstalar o APK).
 *
 * O pacote do Map-OS publica em /mobile-app/atualizacao/ um versao.json e o zip
 * das telas. O app baixa em segundo plano e só troca na próxima abertura (ou
 * quando a pessoa pede): trocar ao ir para segundo plano apagaria o formulário
 * de quem só abriu a câmera. Sem imports: a lógica é testada direto no Node.
 */

export interface Manifesto {
  versao: string;
  apkMinimo: string;
  arquivo: string;
  checksum: string;
}

export interface Pacote {
  id: string;
  version: string;
}

/** O que usamos do plugin @capgo/capacitor-updater. */
export interface Atualizador {
  notifyAppReady(): Promise<unknown>;
  current(): Promise<{ bundle: Pacote & { status?: string }; native: string }>;
  list(): Promise<{ bundles: (Pacote & { status?: string })[] }>;
  download(opcoes: { url: string; version: string; checksum: string }): Promise<Pacote>;
  set(pacote: { id: string }): Promise<void>;
}

export type Decisao =
  | { tipo: 'nada' }
  | { tipo: 'apk'; versao: string }
  | { tipo: 'baixar'; versao: string; url: string; checksum: string };

const VERSAO = /^\d+\.\d+\.\d+$/;

export function compararVersoes(a: string, b: string): number {
  const x = a.split('.').map(Number);
  const y = b.split('.').map(Number);
  for (let i = 0; i < 3; i++) {
    const d = (x[i] || 0) - (y[i] || 0);
    if (d !== 0) return Math.sign(d);
  }
  return 0;
}

/** Só https (ou localhost): o pacote vira código dentro do app. */
export function servidorSeguro(url: string): boolean {
  return /^https:\/\//i.test(url) || /^http:\/\/(localhost|127\.0\.0\.1)(:\d+)?(\/|$)/i.test(url);
}

export function avaliarManifesto(manifesto: unknown, servidor: string, versaoAtual: string, versaoApk: string): Decisao {
  const m = manifesto as Partial<Manifesto> | null;
  if (
    !m || !servidorSeguro(servidor) ||
    typeof m.versao !== 'string' || !VERSAO.test(m.versao) ||
    typeof m.apkMinimo !== 'string' || !VERSAO.test(m.apkMinimo) ||
    typeof m.checksum !== 'string' || !/^[0-9a-f]{64}$/.test(m.checksum) ||
    // Nome simples: o zip sai sempre da pasta de atualização do próprio servidor.
    typeof m.arquivo !== 'string' || !/^[A-Za-z0-9._-]+\.zip$/.test(m.arquivo)
  ) {
    return { tipo: 'nada' };
  }
  if (compararVersoes(m.versao, versaoAtual) <= 0) return { tipo: 'nada' };
  if (compararVersoes(m.apkMinimo, versaoApk) > 0) return { tipo: 'apk', versao: m.versao };

  return { tipo: 'baixar', versao: m.versao, url: `${servidor.replace(/\/+$/, '')}/mobile-app/atualizacao/${m.arquivo}`, checksum: m.checksum };
}

export type Resultado = { tipo: 'nada' } | { tipo: 'apk'; versao: string } | { tipo: 'pronta'; pacote: Pacote };

export async function verificarAtualizacao(
  plugin: Atualizador,
  servidor: string,
  versaoAtual: string,
  buscar: (url: string) => Promise<unknown>,
): Promise<Resultado> {
  const manifesto = await buscar(`${servidor.replace(/\/+$/, '')}/mobile-app/atualizacao/versao.json?t=${Date.now()}`);
  const { native } = await plugin.current();
  const decisao = avaliarManifesto(manifesto, servidor, versaoAtual, native);
  if (decisao.tipo !== 'baixar') return decisao;

  // Já baixado antes (app fechado sem aplicar): não baixa de novo.
  const { bundles } = await plugin.list();
  const baixado = bundles.find((b) => b.version === decisao.versao && b.status !== 'error');
  const pacote = baixado ?? (await plugin.download({ url: decisao.url, version: decisao.versao, checksum: decisao.checksum }));

  return { tipo: 'pronta', pacote };
}
