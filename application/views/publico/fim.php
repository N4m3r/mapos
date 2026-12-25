<?php
/**
 * Fechamento das páginas públicas (ver publico/inicio.php): contato da
 * empresa e o crédito do sistema.
 *
 * @var array{titulo: string, emitente?: object|null, largura?: string} $publico
 */
$emitente = $publico['emitente'] ?? null;
$contato = array_values(array_filter([
    trim((string) ($emitente->nome ?? '')),
    trim((string) ($emitente->telefone ?? '')),
    trim((string) ($emitente->email ?? '')),
]));
?>
        </main>

        <footer class="px-4 pt-4 text-center text-caption text-muted">
        <?php if ($contato !== []) { ?>
            <p><?= e(implode(' · ', $contato)) ?></p>
        <?php } ?>
        <p><?= e((string) ($this->config->item('app_name') ?: 'Map-OS')) ?></p>
        </footer>
    </div>
</body>
</html>
