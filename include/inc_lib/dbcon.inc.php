<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
    die('You Cannot Access This Script Directly, Have a Nice Day.');
}
// ----------------------------------------------------------------

require_once PHPWCMS_ROOT . '/include/inc_lib/whitelabel.inc.php';

/**
 * Resolve the full database table prefix.
 *
 * $phpwcms['db_prepend'] holds the complete prefix (without the trailing
 * underscore). Empty or invalid values fall back to phpwcms so standard
 * installations keep phpwcms_* table names.
 *
 * Configs written before the brand_table_prefix retirement split the prefix
 * into a db_prepend namespace and a brand table stem. The legacy pair is
 * honoured until the standalone updater rewrites db_prepend.
 */
if (!function_exists('phpwcms_table_prefix')) {
    function phpwcms_table_prefix(): string
    {
        $sanitize = static function (mixed $value): string {
            return rtrim((string)preg_replace('/[^a-zA-Z0-9_]/', '', trim((string)$value)), '_');
        };
        $prepend = $sanitize($GLOBALS['phpwcms']['db_prepend'] ?? '');

        if (array_key_exists('brand_table_prefix', (array)($GLOBALS['phpwcms'] ?? []))) {
            $brand = $sanitize($GLOBALS['phpwcms']['brand_table_prefix']);
            $brand = $brand !== '' ? $brand : 'phpwcms';
            $prefix = trim($prepend . '_' . $brand, '_');

            return $prefix !== '' ? $prefix : 'phpwcms';
        }

        return $prepend !== '' ? $prepend : 'phpwcms';
    }
}

define('DB_LOG_ERRORS', !empty($GLOBALS['phpwcms']['db_errorlog']));

// open the connection to MySQL database
if (!empty($GLOBALS['phpwcms']['db_pers']) && !str_starts_with($GLOBALS['phpwcms']['db_host'], 'p:')) {
    $GLOBALS['phpwcms']['db_host'] = 'p:' . $GLOBALS['phpwcms']['db_host'];
}
if (empty($GLOBALS['phpwcms']['db_port'])) {
    $GLOBALS['phpwcms']['db_port'] = 3306;
}
try {
    $GLOBALS['db'] = mysqli_connect(
        $GLOBALS['phpwcms']['db_host'],
        $GLOBALS['phpwcms']['db_user'],
        $GLOBALS['phpwcms']['db_pass'],
        $GLOBALS['phpwcms']['db_table'],
        $GLOBALS['phpwcms']['db_port']
    );
    $is_mysql_error = mysqli_connect_error() ? basename($_SERVER['SCRIPT_FILENAME'] ?? '') : false;
} catch (Exception $e) {
    $GLOBALS['db'] = false;
    $is_mysql_error = mysqli_connect_error() ? basename($_SERVER['SCRIPT_FILENAME'] ?? '') : false;
}

$GLOBALS['phpwcms']['db_version'] = 'unknown';

if ($is_mysql_error === false) {
    // set DB to compatible mode
    // for compatibility issues try to check for MySQL version and charset
    $GLOBALS['phpwcms']['db_version'] = _dbInitialize();
    define('PHPWCMS_DB_VERSION', $GLOBALS['phpwcms']['db_version']);
    $table_prefix = phpwcms_table_prefix();
    define('DB_PREPEND', mysqli_real_escape_string($GLOBALS['db'], $table_prefix) . '_');
} elseif ($is_mysql_error !== 'dbdown.php') {
    headerRedirect(PHPWCMS_URL . 'dbdown.php', 503, false); // keep session
} else {
    define('PHPWCMS_DB_VERSION', $GLOBALS['phpwcms']['db_version']);
    $table_prefix = phpwcms_table_prefix();
    define('DB_PREPEND', _dbEscape($table_prefix, false) . '_');
}

/**
 * @deprecated Use _dbEscape() instead
 */
function aporeplace($value = '')
{
    return _dbEscape($value, false);
}

