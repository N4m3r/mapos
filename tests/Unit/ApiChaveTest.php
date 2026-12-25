<?php

require_once APPPATH . 'helpers/api_chave_helper.php';
require_once APPPATH . 'models/Api_chaves_model.php';

/** Chaves de API (MCP): o que cada nível alcança, e revogação. */
final class ApiChaveTest extends MaposTestCase
{
    private Api_chaves_model $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE api_chaves (id INTEGER PRIMARY KEY AUTOINCREMENT, usuarios_id INTEGER, nome TEXT, hash TEXT UNIQUE, prefixo TEXT, escopo TEXT, criada_em TEXT, ultimo_uso_em TEXT, revogada_em TEXT)');
        $this->model = $this->makeInstance(Api_chaves_model::class);
        $this->model->db = $this->db;
    }

    public function testSoOHashEGravado(): void
    {
        $chave = $this->model->criar(4, 'pc', 'leitura');
        $linha = $this->db->get('api_chaves')->row();

        $this->assertTrue(apiChaveFormato($chave));
        $this->assertSame(hash('sha256', $chave), $linha->hash);
        $this->assertStringNotContainsString($chave, implode('|', array_map('strval', (array) $linha)));
        $this->assertSame('4', (string) $this->model->autenticar($chave)->usuarios_id);
    }

    public function testChaveErradaOuRevogadaNaoEntra(): void
    {
        $chave = $this->model->criar(4, 'pc', 'exclusao');

        $this->assertNull($this->model->autenticar(apiChaveGerar()));
        $this->assertNull($this->model->autenticar('mapos_curta'));
        $this->assertFalse($this->model->revogar(1, 9), 'Outro usuário não revoga a chave.');
        $this->assertNotNull($this->model->autenticar($chave));
        $this->assertTrue($this->model->revogar(1, 4));
        $this->assertNull($this->model->autenticar($chave));
    }

    public function testNiveis(): void
    {
        foreach (['os', 'clientes', 'produtos', 'servicos', 'conta'] as $recurso) {
            $this->assertTrue(apiChavePermite('leitura', 'GET', $recurso), $recurso);
        }
        foreach (['post', 'put', 'delete'] as $metodo) {
            $this->assertFalse(apiChavePermite('leitura', $metodo, 'os'), $metodo);
        }
        $this->assertTrue(apiChavePermite('alteracao', 'post', 'os'));
        $this->assertFalse(apiChavePermite('alteracao', 'delete', 'os'));
        $this->assertTrue(apiChavePermite('exclusao', 'delete', 'os'));
    }

    public function testNenhumNivelAlcancaUsuariosContaOuTecnico(): void
    {
        foreach (['usuarios', 'tecnico', 'emitente', 'audit', 'OsController', 'UsuariosController', ''] as $recurso) {
            foreach (['get', 'post', 'put', 'delete'] as $metodo) {
                $this->assertFalse(apiChavePermite('exclusao', $metodo, $recurso), "{$metodo} {$recurso}");
            }
        }
        $this->assertFalse(apiChavePermite('exclusao', 'put', 'conta'));
        $this->assertFalse(apiChavePermite('exclusao', 'post', 'clientes'));
        $this->assertFalse(apiChavePermite('inventado', 'get', 'os'));
    }
}
