<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tela Minha Conta (views/mapos/minhaConta.php) e a validacao da troca de senha.
 */
class MinhaContaTest extends TestCase
{
    public static function senhas(): array
    {
        return [
            'vazia' => ['', '', 'Informe a nova senha.'],
            'curta' => ['abc12', 'abc12', 'A nova senha precisa ter pelo menos 6 caracteres.'],
            'curta com acento conta caracteres' => ['ação1', 'ação1', 'A nova senha precisa ter pelo menos 6 caracteres.'],
            'confirmacao diferente' => ['segura123', 'segura124', 'A confirmação não é igual à nova senha.'],
            'confirmacao ausente' => ['segura123', null, 'A confirmação não é igual à nova senha.'],
            'ok com 6' => ['abc123', 'abc123', null],
            'ok longa' => ['Uma frase-Senha 2026!', 'Uma frase-Senha 2026!', null],
        ];
    }

    #[DataProvider('senhas')]
    public function testSenhaNovaErro(string $nova, ?string $confirmacao, ?string $esperado): void
    {
        $this->assertSame($esperado, senha_nova_erro($nova, $confirmacao));
    }

    public function testControllerValidaNoServidorEMostraAcessos(): void
    {
        $fonte = file_get_contents(APPPATH . 'controllers/Mapos.php');
        $this->assertStringContainsString("log_info('Alterou a própria senha.')", $fonte);
        $this->assertStringContainsString("'Efetuou login no sistema'", $fonte);
    }
}