function _dbSelect($db_table = '')
{
    if (empty($db_table)) {
        $db_table = $GLOBALS['phpwcms']['db_table'];
    }

    if (isset($GLOBALS['phpwcms']['db_table_selected']) && $GLOBALS['phpwcms']['db_table_selected'] === $db_table) {
        return true;
    }

    // Set current selected DB Table
    $GLOBALS['phpwcms']['db_table_selected'] = $db_table;

    return mysqli_select_db($GLOBALS['db'], $db_table);
}

function _dbQuery($query = '', $_queryMode = 'ASSOC')
{
    if (empty($query)) {
        return false;
    }

    $queryResult = [];
    $queryCount = 0;
    if ($_queryMode === 'SET') {
        $result = @mysqli_query($GLOBALS['db'], $query);
    } else {
        $result = mysqli_query($GLOBALS['db'], $query);
    }

    if ($result) {
        switch ($_queryMode) {
            // INSERT, UPDATE, DELETE
            case 'INSERT':
                $queryResult['INSERT_ID'] = mysqli_insert_id($GLOBALS['db']);
            // do not break here, go on
            case 'DELETE':
            case 'UPDATE':
                $queryResult['AFFECTED_ROWS'] = mysqli_affected_rows($GLOBALS['db']);
                return $queryResult;

            // INSERT ... ON DUPLICATE KEY
            case 'ON_DUPLICATE':
                $queryResult['AFFECTED_ROWS'] = mysqli_affected_rows($GLOBALS['db']);
                $queryResult['INSERT_ID'] = mysqli_insert_id($GLOBALS['db']);
                if ((int)$queryResult['AFFECTED_ROWS'] === 2) {
                    $queryResult['INSERT_ID'] = 0;
                    $queryResult['AFFECTED_ROWS'] = 1;
                }
                return $queryResult;

            // SELECT Queries
            case 'ROW':
                $_queryMode = 'mysqli_fetch_row';
                break;

            case 'ARRAY':
                $_queryMode = 'mysqli_fetch_array';
                break;

            // COUNT
            case 'COUNT':
                // first check if SQL COUNT() is used
                $query = substr(strtoupper($query), 0, 30);
                if (str_contains($query, 'SELECT COUNT(')) {
                    $row = mysqli_fetch_row($result);
                    return $row ? (int)$row[0] : 0;
                }
                return mysqli_num_rows($result);

            // SET, CREATE, ALTER, DROP, RENAME, TRUNCATE
            case 'RENAME':
            case 'DROP':
            case 'ALTER':
            case 'SET':
            case 'TRUNCATE':
            case 'CREATE':
                return true;

            // send SHOW query and count results
            case 'COUNT_SHOW':
                return mysqli_num_rows($result);

            default:
                $_queryMode = 'mysqli_fetch_assoc';
        }

        if (is_bool($result)) {
            return $result;
        }

        while ($row = $_queryMode($result)) {
            $queryResult[$queryCount] = $row;
            $queryCount++;
        }

        mysqli_free_result($result);

        return $queryResult;
    }

    if ($_queryMode === 'ALTER') {
        $errno = _dbErrorNum();
        // 1060: Duplicate column name, 1061: Duplicate key name, 1091: Can't DROP key/column
        if ($errno === 1060 || $errno === 1061 || $errno === 1091) {
            return true;
        }
    }

    _dbLogError(_dbError('LOG', $query));
    return false;
}

function _dbCount($query = '')
{
    return _dbQuery($query, 'COUNT');
}

function _dbNormalizeTable($table = '', $prefix = null)
{
    if (is_string($prefix) && $prefix !== '') {
        if (str_starts_with($table, $prefix)) {
            $table = substr($table, strlen($prefix));
        }
    } elseif (str_starts_with($table, DB_PREPEND)) {
        $table = substr($table, strlen(DB_PREPEND));
    } elseif (str_starts_with($table, 'phpwcms_')) {
        $table = substr($table, 8);
    }
    return $table;
}

function _dbTableName($table = '', $prefix = null)
{
    return (is_string($prefix) ? $prefix : DB_PREPEND) . _dbNormalizeTable($table, $prefix);
}

