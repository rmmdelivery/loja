<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

class SeedFromBackupCommand extends Command
{
    protected $signature = 'db:seed-from-backup
                            {--file=backup.sql : Caminho do arquivo SQL}
                            {--connection= : Conexao alvo (default: database.default)}
                            {--tables= : Lista separada por virgula de tabelas para importar}
                            {--exclude= : Lista separada por virgula de tabelas para ignorar}
                            {--truncate : Faz TRUNCATE das tabelas selecionadas antes da carga}
                            {--continue-on-error : Continua mesmo em erro de statement}
                            {--column-map-file= : JSON com mapeamento de colunas do backup por tabela}';

    protected $description = 'Popula o banco a partir de um dump SQL, importando apenas INSERTs de forma segura';

    /**
     * @var array<int, string>
     */
    private array $priorityOrder = [
        'organizations',
        'units',
        'users',
        'catalog_classes',
        'catalog_subclasses',
        'global_beverages',
        'products',
        'beverages',
        'daily_promotions',
        'daily_promotion_product',
        'daily_promotion_beverage',
        'promotion_combos',
        'promotion_combo_items',
        'product_price',
        'product_additionals',
        'pizza_size_templates',
        'store_addresses',
        'addresses',
        'delivery_zones',
        'orders',
        'order_items',
        'payments',
        'platform_settings',
    ];

    /**
     * @var array<int, string>
     */
    private array $defaultExcludedTables = [
        'migrations',
        'jobs',
        'job_batches',
        'failed_jobs',
        'cache',
        'cache_locks',
        'sessions',
        'password_reset_tokens',
    ];

    public function handle(): int
    {
        $filePath = $this->resolveFilePath((string) $this->option('file'));

        if (! is_file($filePath)) {
            $this->error("Arquivo SQL nao encontrado: {$filePath}");

            return self::FAILURE;
        }

        $connectionName = trim((string) ($this->option('connection') ?: config('database.default')));

        if ($connectionName === '') {
            $this->error('Conexao de banco nao definida.');

            return self::FAILURE;
        }

        $connection = DB::connection($connectionName);

        $tablesFilter = $this->parseCsvOption((string) $this->option('tables'));
        $exclude = array_unique(array_merge(
            $this->defaultExcludedTables,
            $this->parseCsvOption((string) $this->option('exclude'))
        ));

        $columnMap = $this->loadColumnMap((string) $this->option('column-map-file'));

        $this->line("Arquivo: {$filePath}");
        $this->line("Conexao: {$connectionName}");

        $groupedStatements = $this->collectInsertStatements($filePath, $tablesFilter, $exclude);

        if ($groupedStatements === []) {
            $this->warn('Nenhum INSERT encontrado para os filtros informados.');

            return self::SUCCESS;
        }

        $orderedTables = $this->resolveProcessingOrder(array_keys($groupedStatements));

        if ((bool) $this->option('truncate')) {
            $this->truncateTables($connection, $orderedTables);
        }

        $continueOnError = (bool) $this->option('continue-on-error');

        $imported = 0;
        $failed = 0;
        $startedAt = microtime(true);

        // Desativa FKs durante a carga para não depender de ordenação perfeita
        $connection->statement('SET FOREIGN_KEY_CHECKS=0');
        $connection->statement('SET NAMES utf8mb4');

        foreach ($orderedTables as $table) {
            $statements = $groupedStatements[$table] ?? [];

            if ($statements === []) {
                continue;
            }

            $this->info("Importando tabela: {$table} (" . count($statements) . ' statement(s))');

            $backupColumns = $columnMap[strtolower($table)] ?? null;

            foreach ($statements as $index => $statement) {
                $sql = $backupColumns !== null
                    ? $this->rewriteWithColumnNames($statement, $table, $backupColumns)
                    : $statement;

                try {
                    $connection->unprepared($sql);
                    $imported++;
                } catch (\Throwable $e) {
                    $failed++;
                    $this->warn("Falha em {$table} [" . ($index + 1) . ']: ' . $e->getMessage());

                    if (! $continueOnError) {
                        $this->error('Importacao interrompida por erro. Use --continue-on-error para continuar.');

                        return self::FAILURE;
                    }
                }
            }
        }

        $connection->statement('SET FOREIGN_KEY_CHECKS=1');

        $duration = number_format(microtime(true) - $startedAt, 2, ',', '.');

        $this->newLine();
        $this->info("Concluido em {$duration}s");
        $this->line("Statements importados: {$imported}");
        $this->line("Statements com falha: {$failed}");

        if ($failed > 0) {
            $this->warn('Alguns statements falharam. Revise os avisos acima e ajuste os dados do backup se necessario.');
        }

        return self::SUCCESS;
    }

    /**
     * Carrega o JSON de mapeamento de colunas do backup por tabela.
     * Formato: { "table_name": ["col1", "col2", ...] }
     *
     * @return array<string, array<int, string>>
     */
    private function loadColumnMap(string $option): array
    {
        $path = trim($option);

        if ($path === '') {
            return [];
        }

        if (! preg_match('/^[a-zA-Z]:[\\\\\\/]/', $path)) {
            $path = base_path($path);
        }

        if (! is_file($path)) {
            $this->warn("column-map-file nao encontrado: {$path}");

            return [];
        }

        $content = file_get_contents($path);
        $decoded = $content !== false ? json_decode($content, true) : null;

        if (! is_array($decoded)) {
            $this->warn("column-map-file invalido (JSON mal formado): {$path}");

            return [];
        }

        return array_change_key_case($decoded, CASE_LOWER);
    }

