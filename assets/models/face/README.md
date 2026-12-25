# Modelos de reconhecimento facial (face-api.js)

O reconhecimento facial do ponto roda **no navegador** com o `@vladmandic/face-api`.
Não há download de CDN (a CSP não permite): a biblioteca e os três modelos usados
vêm em `assets/vendor/face-api/` (gerado por `npm run build:vendor`, versão fixa
no `package.json`).

Esta pasta é opcional: arquivos `*_model.bin` e `*_model-weights_manifest.json`
colocados aqui têm prioridade sobre os do vendor. Sem facial, o ponto continua
com selfie + GPS; para exigir, ligue `rh_face_obrigatorio` em Configurações e
ajuste `rh_face_score_minimo` (padrão 0.55).