function _dbColumnExists($table = '', $column_name = '', $prefix = null)
{
    if (empty($table) || empty($column_name)) {
        return false;
    }
    $table_name = _dbTableName($table, $prefix);
    $result = _dbQuery('SHOW COLUMNS FROM `' . _dbEscape($table_name, false) . '` LIKE ' . _dbEscape($column_name));
    return !empty($result);
}

function _dbTableExists($table = '', $prefix = null)
{
    if (empty($table)) {
        return false;
    }
    $table_name = _dbTableName($table, $prefix);
    $result = _dbQuery('SHOW TABLES LIKE ' . _dbEscape($table_name));
    return !empty($result);
}

function _dbIndexExists($table = '', $index_name = '', $prefix = null)
{
    if (empty($table) || empty($index_name)) {
        return false;
    }
    $table_name = _dbTableName($table, $prefix);
    $result = _dbQuery('SHOW INDEX FROM `' . _dbEscape($table_name, false) . '` WHERE Key_name=' . _dbEscape($index_name));
    return !empty($result);
}

// function for simplified insert
function _dbInsert($table = '', $data = [], $special = '', $prefix = null)
{
    if (empty($table)) {
        return false;
    }

    if (!is_array($data) || !count($data)) {
        return false;
    }

    $table = _dbTableName($table, $prefix);
    $fields = [];
    $values = [];
    $x = 0;

    foreach ($data as $key => $value) {
        $fields[$x] = '`' . $key . '`';
        $values[$x] = _dbEscape($value);
        $x++;
    }

    if ($special) {
        $special = strtoupper(trim($special));
        // 'DELAYED' was removed in MySQL 8.0 - ignore it, only LOW_PRIORITY is kept
        if ($special === 'LOW_PRIORITY') {
            $special .= ' ';
        } else {
            $special = '';
        }
    }

    $query = 'INSERT ' . $special . 'INTO ' . _dbEscape($table, false) . ' (';
    $query .= implode(',', $fields) . ') VALUES (' . implode(',', $values) . ')';

    return _dbQuery($query, 'INSERT');
}

function _dbInsertOrUpdate($table = '', $data = [], $where = '', $prefix = null)
{
    // INSERT ... ON DUPLICATE KEY UPDATE is available for MySQL >= 4.1.0
    // $where is necessary OR if $where is empty first array $data element
    // have to be the primary OR a unique key otherwise this will fail

    if (empty($table)) {
        return false;
    }

    if (!is_array($data) || !count($data)) {
        return false;
    }

    $table = _dbTableName($table, $prefix);
    $fields = [];
    $values = [];
    $set = [];
    $x = 0;

    foreach ($data as $key => $value) {
        $fields[$x] = '`' . $key . '`';
        $values[$x] = _dbEscape($value);
        $set[$x] = $fields[$x] . '=' . $values[$x];
        $x++;
    }

    $insert = 'INSERT INTO ' . _dbEscape($table, false) . ' (' . implode(',', $fields) . ') VALUES (' . implode(',', $values) . ')';
    $insert .= ' ON DUPLICATE KEY UPDATE ' . implode(',', $set);

    return _dbQuery($insert, 'ON_DUPLICATE');
}

