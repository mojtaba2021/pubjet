<?php

namespace triboon\pubjet\includes\db;

defined('ABSPATH') || exit;


class DbTable {

    /**
     * The name of our database table
     *
     * @access  public
     * @since   1.0
     */
    public $table_name;

    /**
     * The version of our database table
     *
     * @access  public
     * @since   1.0
     */
    public $version;

    /**
     * The name of the primary column
     *
     * @access  public
     * @since   1.0
     */
    public $primary_key;

    private $schema_table_name;
    private $schema_primary_key;
    private $schema_declared = false;
    private $schema_columns = [];
    private $schema_column_formats = [];

    /**
     * Get things started
     *
     * @access  public
     * @since   1.0
     */
    public function __construct() {
    }

    final protected function declareSchema(string $table_name, string $primary_key): void {
        if ($this->schema_declared) {
            $this->schema_columns = [];
            return;
        }

        $this->schema_declared = true;
        if (!preg_match('/\A[A-Za-z0-9_]+\z/', $table_name)) {
            return;
        }

        $formats = $this->getColumns();
        if (!is_array($formats)) {
            return;
        }

        $columns = [];
        foreach ($formats as $name => $format) {
            if (!is_string($name) || !preg_match('/\A[A-Za-z0-9_]+\z/', $name)
                || !in_array($format, ['%d', '%f', '%s'], true)) {
                return;
            }

            $key = $this->foldColumnName($name);
            if (isset($columns[$key])) {
                return;
            }

            $columns[$key] = $name;
        }

        $primary_key = $columns[$this->foldColumnName($primary_key)] ?? null;
        if ($primary_key === null) {
            return;
        }

        $this->table_name = $this->schema_table_name = $table_name;
        $this->primary_key = $this->schema_primary_key = $primary_key;
        $this->schema_columns = $columns;
        $this->schema_column_formats = $formats;
    }

    final protected function schemaTableName(): ?string {
        if ($this->table_name !== $this->schema_table_name || $this->primary_key !== $this->schema_primary_key) {
            $this->schema_columns = [];
        }

        return $this->schema_columns ? $this->schema_table_name : null;
    }

