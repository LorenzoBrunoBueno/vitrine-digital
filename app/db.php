<?php
/**
 * Conexão única com o MySQL via PDO.
 * - utf8mb4 para acentos e emojis
 * - prepared statements reais (EMULATE_PREPARES = false) contra SQL injection
 * - erros viram exceções, tratadas pelo handler do bootstrap (RNF13)
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db.host'),
            (int) config('db.porta', 3306),
            config('db.nome')
        );
        $pdo = new PDO($dsn, config('db.usuario'), config('db.senha'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** Executa uma consulta preparada e devolve o statement. */
function consulta(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function buscar_todos(string $sql, array $params = []): array
{
    return consulta($sql, $params)->fetchAll();
}

function buscar_um(string $sql, array $params = []): ?array
{
    $linha = consulta($sql, $params)->fetch();
    return $linha === false ? null : $linha;
}

function buscar_valor(string $sql, array $params = []): mixed
{
    $valor = consulta($sql, $params)->fetchColumn();
    return $valor === false ? null : $valor;
}

/** Executa $fn dentro de uma transação; desfaz tudo se algo falhar. */
function transacao(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $resultado = $fn($pdo);
        $pdo->commit();
        return $resultado;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** true se a exceção for violação de chave estrangeira (registro em uso). */
function erro_registro_em_uso(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1451;
}

/** true se a exceção for violação de chave única (registro duplicado). */
function erro_duplicado(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}
