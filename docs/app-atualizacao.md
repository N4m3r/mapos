# Atualização do app pelo servidor

A partir da versão 1.5.0, o app instalado baixa as telas novas do próprio servidor. Não precisa reinstalar o APK.

## Como publicar

- **Pelo painel (Configurações → Atualizações):** o pacote da release já traz o app em `mobile-app/`.
- **Manualmente:** `npm --prefix mobile ci && npm --prefix mobile run build && node scripts/publicar-mobile.mjs`, e envie a pasta `mobile-app/` para a raiz da instalação.

Para uma versão nova, aumente `version` em `mobile/package.json` antes de compilar: o app só baixa versão maior que a dele.

## No aparelho

O app procura a versão nova ao abrir e a cada 6 horas, baixa em segundo plano e a aplica **na próxima abertura** (ou no botão "Atualizar agora"). Se a versão nova não abrir, o app volta sozinho à anterior. Os dados e a fila offline continuam no aparelho. O servidor precisa usar https.

## Quando ainda é preciso um APK novo

Mudança nativa (plugin, permissão, ícone) exige APK novo. Nesse caso, aumente `mapos.apkMinimo` em `mobile/package.json`, `versionCode` e `versionName` em `mobile/android/app/build.gradle`: quem estiver com o APK antigo vê o aviso para instalar o novo.

A primeira instalação da 1.5.0 é por APK, para quem tem a 1.4.0.
