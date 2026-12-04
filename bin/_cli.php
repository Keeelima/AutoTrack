<?php
declare(strict_types=1);
/** Funções de apoio das ferramentas de linha de comando (bin/). Não é acessível pela web. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function cli_fail(string $msg): never { fwrite(STDERR, "Erro: $msg\n"); exit(1); }

function cli_ask(string $label): string
{
    fwrite(STDOUT, $label);
    $line = fgets(STDIN);
    return $line === false ? '' : rtrim($line, "\r\n");
}

/** Lê senha sem mostrar na tela (PowerShell no Windows, stty no Linux/macOS). */
function cli_ask_hidden(string $label): string
{
    fwrite(STDOUT, $label);
    if (!stream_isatty(STDIN)) {
        $line = fgets(STDIN);
        return $line === false ? '' : rtrim($line, "\r\n");
    }
    if (DIRECTORY_SEPARATOR === '\\') {
        $cmd = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString; '
             . '$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($p); '
             . '[Runtime.InteropServices.Marshal]::PtrToStringAuto($b)"';
        $out = shell_exec($cmd);
        if ($out === null || $out === false) { cli_fail('Não foi possível ler a senha de forma oculta (PowerShell indisponível).'); }
        fwrite(STDOUT, "\n");
        return rtrim($out, "\r\n");
    }
    shell_exec('stty -echo');
    $line = fgets(STDIN);
    shell_exec('stty echo');
    fwrite(STDOUT, "\n");
    return $line === false ? '' : rtrim($line, "\r\n");
}

/** Pede e valida a senha duas vezes; devolve a senha ou encerra com erro. */
function cli_new_password(string $email): string
{
    $p1 = cli_ask_hidden('Senha (mín. 12 caracteres): ');
    $p2 = cli_ask_hidden('Repita a senha: ');
    if (!hash_equals($p1, $p2))                  { cli_fail('As senhas não conferem.'); }
    if (mb_strlen($p1) < 12)                     { cli_fail('A senha precisa ter pelo menos 12 caracteres.'); }
    if (strlen($p1) > 72)                        { cli_fail('A senha pode ter no máximo 72 bytes (limite do bcrypt).'); }
    if (mb_strtolower($p1) === $email || preg_match('/^(.)\1+$/u', $p1)) { cli_fail('Escolha uma senha menos previsível.'); }
    return $p1;
}

/** Lê opções --chave=valor de qualquer posição (getopt() para no primeiro argumento sem "--"). */
function cli_opts(array $argv): array
{
    $o = [];
    foreach (array_slice($argv, 1) as $a) {
        if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) {
            $o[$m[1]] = $m[2] ?? '';
        }
    }
    return $o;
}