// simplified db select
function _dbGet($table = '', $select = '*', $where = '', $group_by = '', $order_by = '', $limit = '', $prefix = null, $_queryMode = 'ASSOC')
{

    if (empty($table)) {
        return false;
    }

    $table = _dbTableName($table, $prefix);
    $select = trim($select);
    $limit = trim($limit);
    $group_by = trim($group_by);
    $order_by = trim($order_by);

    if ($select === '') {
        $select = '*';
    }
    if ($limit !== '') {
        if (is_int($limit)) {
            $limit = ' LIMIT ' . $limit;
        } else {
            $limit = explode(',', $limit);
            $limit[0] = intval(trim($limit[0]));
            $limit[1] = isset($limit[1]) ? intval(trim($limit[1])) : 0;
            if ($limit[0] && $limit[1]) {
                $limit = ' LIMIT ' . $limit[0] . ',' . $limit[1];
            } elseif ($limit[0] === 0 && $limit[1]) {
                $limit = ' LIMIT ' . $limit[1];
            } elseif ($limit[0]) {
                $limit = ' LIMIT ' . $limit[0];
            } else {
                $limit = '';
            }
        }
    }
    if ($group_by !== '') {
        $group_by = ' GROUP BY ' . _dbEscape($group_by, false);
    }

    if ($order_by !== '') {
        $order_by = ' ORDER BY ' . _dbEscape($order_by, false);
    }

    if ($where !== '') {
        $where = trim($where);
        if (!str_starts_with(strtoupper($where), 'WHERE')) {
            $where = 'WHERE ' . $where;
        }
        $where = ' ' . $where;
    }

    $query = trim('SELECT ' . $select . ' FROM ' . _dbEscape($table, false) . $where . $group_by . $order_by . $limit);

    return _dbQuery($query, $_queryMode);
}

// function for simplified update
function _dbUpdate($table = '', $data = [], $where = '', $special = '', $prefix = null)
{

    if (empty($table)) {
        return false;
    }

    if (!is_array($data) || !count($data)) {
        return false;
    }

    $table = _dbTableName($table, $prefix);
    $sets = [];

    foreach ($data as $key => $value) {
        $sets[] = '`' . $key . '`=' . _dbEscape($value);
    }

    if ($special) {
        $special = strtoupper(trim($special));
        if ($special !== 'LOW_PRIORITY') {
            $special = 'LOW_PRIORITY';
        }
        $special .= ' ';
    }

    if ($where !== '') {
        $where = trim($where);
        if (!str_starts_with(strtoupper($where), 'WHERE')) {
            $where = 'WHERE ' . $where;
        }
    }

    $query = trim('UPDATE ' . $special . _dbEscape($table, false) . ' SET ' . implode(',', $sets) . ' ' . $where);

    return _dbQuery($query, 'UPDATE');

}

function _dbGetCreateCharsetCollation()
{
    $value = '';
    if ($GLOBALS['phpwcms']['db_charset']) {
        $value .= ' DEFAULT';
        $value .= ' CHARACTER SET ' . $GLOBALS['phpwcms']['db_charset'];
        if (!empty($GLOBALS['phpwcms']['db_collation'])) {
            $value .= ' COLLATE ' . $GLOBALS['phpwcms']['db_collation'];
        }
    }

    return $value;
}

function _dbError($error_type = 'DB', $query = '')
{
    $error = mysqli_error($GLOBALS['db']);

    if ($query) {
        $query = str_replace(',', ",\n", $query);
        if ($error_type === 'LOG') {
            $error .= ', QUERY: "' . $query . '"';
        } else {
            $error .= '<pre>' . $query . '</pre>';
        }
    }

    return $error;
}

function _dbErrorNum()
{
    return mysqli_errno($GLOBALS['db']);
}

function _dbLogError($log_msg = '')
{
    if (DB_LOG_ERRORS && $log_msg && @is_dir(PHPWCMS_LOGDIR)) {
        $log_msg = '[' . date('Y-m-d H:i:s') . '] ' . $log_msg . LF;
        @file_put_contents(PHPWCMS_LOGDIR . '/phpwcms_db_error.log', $log_msg, FILE_APPEND);
    }
}

