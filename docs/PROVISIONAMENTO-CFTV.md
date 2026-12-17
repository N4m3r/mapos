# Provisionamento de câmeras pelo QR do serial (ADR-016)

O técnico lê o QR da etiqueta da câmera Hikvision **nova (de fábrica)** e o MapOS, sozinho:

1. **Localiza** a câmera no IP de fábrica (`192.168.1.64`, ou o IP mapeado no MikroTik)
2. **Ativa** com a senha padrão do projeto (desafio RSA + AES do ISAPI)
3. **Confere o serial** lido no equipamento com o do QR (para se a câmera ligada for outra)
4. **Define o IP**: o planejado no ponto, se estiver livre, ou o próximo livre da regra de faixas → reinicia
5. **Aguarda** a câmera responder no IP novo
6. **Adiciona no gravador** escolhido (o canal planejado no ponto, ou o menor canal livre)
7. **Confirma o canal online** e grava no ponto: série, modelo, IP e canal

## Arquitetura

```
Celular do técnico ──HTTPS──> Servidor MapOS ──VPN (OpenVPN/L2TP)──> MikroTik da obra ──> VLAN de CFTV
                                   │                                     (só roteia)        ├─ câmera nova 192.168.1.64
                                   └─ ISAPI (HTTP + Digest) ────────────────────────────────┼─ câmeras 10.x.y.3–239
                                                                                            └─ NVR 10.x.y.240–249
```

- O **servidor do MapOS** fala com os equipamentos (precisa estar na VPN e ter rota para a rede de CFTV).
- O **MikroTik só roteia**. A configuração dele é manual (abaixo); o MapOS não altera o MikroTik.
- Cada chamada do celular executa **uma etapa** (≤ ~25 s). As esperas (reinício e canal online) viram
  várias chamadas, e o estado fica salvo em `obra_provisionamentos`: se o celular perder o sinal, ao
  voltar continua de onde parou.

### Regra de faixas (padrão JJ)

| Hosts (último octeto) | Uso |
|---|---|
| 3–100 e 129–239 | câmeras (faixa padrão, editável por projeto) |
| 101–128 | Torre de Controle (reservada: fica fora da faixa padrão) |
| 240–249 | NVRs/DVRs (nunca usados para câmera) |
| .254 / gateway | sempre bloqueados |
| "Reservados" | lista extra por projeto (ex.: `243`) |

Antes de usar um IP, o servidor testa se há alguém nele (TCP 80). Só redes **/24**.

## Configuração no MikroTik (manual, uma vez por obra)

```routeros
# 1) Na VLAN de CFTV: endereço na faixa de fábrica Hikvision, para alcançar a câmera nova
#    sem tirá-la da VLAN (depois de trocar o IP ela já está na rede certa).
/ip address add address=192.168.1.1/24 interface=<vlan-cftv> comment="MapOS provisionamento"

# 2) As respostas da câmera de fábrica precisam voltar pelo MikroTik:
/ip firewall nat add chain=srcnat src-address=<rede-VPN-do-MapOS> dst-address=192.168.1.0/24 \
    action=masquerade comment="MapOS provisionamento"

# 3) Só se o MapOS atende VÁRIAS obras pela mesma VPN (192.168.1.0/24 colide entre elas):
#    publique a faixa de fábrica com um endereço único da obra e use-o em "IP da câmera nova".
/ip firewall nat add chain=dstnat dst-address=10.250.<N>.0/24 action=netmap \
    to-addresses=192.168.1.0/24 comment="MapOS provisionamento obra N"
```

A VPN precisa entregar ao servidor a rota para a rede de CFTV (e para `10.250.<N>.0/24`, se usar o item 3).
Se as redes de CFTV de obras diferentes também colidirem, aplique o mesmo `netmap` para a rede de CFTV.

## No MapOS

0. **Ligar a função**: Configurações do sistema → "Configurar câmera pelo QR (CFTV)" → Ativar.
   Vem **desativada**: enquanto estiver assim, a seção não aparece no projeto, o botão não aparece para o
   técnico e as rotas `provisionamento/*` respondem "desativada".
1. **Migração**: `php index.php tools migrate` (cria `obra_rede_cftv`, `obra_nvr_acesso`,
   `obra_provisionamentos` e a permissão `eProvisionarCftv`, marcada para quem tem Área do Técnico ou edita projetos).
2. **Projeto → aba Pontos → "Rede de CFTV e configuração automática de câmeras"** (escritório, `eObras`):
   rede /24, gateway, faixas, reservados, IP da câmera nova, usuário e **senha das câmeras**
   (8–16 caracteres, ao menos 2 tipos, sem "admin").
3. Cadastre o gravador como **ponto tipo NVR / DVR com o IP**. Na mesma seção, informe usuário, senha e porta e use **Testar**.
4. **Técnico → Projeto → "Configurar câmera pelo QR"**: escolhe o ponto da câmera e o gravador, lê o QR
   (ou digita o serial) e toca em **Configurar câmera**.

Regras de segurança:
- Senhas cifradas com AES-256 (`APP_ENCRYPTION_KEY`) e nunca devolvidas para a tela.
- O servidor só faz requisições para **IPs privados** (RFC 1918).
- **Uma câmera nova por vez por projeto** (todas nascem no mesmo IP).
- Um serial já cadastrado em outro ponto é recusado.

## Validação em bancada (ANTES de usar em obra)

O fluxo foi testado de ponta a ponta contra um **simulador ISAPI** (`tests/simuladores/hikvision_sim.php`)
e com o MapOS rodando de verdade (MariaDB + navegador). Ainda **não foi testado em equipamento físico**.
Confira com uma câmera e um NVR reais da JJ:

| # | Ponto a confirmar | Onde ajustar |
|---|---|---|
| 1 | Ativação aceita (`PUT /ISAPI/System/activate` → statusCode 1). Há 2 codificações da senha; o sistema tenta as duas. Compare com o `IsapiActivator` do HikNetReorg, que já foi comprovado em bancada. | `HikvisionAtivacao.php` |
| 2 | Câmera de fábrica responde `403` em `/ISAPI/System/deviceInfo` | `Provisionador::etapaLocalizar` |
| 3 | Troca de IP devolve statusCode 7 e o reinício aplica o IP | `Provisionador::etapaIp` |
| 4 | `POST /ISAPI/ContentMgmt/InputProxy/channels` com `<id>` cria o canal nesse número | `CftvRegras::xmlCanal` |
| 5 | `channels/status` marca `online=true` | `CftvRegras::canalOnline` |
| 6 | O conteúdo do QR da etiqueta do modelo usado sai com o serial | `CftvRegras::extrairSerial` |

Limitações conhecidas:
- Só Hikvision (ISAPI); câmeras Intelbras/Dahua precisariam de outro driver.
- DVRs Turbo HD não aceitam troca de IP por ISAPI.
- Câmeras que vêm com **DHCP ligado** de fábrica não estarão em `.64`.
- A câmera precisa responder em HTTP na porta 80.

## Testes

```bash
php application/vendor/bin/phpunit --filter CftvProvisionamentoTest
```

Os testes cobrem as regras puras (faixas, serial, XML), a criptografia de ativação (ida e volta) e o fluxo
completo contra o simulador: câmera certa, câmera errada, IP ocupado e senha errada do NVR.
