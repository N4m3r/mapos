<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Senha temporaria do primeiro acesso.
 *
 * O administrador cria a conta (ou redefine a senha) marcando "pedir troca no
 * primeiro acesso". O sistema gera a senha, mostra uma unica vez na tela e
 * grava so o hash com usuarios.senha_temporaria = 1 e a validade em
 * usuarios.senha_temporaria_expira. No login a pessoa e levada a criar a
 * propria senha antes de entrar; vencido o prazo, a senha temporaria deixa de
 * valer e o administrador gera outra.
 *
 * Metodos estaticos e puros: nao dependem do banco nem do CodeIgniter.
 */
class Senha_temporaria
{
    /** Validade da senha temporaria. */
    const VALIDADE_HORAS = 72;

    /** Sem 0/O, 1/l/I: a senha e ditada ou copiada a mao. */
    const MAIUSCULAS = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    const MINUSCULAS = 'abcdefghijkmnopqrstuvwxyz';
    const DIGITOS = '23456789';
    const SIMBOLOS = '@#$%*!?';

    /**
     * Senha aleatoria de $tamanho caracteres com ao menos uma maiuscula,
     * uma minuscula, um digito e um simbolo (nivel "Forte" em senha_forca()).
     */
    public static function gerar($tamanho = 12)
    {
        $tamanho = max(8, (int) $tamanho);
        $grupos = [self::MAIUSCULAS, self::MINUSCULAS, self::DIGITOS, self::SIMBOLOS];
        $todos = implode('', $grupos);

        $letras = [];
        foreach ($grupos as $grupo) {
            $letras[] = $grupo[random_int(0, strlen($grupo) - 1)];
        }
        while (count($letras) < $tamanho) {
            $letras[] = $todos[random_int(0, strlen($todos) - 1)];
        }

        // Embaralha com random_int (shuffle() nao e criptograficamente seguro)
        for ($i = count($letras) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$letras[$i], $letras[$j]] = [$letras[$j], $letras[$i]];
        }

        return implode('', $letras);
    }

    /** Data e hora (Y-m-d H:i:s) em que a senha temporaria criada em $agora deixa de valer. */
    public static function expiraEm($agora = null)
    {
        $agora = $agora === null ? time() : (int) $agora;

        return date('Y-m-d H:i:s', $agora + self::VALIDADE_HORAS * 3600);
    }

    /**
     * A conta esta com senha temporaria?
     *
     * @param object|array $usuario linha de usuarios
     */
    public static function ativa($usuario)
    {
        $usuario = (object) $usuario;

        return ! empty($usuario->senha_temporaria);
    }

    /**
     * A senha temporaria ja venceu? Sem data de validade nao vence.
     *
     * @param object|array $usuario linha de usuarios
     */
    public static function vencida($usuario, $agora = null)
    {
        $usuario = (object) $usuario;
        if (! self::ativa($usuario)) {
            return false;
        }
        $expira = trim((string) ($usuario->senha_temporaria_expira ?? ''));
        if ($expira === '' || strpos($expira, '0000-00-00') === 0) {
            return false;
        }
        $limite = strtotime($expira);
        if ($limite === false) {
            return false;
        }

        return $limite < ($agora === null ? time() : (int) $agora);
    }

    /**
     * Erro da nova senha escolhida no primeiro acesso, ou null quando esta ok.
     * Alem das regras de Minha Conta, nao aceita repetir a senha temporaria.
     */
    public static function erroNovaSenha($nova, $confirmacao, $hashTemporaria)
    {
        $nova = (string) $nova;
        if ($nova === '') {
            return 'Informe a nova senha.';
        }
        if (mb_strlen($nova) < 6) {
            return 'A nova senha precisa ter pelo menos 6 caracteres.';
        }
        if ($nova !== (string) $confirmacao) {
            return 'A confirmação não é igual à nova senha.';
        }
        if ($hashTemporaria && password_verify($nova, (string) $hashTemporaria)) {
            return 'Escolha uma senha diferente da senha temporária.';
        }

        return null;
    }
}