function _dbInitialize()
{
    $mysql_set = [];

    if (isset($GLOBALS['phpwcms']['db_sql_mode']) && is_string($GLOBALS['phpwcms']['db_sql_mode'])) {
        $mysql_set['mode'] = 'SESSION sql_mode = ' . _dbEscape($GLOBALS['phpwcms']['db_sql_mode']);
    }

    if (empty($GLOBALS['phpwcms']['db_charset'])) {
        $mysql_charset_map = [
            'big5' => 'big5', 'cp-866' => 'cp866', 'euc-jp' => 'ujis',
            'euc-kr' => 'euckr', 'gb2312' => 'gb2312', 'gbk' => 'gbk',
            'iso-8859-1' => 'latin1', 'iso-8859-2' => 'latin2', 'iso-8859-7' => 'greek',
            'iso-8859-8' => 'hebrew', 'iso-8859-8-i' => 'hebrew', 'iso-8859-9' => 'latin5',
            'iso-8859-13' => 'latin7', 'iso-8859-15' => 'latin1', 'koi8-r' => 'koi8r',
            'shift_jis' => 'sjis', 'tis-620' => 'tis620', 'utf-8' => 'utf8',
            'windows-1250' => 'cp1250', 'windows-1251' => 'cp1251', 'windows-1252' => 'latin1',
            'windows-1256' => 'cp1256', 'windows-1257' => 'cp1257'
        ];
        $GLOBALS['phpwcms']['db_charset'] = $mysql_charset_map[PHPWCMS_CHARSET] ?? 'utf8';
    }

    mysqli_set_charset($GLOBALS['db'], $GLOBALS['phpwcms']['db_charset']);

    if (!empty($GLOBALS['phpwcms']['db_collation'])) {
        $mysql_set['COLLATION'] = 'collation_connection = ' . _dbEscape($GLOBALS['phpwcms']['db_collation']);
    }

    if (!empty($GLOBALS['phpwcms']['db_timezone'])) {
        $mysql_set['time_zone'] = 'time_zone = ' . _dbEscape($GLOBALS['phpwcms']['db_timezone']);
    }

    if (count($mysql_set)) {
        _dbQuery('SET ' . implode(', ', $mysql_set), 'SET');
    }

    return mysqli_get_server_info($GLOBALS['db']);
}

// duplicate a DB record based on 1 unique column
function _dbDuplicateRow($table = '', $unique_field = '', $id_value = 0, $exception = [], $prefix = null)
{
    // use exceptions to define duplicate values: 'field_name' => 'value' (INT/STRING)
    // to avoid problems with UNIQUE/auto increment columns set 'field_name' => '--UNIQUE--'
    // to overwrite a unique value use excpetions 'unique_field_name' => 'new_value'
    // to use simple SQL functions for exceptions define it like 'field_name' => 'SQL:NOW()'
    // for simple string operations use '--SELF--' like 'field_name' => 'Copy --SELF--'
    // --SELF-- will be replaced by current value of the field

    if (empty($table) || empty($unique_field) || empty($id_value)) {
        return false;
    }

    if (!is_array($exception)) {
        $exception = [];
    }

    $table = _dbTableName($table, $prefix);
    $table = _dbEscape($table, false);

    $where_value = is_string($id_value) ? _dbEscape($id_value) : $id_value;
    $row = _dbQuery('SELECT * FROM ' . $table . ' WHERE ' . $unique_field . '=' . $where_value . ' LIMIT 1');

    // check against result
    if (isset($row[0]) && is_array($row[0]) && count($row[0])) {
        $row = $row[0];
        unset($row[$unique_field]);
    } else {
        return false;
    }

    // check eceptions
    foreach ($exception as $key => $value) {
        if (isset($row[$key])) {
            if ($value === '--UNIQUE--') {
                unset($row[$key]);
            } else {
                if (is_string($value) && str_contains($value, '--SELF--')) {
                    $value = str_replace('--SELF--', $row[$key], $value);
                }
                $row[$key] = $value;
            }
        }
    }

    $_VALUE = [];
    $_SET = [];
    $c = 0;

    // build INSERT query
    foreach ($row as $key => $value) {
        $_VALUE[$c] = $key;
        if (is_string($value)) {
            if (str_starts_with($value, 'SQL:')) {
                $_SET[$c] = str_replace('SQL:', '', $value);
            } else {
                $_SET[$c] = _dbEscape($value);
            }
        } else {
            $_SET[$c] = _dbEscape($value);
        }
        $c++;
    }

    $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $_VALUE) . ') VALUES (' . implode(', ', $_SET) . ')';

    $new_id = _dbQuery($sql, 'INSERT');

    if (!empty($new_id['INSERT_ID'])) {

        // fine - auto increment returns new ID
        return $new_id['INSERT_ID'];

    } elseif (isset($new_id['INSERT_ID']) && $new_id['INSERT_ID'] === 0) {

        // hm - maybe no auto increment - but insert was done
        // so lets check against $unique_field and its possible new value
        if (!empty($exception[$unique_field]) && $exception[$unique_field] != '__UNIQUE__') {
            return $exception[$unique_field];
        }

    }

    return false;
}

