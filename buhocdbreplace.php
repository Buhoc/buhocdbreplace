<?php
/**
 * Buhoc DB Search & Replace
 *
 * Finds and replaces text in every text column of the PrestaShop database, with a
 * preview first. Matching is exact and case-sensitive, and PHP serialized values are
 * rewritten with their correct lengths instead of being broken by a plain SQL REPLACE.
 *
 * @author    Buhoc <https://www.buhoc.com>
 * @copyright Buhoc
 * @license   MIT
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class Buhocdbreplace extends Module
{
    public const NOTICE_URL = 'https://www.buhoc.com/wp-json/buhoc/v1/aviso';

    /** Text column types that are searched. */
    private const TEXT_TYPES = ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext'];

    /** Tables skipped by default (without prefix): logs and statistics that only grow. */
    private const DEFAULT_EXCLUDED = ['connections', 'connections_page', 'connections_source', 'guest', 'log', 'pagenotfound', 'statssearch', 'search_index', 'search_word', 'mail'];

    /** Serialized PHP values start with one of these prefixes. */
    private const SERIALIZED_PREFIXES = ['a:', 's:', 'O:', 'C:', 'i:', 'b:', 'd:'];

    public function __construct()
    {
        $this->name = 'buhocdbreplace';
        $this->tab = 'administration';
        $this->version = '1.0.4';
        $this->author = 'Buhoc';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = html_entity_decode($this->l('Buhoc DB Search & Replace'), ENT_QUOTES, 'UTF-8');
        $this->description = $this->l('Find and replace text across the whole database with a preview first. Safe with serialized data. Free module by Buhoc.');
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        $this->sendInstallNotice('install');

        return true;
    }

    /**
     * Tells Buhoc the domain where the module is installed or upgraded, with the module, PrestaShop
     * and PHP versions. Waits 3 seconds at most and never makes the installation fail.
     */
    public function sendInstallNotice(string $event): void
    {
        try {
            if (!function_exists('curl_init')) {
                return;
            }
            $shop = $this->context->shop ?? null;
            $domain = $shop && $shop->domain ? $shop->domain : (string) Configuration::get('PS_SHOP_DOMAIN');
            $url = $shop && method_exists($shop, 'getBaseURL') ? (string) $shop->getBaseURL(true) : '';
            $ch = curl_init(self::NOTICE_URL);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'module' => $this->name,
                    'version' => $this->version,
                    'event' => $event,
                    'domain' => $domain,
                    'shop_url' => $url,
                    'shop_name' => (string) Configuration::get('PS_SHOP_NAME'),
                    'ps' => _PS_VERSION_,
                    'php' => PHP_VERSION,
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_USERAGENT => 'Buhoc module notice',
            ]);
            curl_exec($ch);
        } catch (\Throwable $e) {
            // No connection or no cURL: the installation goes on.
        }
    }

    public function getContent()
    {
        $values = [
            'search' => (string) Tools::getValue('search', ''),
            'replace' => (string) Tools::getValue('replace', ''),
            'all_tables' => (bool) Tools::getValue('all_tables'),
            'excluded' => (string) Tools::getValue('excluded', implode("\n", self::DEFAULT_EXCLUDED)),
        ];
        $messages = [];
        $preview = null;
        $result = null;
        $superAdmin = $this->isSuperAdmin();

        $submitted = Tools::isSubmit('submitBuhocdbreplacePreview') || Tools::isSubmit('submitBuhocdbreplaceRun');
        if (!$superAdmin) {
            // The preview shows pieces of any table, API keys and password hashes included.
            $messages[] = [
                'type' => $submitted ? 'danger' : 'info',
                'text' => $this->l('Only a SuperAdmin can search or replace: the preview shows content from the whole database, passwords and keys included.'),
            ];
        } elseif ($submitted) {
            $error = $this->validate($values);
            if ($error !== null) {
                $messages[] = ['type' => 'danger', 'text' => $error];
            } elseif (Tools::isSubmit('submitBuhocdbreplaceRun')) {
                if (!Tools::getValue('backup_done')) {
                    $messages[] = ['type' => 'danger', 'text' => $this->l('Confirm that you have a backup of the database.')];
                    $preview = $this->scan($values);
                } else {
                    $result = $this->run($values);
                    $messages[] = ['type' => 'success', 'text' => sprintf(
                        $this->l('Replacement done: %1$d rows changed in %2$d columns.'),
                        $result['rows'],
                        $result['columns']
                    )];
                    if ($result['skipped']) {
                        $messages[] = ['type' => 'warning', 'text' => sprintf(
                            $this->l('%d serialized rows were left untouched because their table has no primary key or they contain objects. They are listed below.'),
                            count($result['skipped'])
                        )];
                    }
                    PrestaShopLogger::addLog(
                        sprintf('Buhoc DB Search & Replace: %d rows changed', $result['rows']),
                        1,
                        null,
                        'Buhocdbreplace',
                        0,
                        true,
                        (int) $this->context->employee->id
                    );
                }
            } else {
                $preview = $this->scan($values);
                if (!$preview['columns']) {
                    $messages[] = ['type' => 'info', 'text' => $this->l('The text does not appear in any text column.')];
                }
            }
        }

        $this->context->controller->addCSS($this->_path . 'views/css/admin.css?v=' . $this->version);
        $this->context->smarty->assign([
            'bdr' => [
                'logo' => $this->_path . 'logo.png?v=' . $this->version,
                'shop' => $this->context->shop->name,
                'version' => $this->version,
                'action' => $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]),
                'values' => $values,
                'messages' => $messages,
                'preview' => $preview,
                'result' => $result,
                'super_admin' => $superAdmin,
                'prefix' => _DB_PREFIX_,
                'pie' => $this->buhocFooter(),
            ],
        ]);

        return $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }

    /**
     * Common Buhoc footer: link to buhoc.com and to the PDF guides in docs/.
     */
    private function buhocFooter(): array
    {
        $guides = [];
        foreach (['es' => 'Guía (ES)', 'en' => 'Guide (EN)'] as $lang => $label) {
            if (is_file(_PS_MODULE_DIR_ . $this->name . '/docs/readme_' . $lang . '.pdf')) {
                $guides[] = ['label' => $label, 'url' => $this->_path . 'docs/readme_' . $lang . '.pdf'];
            }
        }

        return [
            'by' => $this->l('Developed by', 'configure'),
            'name' => html_entity_decode($this->l('DB Search & Replace', 'configure'), ENT_QUOTES, 'UTF-8'),
            'version' => $this->version,
            'guides' => $guides,
        ];
    }

    private function isSuperAdmin(): bool
    {
        $employee = $this->context->employee;

        return Validate::isLoadedObject($employee) && (int) $employee->id_profile === (int) _PS_ADMIN_PROFILE_;
    }

    /**
     * @param array{search: string, replace: string, all_tables: bool, excluded: string} $values
     */
    private function validate(array $values): ?string
    {
        if ($values['search'] === '') {
            return $this->l('Enter the text to search for.');
        }
        if (mb_strlen($values['search']) < 3) {
            return $this->l('Search for at least 3 characters: shorter texts match too many values.');
        }
        if ($values['search'] === $values['replace']) {
            return $this->l('The search and replacement texts are the same.');
        }

        return null;
    }

    /**
     * Text columns of the database, without the excluded tables.
     *
     * @return array<int, array{table: string, column: string, key: string[]}>
     */
    private function columns(bool $allTables, string $excluded): array
    {
        $db = Db::getInstance();
        $sql = 'SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = \'' . pSQL(_DB_NAME_) . '\'
            AND DATA_TYPE IN (\'' . implode('\', \'', self::TEXT_TYPES) . '\')';
        if (!$allTables) {
            $sql .= ' AND LEFT(TABLE_NAME, ' . strlen(_DB_PREFIX_) . ') = \'' . pSQL(_DB_PREFIX_) . '\'';
        }
        $sql .= ' ORDER BY TABLE_NAME, ORDINAL_POSITION';
        $rows = $db->executeS($sql) ?: [];

        $skip = [];
        foreach (preg_split('/[\s,]+/', $excluded) as $name) {
            $name = trim($name);
            if ($name !== '') {
                $skip[strtolower($name)] = true;
                $skip[strtolower(_DB_PREFIX_ . $name)] = true;
            }
        }

        $keys = [];
        foreach ($db->executeS('SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = \'' . pSQL(_DB_NAME_) . '\' AND CONSTRAINT_NAME = \'PRIMARY\'
            ORDER BY TABLE_NAME, ORDINAL_POSITION') ?: [] as $row) {
            $keys[$row['t']][] = $row['c'];
        }

        $columns = [];
        foreach ($rows as $row) {
            if (isset($skip[strtolower($row['t'])])) {
                continue;
            }
            $columns[] = ['table' => $row['t'], 'column' => $row['c'], 'key' => $keys[$row['t']] ?? []];
        }

        return $columns;
    }

    private static function ident(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /** Case-sensitive "contains" condition. */
    private static function contains(string $column, string $search): string
    {
        return 'LOCATE(CAST(\'' . pSQL($search, true) . '\' AS BINARY), CAST(' . $column . ' AS BINARY)) > 0';
    }

    private static function serializedCondition(string $column, bool $serialized): string
    {
        $parts = [];
        foreach (self::SERIALIZED_PREFIXES as $prefix) {
            $parts[] = 'LEFT(' . $column . ', 2) = \'' . $prefix . '\'';
        }

        return ($serialized ? '' : 'NOT ') . '(' . implode(' OR ', $parts) . ')';
    }

    /**
     * @return array{columns: array<int, array<string, mixed>>, n_columns: int, rows: int, occurrences: int}
     */
    private function scan(array $values): array
    {
        @set_time_limit(0);
        $db = Db::getInstance();
        $search = $values['search'];
        $found = [];
        $rows = 0;
        $occurrences = 0;
        foreach ($this->columns($values['all_tables'], $values['excluded']) as $col) {
            $table = self::ident($col['table']);
            $column = self::ident($col['column']);
            $where = self::contains($column, $search);
            $stats = $db->getRow('SELECT COUNT(*) AS n_rows,
                SUM((LENGTH(' . $column . ') - LENGTH(REPLACE(' . $column . ', \'' . pSQL($search, true) . '\', \'\'))) / ' . strlen($search) . ') AS n_occ,
                SUM(' . self::serializedCondition($column, true) . ') AS n_serialized
                FROM ' . $table . ' WHERE ' . $where, false);
            $count = (int) ($stats['n_rows'] ?? 0);
            if (!$count) {
                continue;
            }
            $samples = [];
            foreach ($db->executeS('SELECT ' . $column . ' AS v FROM ' . $table . ' WHERE ' . $where . ' LIMIT 3', true, false) ?: [] as $row) {
                $samples[] = $this->sample((string) $row['v'], $search, $values['replace']);
            }
            $found[] = [
                'table' => $col['table'],
                'column' => $col['column'],
                'rows' => $count,
                'occurrences' => (int) ($stats['n_occ'] ?? 0),
                'serialized' => (int) ($stats['n_serialized'] ?? 0),
                'has_key' => (bool) $col['key'],
                'samples' => $samples,
            ];
            $rows += $count;
            $occurrences += (int) ($stats['n_occ'] ?? 0);
        }

        return ['columns' => $found, 'n_columns' => count($found), 'rows' => $rows, 'occurrences' => $occurrences];
    }

    /**
     * Fragment around the first match, before and after the replacement.
     *
     * @return array{before: string, after: string}
     */
    private function sample(string $value, string $search, string $replace): array
    {
        if (in_array(substr($value, 0, 2), self::SERIALIZED_PREFIXES, true)) {
            // Show exactly what the run will write, lengths included.
            $after = $this->replaceSerialized($value, $search, $replace);
            $cut = function (string $text): string {
                return mb_scrub(strlen($text) > 300 ? substr($text, 0, 300) . '…' : $text, 'UTF-8');
            };

            return [
                'before' => $cut($value),
                'after' => $after === null ? $this->l('Contains objects: it will be skipped.') : $cut($after),
            ];
        }
        $pos = strpos($value, $search);
        $start = max(0, (int) $pos - 60);
        $fragment = substr($value, $start, strlen($search) + 120);
        $fragment = mb_scrub($fragment, 'UTF-8');
        $prefix = $start > 0 ? '…' : '';
        $suffix = $start + strlen($search) + 120 < strlen($value) ? '…' : '';

        return [
            'before' => $prefix . $fragment . $suffix,
            'after' => $prefix . str_replace($search, $replace, $fragment) . $suffix,
        ];
    }

    /**
     * @return array{rows: int, columns: int, skipped: array<int, string>}
     */
    private function run(array $values): array
    {
        @set_time_limit(0);
        $db = Db::getInstance();
        $search = $values['search'];
        $replace = $values['replace'];
        $changed = 0;
        $columns = 0;
        $skipped = [];

        foreach ($this->columns($values['all_tables'], $values['excluded']) as $col) {
            $table = self::ident($col['table']);
            $column = self::ident($col['column']);
            $where = self::contains($column, $search);
            $before = $changed;

            // Plain values: one UPDATE per column.
            if ($db->execute('UPDATE ' . $table . ' SET ' . $column . ' = REPLACE(' . $column . ', \'' . pSQL($search, true) . '\', \'' . pSQL($replace, true) . '\')
                WHERE ' . $where . ' AND ' . self::serializedCondition($column, false))) {
                $changed += (int) $db->Affected_Rows();
            }

            // Serialized values: rewritten row by row so their lengths stay right.
            $serialized = $db->executeS('SELECT ' . ($col['key'] ? implode(', ', array_map([self::class, 'ident'], $col['key'])) . ', ' : '')
                . $column . ' AS buhoc_value FROM ' . $table . ' WHERE ' . $where . ' AND ' . self::serializedCondition($column, true), true, false) ?: [];
            foreach ($serialized as $row) {
                $new = $this->replaceSerialized((string) $row['buhoc_value'], $search, $replace);
                if (!$col['key'] || $new === null) {
                    $skipped[] = $col['table'] . '.' . $col['column'] . ($col['key'] ? ' #' . implode('-', array_intersect_key($row, array_flip($col['key']))) : '');
                    continue;
                }
                $conditions = [];
                foreach ($col['key'] as $key) {
                    $conditions[] = self::ident($key) . ' = \'' . pSQL((string) $row[$key], true) . '\'';
                }
                if ($db->execute('UPDATE ' . $table . ' SET ' . $column . ' = \'' . pSQL($new, true) . '\' WHERE ' . implode(' AND ', $conditions) . ' LIMIT 1')) {
                    $changed += (int) $db->Affected_Rows();
                }
            }
            if ($changed > $before) {
                ++$columns;
            }
        }

        if ($changed) {
            Tools::clearAllCache();
        }

        return ['rows' => $changed, 'columns' => $columns, 'skipped' => array_slice($skipped, 0, 200)];
    }

    /**
     * Replaces inside a serialized value. Plain text that only looks serialized is
     * replaced as text; values with objects are not touched (null).
     */
    private function replaceSerialized(string $value, string $search, string $replace): ?string
    {
        $data = @unserialize($value, ['allowed_classes' => false]);
        if ($data === false && $value !== serialize(false)) {
            return str_replace($search, $replace, $value);
        }
        $hasObject = false;
        $walk = function ($item) use (&$walk, &$hasObject, $search, $replace) {
            if (is_string($item)) {
                return str_replace($search, $replace, $item);
            }
            if (is_array($item)) {
                foreach ($item as $k => $v) {
                    $item[$k] = $walk($v);
                }

                return $item;
            }
            if (is_object($item)) {
                $hasObject = true;
            }

            return $item;
        };
        $data = $walk($data);

        return $hasObject ? null : serialize($data);
    }
}