    /**
     * Reescreve um INSERT posicional (sem lista de colunas) para
     * INSERT INTO `table` (`col1`, `col2`, ...) VALUES (...).
     * Isso resolve mismatches quando novas colunas foram adicionadas
     * ao schema depois que o backup foi gerado.
     */
    private function rewriteWithColumnNames(string $statement, string $table, array $backupColumns): string
    {
        // Detecta INSERT posicional: INSERT INTO `table` VALUES ...
        // (sem lista de colunas entre o nome da tabela e VALUES)
        if (! preg_match('/^\s*INSERT\s+INTO\s+`?' . preg_quote($table, '/') . '`?\s+VALUES\s/i', $statement)) {
            // Já tem lista de colunas — retorna sem modificar
            return $statement;
        }

        $colList = implode(', ', array_map(static fn(string $c) => '`' . $c . '`', $backupColumns));

        return (string) preg_replace(
            '/^(\s*INSERT\s+INTO\s+`?' . preg_quote($table, '/') . '`?\s+)(VALUES\s)/i',
            '$1(' . $colList . ') $2',
            $statement,
            1
        );
    }

    private function resolveFilePath(string $option): string
    {
        $path = trim($option);

        if ($path === '') {
            $path = 'backup.sql';
        }

        if (preg_match('/^[a-zA-Z]:[\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function collectInsertStatements(string $filePath, array $tablesFilter, array $exclude): array
    {
        $handle = fopen($filePath, 'rb');

        if (! is_resource($handle)) {
            throw new \RuntimeException('Nao foi possivel abrir o arquivo SQL para leitura.');
        }

        $grouped = [];
        $capturing = false;
        $buffer = '';

        try {
            while (($line = fgets($handle)) !== false) {
                $trimmed = ltrim($line);

                if (! $capturing) {
                    if (stripos($trimmed, 'INSERT INTO ') !== 0) {
                        continue;
                    }

                    $capturing = true;
                    $buffer = $line;

                    if ($this->isStatementComplete($buffer)) {
                        $this->pushStatementIfAllowed($grouped, $buffer, $tablesFilter, $exclude);
                        $capturing = false;
                        $buffer = '';
                    }

                    continue;
                }

                $buffer .= $line;

                if ($this->isStatementComplete($buffer)) {
                    $this->pushStatementIfAllowed($grouped, $buffer, $tablesFilter, $exclude);
                    $capturing = false;
                    $buffer = '';
                }
            }
        } finally {
            fclose($handle);
        }

        return $grouped;
    }

    private function pushStatementIfAllowed(array &$grouped, string $statement, array $tablesFilter, array $exclude): void
    {
        $table = $this->extractTableName($statement);

        if ($table === null) {
            return;
        }

        if ($tablesFilter !== [] && ! in_array($table, $tablesFilter, true)) {
            return;
        }

        if (in_array($table, $exclude, true)) {
            return;
        }

        $grouped[$table] ??= [];
        $grouped[$table][] = trim($statement);
    }

    private function extractTableName(string $statement): ?string
    {
        if (preg_match('/^\s*INSERT\s+INTO\s+`?([a-zA-Z0-9_]+)`?/i', $statement, $matches) !== 1) {
            return null;
        }

        return strtolower((string) $matches[1]);
    }

    private function isStatementComplete(string $statement): bool
    {
        $inSingle = false;
        $inDouble = false;
        $escaped = false;
        $length = strlen($statement);

        for ($i = 0; $i < $length; $i++) {
            $char = $statement[$i];

            if ($escaped) {
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $escaped = true;
                continue;
            }

            if ($char === "'" && ! $inDouble) {
                $inSingle = ! $inSingle;
                continue;
            }

            if ($char === '"' && ! $inSingle) {
                $inDouble = ! $inDouble;
                continue;
            }

            if ($char === ';' && ! $inSingle && ! $inDouble) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function resolveProcessingOrder(array $tables): array
    {
        $tables = array_values(array_unique(array_map('strtolower', $tables)));

        $ordered = [];

        foreach ($this->priorityOrder as $table) {
            if (in_array($table, $tables, true)) {
                $ordered[] = $table;
            }
        }

        foreach ($tables as $table) {
            if (! in_array($table, $ordered, true)) {
                $ordered[] = $table;
            }
        }

        return $ordered;
    }

    private function truncateTables(Connection $connection, array $orderedTables): void
    {
        if ($orderedTables === []) {
            return;
        }

        $this->warn('Limpando tabelas selecionadas antes da carga...');
        $connection->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach (array_reverse($orderedTables) as $table) {
                $connection->statement('TRUNCATE TABLE `' . $table . '`');
            }
        } finally {
            $connection->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /**
     * @return array<int, string>
     */
    private function parseCsvOption(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        return collect(explode(',', $raw))
            ->map(static fn(string $item) => strtolower(trim($item)))
            ->filter(static fn(string $item) => $item !== '')
            ->values()
            ->all();
    }
}