/*
 * Set Config - store given key/value in config database
 *
 * 2008/03/13 Thiemo Mättig, fixed for MySQL 4.0, use _dbInsertOrUpdate()
 */
function _setConfig($key, $value = null, $group = '', $status = 1)
{
    $time = now();
    $group = trim($group);
    $status = (int)$status;

    if (!is_array($key)) {
        $key = [$key => $value];
    }

    foreach ($key as $k => $item) {
        if (is_string($item)) {
            $vartype = 'string';
        } elseif (is_int($item)) {
            $vartype = 'int';
        } elseif (is_float($item)) {
            $vartype = 'float';
        } elseif (is_bool($item)) {
            $vartype = 'bool';
        } elseif (is_array($item)) {
            $vartype = 'array';
            $item = serialize($item);
        } elseif (is_object($item)) {
            $vartype = 'object';
            $item = serialize($item);
        } else {
            $vartype = '';
            $item = '';
        }

        $data = [
            'sysvalue_key' => $k,
            'sysvalue_group' => $group,
            'sysvalue_lastchange' => $time,
            'sysvalue_status' => $status,
            'sysvalue_vartype' => $vartype,
            'sysvalue_value' => $item
        ];

        if (!_dbInsertOrUpdate('sysvalue', $data)) {
            $mysql_error = _dbError();
            trigger_error('_setConfig failed' . (empty($mysql_error) ? '' : ' with MySQL error: ' . $mysql_error), E_USER_WARNING);
        }
    }

    return true;
}

function _dbEscape($value = '', $quoted = true, $prefix = '', $suffix = '', $wildcards = false)
{
    if (!is_string($value) && !is_numeric($value)) {
        if (is_array($value) || is_object($value)) {
            $value = serialize($value);
            $prefix = '';
            $suffix = '';
        } elseif (is_bool($value)) {
            return $value ? 'true' : 'false';
        } elseif (is_null($value)) {
            return 'NULL';
        } else {
            $value = (string)$value;
        }
    }

    if ($wildcards) {
        $value = addcslashes((string)$value, '%_');
    }

    $escaped = !empty($GLOBALS['db'])
        ? mysqli_real_escape_string($GLOBALS['db'], (string)$value)
        : addslashes((string)$value);

    $value = $prefix . $escaped . $suffix;

    return $quoted === true ? "'" . $value . "'" : $value;
}

function _dbEscapeLike($value = '', $quoted = true, $prefix = '%', $suffix = '%')
{
    return _dbEscape($value, $quoted, $prefix, $suffix, true);
}

/*
 * Get Config - retrieve Config value from database
 *
 * If $key is string, single value will be returned.
 * If $key given as array - array containing values will be returned.
 * If $set_global is set config value will be registered in $GLOBALS[$set_global],
 * set $set_global = false and var will not be registered in $GLOBALS
 */
