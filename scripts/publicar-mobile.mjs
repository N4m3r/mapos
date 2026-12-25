/**
 * Publica o build do MAPOS Mobile dentro do webroot da instalação, em /mobile/.
 *
 * Servido da mesma origem, o app fala com a API sem CORS e já detecta a URL
 * do sistema sozinho — não é preciso configurar nada no servidor.
 *
 * Uso: node scripts/publicar-mobile.mjs [--destino <caminho>]
 *   padrão: <raiz do MAPOS>/mobile-app
 */

import { cpSync, existsSync, mkdirSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createHash } from 'node:crypto';
import { crc32, deflateRawSync } from 'node:zlib';

const here = dirname(fileURLToPath(import.meta.url));
const root = dirname(here);
const dist = join(root, 'mobile', 'dist');

const flagIndex = process.argv.indexOf('--destino');
const destino = resolve(flagIndex > -1 ? process.argv[flagIndex + 1] : join(root, 'mobile-app'));

if (!existsSync(join(dist, 'index.html'))) {
  console.error(`Build não encontrado em ${dist}\nRode antes: npm --prefix mobile run build`);
  process.exit(1);
}

rmSync(destino, { recursive: true, force: true });
mkdirSync(destino, { recursive: true });
cpSync(dist, destino, { recursive: true });

// .htaccess: impede o CodeIgniter de reescrever as rotas do app e libera o shell.
writeFileSync(
  join(destino, '.htaccess'),
  `# MAPOS Mobile (app estático) — gerado por scripts/publicar-mobile.mjs
<IfModule mod_rewrite.c>
    RewriteEngine Off
</IfModule>

<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType application/javascript "access plus 1 year"
    ExpiresByType text/css "access plus 1 year"
    ExpiresByType image/svg+xml "access plus 30 days"
</IfModule>

AddType application/manifest+json .webmanifest

<IfModule mod_headers.c>
    <Files "versao.json">
        Header set Cache-Control "no-store"
    </Files>
</IfModule>
`,
  'utf8',
);

// Pacote que o app instalado baixa (mobile/src/lib/atualizacao.ts).
const { version, mapos } = JSON.parse(readFileSync(join(root, 'mobile', 'package.json'), 'utf8'));
const arquivo = `app-${version}.zip`;
const zip = criarZip(dist);
mkdirSync(join(destino, 'atualizacao'), { recursive: true });
writeFileSync(join(destino, 'atualizacao', arquivo), zip);
writeFileSync(
  join(destino, 'atualizacao', 'versao.json'),
  `${JSON.stringify({ versao: version, apkMinimo: mapos.apkMinimo, arquivo, checksum: createHash('sha256').update(zip).digest('hex') }, null, 2)}\n`,
);

console.log(`MAPOS Mobile ${version} publicado em: ${destino}`);
console.log('Acesse: <url da sua instalação>/mobile-app/');

/** Zip simples (deflate) do conteúdo da pasta, com index.html na raiz. */
function criarZip(pasta) {
  const partes = [];
  const indice = [];
  let posicao = 0;
  const arquivos = readdirSync(pasta, { recursive: true, withFileTypes: true })
    .filter((e) => e.isFile())
    .map((e) => join(e.parentPath, e.name))
    .sort();

  for (const caminho of arquivos) {
    const nome = Buffer.from(caminho.slice(pasta.length + 1).replaceAll('\\', '/'), 'utf8');
    const dados = readFileSync(caminho);
    const comprimido = deflateRawSync(dados);
    const comum = Buffer.alloc(26);
    comum.writeUInt16LE(20, 0); // versão mínima
    comum.writeUInt16LE(0x0800, 2); // nomes em UTF-8
    comum.writeUInt16LE(8, 4); // deflate
    comum.writeUInt32LE(0x00210000, 6); // data fixa (1980-01-01): o zip só muda se o conteúdo mudar
    comum.writeUInt32LE(crc32(dados), 10);
    comum.writeUInt32LE(comprimido.length, 14);
    comum.writeUInt32LE(dados.length, 18);
    comum.writeUInt16LE(nome.length, 22);
    const local = Buffer.concat([Buffer.from('PK\x03\x04', 'latin1'), comum, nome, comprimido]);
    const central = Buffer.alloc(46);
    central.write('PK\x01\x02', 0, 'latin1');
    central.writeUInt16LE(20, 4);
    comum.copy(central, 6);
    central.writeUInt32LE(posicao, 42);
    indice.push(Buffer.concat([central, nome]));
    partes.push(local);
    posicao += local.length;
  }

  const diretorio = Buffer.concat(indice);
  const fim = Buffer.alloc(22);
  fim.write('PK\x05\x06', 0, 'latin1');
  fim.writeUInt16LE(arquivos.length, 8);
  fim.writeUInt16LE(arquivos.length, 10);
  fim.writeUInt32LE(diretorio.length, 12);
  fim.writeUInt32LE(posicao, 16);

  return Buffer.concat([...partes, diretorio, fim]);
}