    private function foldColumnName(string $column): string {
        return strtr($column, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
    }

    private function schemaColumn($column): ?string {
        if (!is_string($column) || !preg_match('/\A[A-Za-z0-9_]+\z/', $column)) {
            return null;
        }

        return $this->schema_columns[$this->foldColumnName($column)] ?? null;
    }

    private function schemaRow($data): ?array {
        if (!is_array($data)) {
            return null;
        }

        $row = [];
        foreach ($data as $column => $value) {
            $name = $this->schemaColumn($column);
            if ($name === null) {
                return null;
            }

            $row[$name] = $value;
        }

        return $row;
    }

    /**
     * Whitelist of columns
     *
     * @access  public
     * @return  array
     * @since   1.0
     */
    public function getColumns() {
        return [];
    }

    /**
     * Default column values
     *
     * @access  public
     * @return  array
     * @since   1.0
     */
    public function getColumnDefaults() {
        return [];
    }

    /**
     * Retrieve a row by the primary key
     *
     * @access  public
     * @return  object
     * @since   1.0
     */
    public function get($row_id) {
        global $wpdb;
        $table = $this->schemaTableName();
        $primary_key = $this->schema_primary_key;
        if ($table === null || $primary_key === null) {
            return null;
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE `{$primary_key}` = %s LIMIT 1;", $row_id));
    }

    /**
     * Retrieve a row by a specific column / value
     *
     * @access  public
     * @return  object
     * @since   1.0
     */
    public function getBy($column, $row_id) {
        global $wpdb;
        $table = $this->schemaTableName();
        $column = $this->schemaColumn($column);
        if ($table === null || $column === null) {
            return null;
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE `{$column}` = %s LIMIT 1;", $row_id));
    }

    /**
     * Retrieve a specific column's value by the primary key
     *
     * @access  public
     * @return  string
     * @since   1.0
     */
    public function getColumn($column, $row_id) {
        global $wpdb;
        $table = $this->schemaTableName();
        $primary_key = $this->schema_primary_key;
        $column = $this->schemaColumn($column);
        if ($table === null || $primary_key === null || $column === null) {
            return null;
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_var($wpdb->prepare("SELECT `{$column}` FROM `{$table}` WHERE `{$primary_key}` = %s LIMIT 1;", $row_id));
    }

    /**
     * Retrieve a specific column's value by the the specified column / value
     *
     * @access  public
     * @return  string
     * @since   1.0
     */
    public function getColumnBy($column, $column_where, $column_value) {
        global $wpdb;
        $table = $this->schemaTableName();
        $column_where = $this->schemaColumn($column_where);
        $column = $this->schemaColumn($column);
        if ($table === null || $column_where === null || $column === null) {
            return null;
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_var($wpdb->prepare("SELECT `{$column}` FROM `{$table}` WHERE `{$column_where}` = %s LIMIT 1;", $column_value));
    }

    /**
     * @param $column name
     *
     * @return array|null
     * @since  1.0
     * @access public
     *
     */
    public function getColumnValues($column) {
        global $wpdb;
        $table = $this->schemaTableName();
        $column = $this->schemaColumn($column);
        if ($table === null || $column === null) {
            return [];
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_col("SELECT `{$column}` FROM `{$table}`");
    }

    /**
     * Get distinct values in column
     *
     * @param $column \bleezlabs\hoopi\includes\db\column name
     *
     * @return array|null
     * @since  1.0
     * @access public
     *
     */
    public function getColumnValuesBy($column, $column_where, $column_value) {
        global $wpdb;
        $table = $this->schemaTableName();
        $column = $this->schemaColumn($column);
        $column_where = $this->schemaColumn($column_where);
        if ($table === null || $column === null || $column_where === null) {
            return [];
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_col($wpdb->prepare("SELECT `{$column}` FROM `{$table}` WHERE `{$column_where}` = %s", $column_value));
    }

    /**
     * @param $column_names
     *
     * @return array|null|object
     */
    public function select($column_names) {
        global $wpdb;
        if (!is_array($column_names) || !$column_names) {
            return [];
        }

        $table = $this->schemaTableName();
        if ($table === null) {
            return [];
        }

        $columns = [];
        foreach ($column_names as $column) {
            if ($column === '*') {
                $columns[] = '*';
                continue;
            }
            $name = $this->schemaColumn($column);
            if ($name === null) {
                return [];
            }
            $columns[] = '`' . $name . '`';
        }

        $projection = implode(',', $columns);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_results("SELECT {$projection} FROM `{$table}`");
    }

    /**
     * Count total rows
     *
     * @return null|string
     */
    public function countAll() {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table === null) {
            return null;
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_var("SELECT COUNT(*) FROM `{$table}`");
    }

    /**
     * Insert a new row
     *
     * @access  public
     * @return  int
     * @since   1.0
     */
    public function insert($data) {
        global $wpdb;

        $table = $this->schemaTableName();
        if ($table === null) {
            return 0;
        }

        // Set default values
        $data = wp_parse_args($data, $this->getColumnDefaults());


        $column_formats = $this->schema_column_formats;
        $data = $this->schemaRow($data);
        if ($data === null || $data === []) {
            return 0;
        }

        // Reorder $column_formats to match the order of columns given in $data
        $data_keys      = array_keys($data);
        $column_formats = array_merge(array_flip($data_keys), $column_formats);

        if (1 !== $wpdb->insert($table, $data, $column_formats)) {
            return 0;
        }

        return $wpdb->insert_id;
    }

    /**
     * Update a row
     *
     * @access  public
     * @return  bool
     * @since   1.0
     */
    public function update($row_id, $data = [], $where = '') {

        global $wpdb;

        // Row ID must be positive integer
        $row_id = absint($row_id);

        if (empty($row_id)) {
            return false;
        }

        $table = $this->schemaTableName();
        if ($where === '' || $where === null) {
            $where = $this->schema_primary_key;
        } else {
            $where = $this->schemaColumn($where);
        }

        if ($table === null || $where === null) {
            return false;
        }

        $column_formats = $this->schema_column_formats;
        $data = $this->schemaRow($data);
        if ($data === null || $data === []) {
            return false;
        }

        // Reorder $column_formats to match the order of columns given in $data
        $data_keys      = array_keys($data);
        $column_formats = array_merge(array_flip($data_keys), $column_formats);

        if (false === $wpdb->update($table, $data, [$where => $row_id], $column_formats)) {
            return false;
        }

        return true;
    }

    /**
     * Delete a row identified by the primary key
     *
     * @access  public
     * @return  bool
     * @since   1.0
     */
    public function delete($row_id = 0) {

        global $wpdb;

        // Row ID must be positive integer
        $row_id = absint($row_id);

        if (empty($row_id)) {
            return false;
        }

        $table = $this->schemaTableName();
        $primary_key = $this->schema_primary_key;
        if ($table === null || $primary_key === null) {
            return false;
        }
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        if (false === $wpdb->query($wpdb->prepare("DELETE FROM `{$table}` WHERE `{$primary_key}` = %d", $row_id))) {
            return false;
        }

        return true;
    }

    /**
     * Delete by specific column value
     *
     *
     * @param $column_name
     * @param $column_value
     *
     * @return bool
     * @since  1.0
     * @access public
     *
     */
    public function deleteBy($column_name, $column_value) {
        global $wpdb;
        $table = $this->schemaTableName();

        $column_name = $this->schemaColumn($column_name);
        if ($table === null || $column_name === null) {
            return false;
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        if (false === $wpdb->query($wpdb->prepare("DELETE FROM `{$table}` WHERE `{$column_name}` = %d", $column_value))) {
            return false;
        }

        return true;
    }

    /**
     * @return bool
     * @since  1.0
     * @author ChapraDev
     */
    public function clear() {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table === null) {
            return false;
        }

        return $wpdb->query("DELETE FROM `{$table}`");
    }

    /**
     * @param $row_item |array
     */
    public function formatRowItem($row_item) {
        return $row_item;
    }

    /**
     * @param string $table The table name
     *
     * @return bool          If the table name exists
     * @since  1.0
     */
    public function table_exists($table) {
        global $wpdb;
        if ($this->schemaTableName() === null) {
            return false;
        }

        $table = sanitize_text_field($table);

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
    }

    /**
     * Check if the table was ever installed
     *
     * @return bool Returns if the customers table was installed and upgrade routine run
     * @since  1.0
     */
    public function installed() {
        return $this->table_exists($this->table_name);
    }

    /**
     * @return bool|int
     * @since  1.0
     * @access public
     */
    public function dropTable() {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table === null) {
            return false;
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
        return $wpdb->query("DROP TABLE IF EXISTS `{$table}`");
    }

    /**
     * @return string
     */
    protected function getDbVersionOption() {
        return $this->table_name . '_db_version';
    }
}