function _getConfig($key, $set_global = 'phpwcms')
{
    $return = 'array';
    $string = '';
    if (is_string($key)) {
        if ($set_global && isset($GLOBALS[$set_global][$key])) {
            return $GLOBALS[$set_global][$key];
        }
        $return = 'value';
        $string = $key;
        $key = [$key];
    }
    if (is_array($key) && count($key)) {
        $result = [];
        $to_fetch = [];
        foreach ($key as $value) {
            if ($set_global && isset($GLOBALS[$set_global][$value])) {
                $result[$value] = $GLOBALS[$set_global][$value];
            } else {
                $to_fetch[] = $value;
            }
        }
        if (count($to_fetch)) {
            $escaped_keys = [];
            foreach ($to_fetch as $value) {
                $escaped_keys[] = "'" . mysqli_real_escape_string($GLOBALS['db'], $value) . "'";
            }
            $sql = 'SELECT * FROM ' . DB_PREPEND . 'sysvalue WHERE sysvalue_status=1 AND sysvalue_key IN (' . implode(',', $escaped_keys) . ')';
            $rows = _dbQuery($sql);
            if (is_array($rows) && count($rows)) {
                $fetched_map = [];
                foreach ($rows as $row) {
                    $fetched_map[$row['sysvalue_key']] = $row;
                }
                foreach ($to_fetch as $value) {
                    if (isset($fetched_map[$value])) {
                        $row = $fetched_map[$value];
                        switch ($row['sysvalue_vartype']) {
                            case 'string':
                                $result[$value] = (string)$row['sysvalue_value'];
                                break;
                            case 'int':
                                $result[$value] = (int)$row['sysvalue_value'];
                                break;
                            case 'float':
                                $result[$value] = (float)$row['sysvalue_value'];
                                break;
                            case 'bool':
                                $result[$value] = (bool)$row['sysvalue_value'];
                                break;
                            case 'array':
                                $result[$value] = (array)@unserialize($row['sysvalue_value'], ['allowed_classes' => false]);
                                break;
                            case 'object':
                                $result[$value] = (object)@unserialize($row['sysvalue_value'], ['allowed_classes' => false]);
                                break;
                            default:
                                $result[$value] = $row['sysvalue_value'];
                        }
                    }
                }
            }
        }
        if ($set_global && count($result)) {
            foreach ($result as $key_name => $value) {
                $GLOBALS[$set_global][$key_name] = $value;
            }
        }
        if ($return === 'array') {
            return $result;
        }

        if (isset($result[$string])) {
            return $result[$string];
        }
    }

    return false;
}

/**
 * Set MySQL variable
 *
 * An often seen default value is just 1M for that MySQL variable
 * Serialized data or text can be much bigger than this and
 * MySQL connection can get lost. This fixes this and set it
 * to a global default value of 16M
 */
function _dbSetVar($var = '', $value = null, $compare = false)
{

    $var = trim($var);

    // stop if this was set yet. can be defined as
    // additional config value in conf.inc.php
    if (!$var || $value === null) {
        return false;
    }

    $index = 'mysql_' . $var;
    if (isset($GLOBALS['phpwcms'][$index]) && $GLOBALS['phpwcms'][$index] == $value) {
        return true;
    }

    // check if it is a valid MySQL var
    $_var = _dbEscape($var, false);
    $result = _dbQuery('SELECT @@' . $_var . ' AS mysqlvar');

    if (isset($result[0]['mysqlvar'])) {
        // check if the given MySQL var exists
        $default = $result[0]['mysqlvar'];

        $GLOBALS['phpwcms'][$index] = $default;
        switch ($compare) {
            case '>':
                $set = $default > $value;
                break;
            case '<':
                $set = $default < $value;
                break;
            case '!=':
                $set = $default != $value;
                break;
            default:
                $set = false;
        }

        // change MySQL var setting
        if ($set) {
            $value = _dbEscape($value, !is_numeric($default));
            if ($_var === 'max_allowed_packet') {
                if (!_dbQuery('SET @@global.' . $_var . '=' . $value, 'SET')) {
                    return false;
                }
            } elseif (!_dbQuery('SET @@' . $_var . '=' . $value, 'SET')) {
                if (
                    !_dbQuery('SET @@session.' . $_var . '=' . $value, 'SET')
                    && !_dbQuery('SET @@global.' . $_var . '=' . $value, 'SET')
                ) {
                    return false;
                }
            }

            $GLOBALS['phpwcms']['mysql_' . $var] = $value;
            return true;
        }
    }

    return false;
}

function _dbGetClientInfo()
{
    return mysqli_get_client_info();
}
