<?php

namespace triboon\pubjet\includes\db;

defined('ABSPATH') || exit;

class Backlinks extends DbTable {

    /**
     * @access  public
     * @since   1.0
     */
    public function __construct() {
        global $wpdb;
        parent::__construct();
        $this->declareSchema($wpdb->prefix . 'pubjet_backlinks', 'id');
        $this->version = '1.0';
        $this->registerTable();
    }

    /**
     * @access  public
     * @since   1.0
     */
    public function registerTable() {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table !== null) {
            $wpdb->pubjet_backlinks = $table;
        }
    }

    /**
     * @access  public
     * @since   1.0
     */
    public function getColumns() {
        return [
            'id'          => '%d',
            'backlink_id' => '%d',
            'text'        => '%s',
            'url'         => '%s',
            'status'      => '%s',
            'position'    => '%s',
            'nofollow'    => '%d',
            'data'        => '%s',
            'created_at'  => '%s',
            'publish_at'  => '%s',
            'expired_at'  => '%s',
        ];
    }

    /**
     * @return array
     */
    public function findFutures() {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table === null) {
            return [];
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery -- table name verified against the schema, values use placeholders
        return $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$table}` WHERE `status` = 'future' AND `publish_at` <= %s", pubjet_now_myql()));
    }

    /**
     * @return array|boolean
     */
    public function findAll() {
        return $this->select(['*']);
    }

    /**
     * @return array
     */
    public function findActives($position = false) {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table === null) {
            return [];
        }
        if ($position && 'all' !== $position) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery -- table name verified against the schema, values use placeholders
            return $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$table}` WHERE `status`=%s AND (`expired_at` IS NULL OR `expired_at` > %s) AND `position`=%s", 'publish', pubjet_now_myql(), $position));
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery -- table name verified against the schema, values use placeholders
        return $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$table}` WHERE `status`=%s AND (`expired_at` IS NULL OR `expired_at` > %s)", 'publish', pubjet_now_myql()));
    }

    /**
     * @param $backlink_id
     *
     * @return array|boolean
     */
    public function findByBacklinkId($backlink_id) {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table === null) {
            return null;
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery -- table name verified against the schema, values use placeholders
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM `{$table}` WHERE `backlink_id` = %d", $backlink_id));
    }

    /**
     * @param $backlink_id
     *
     * @return boolean
     */
    public function isBacklinkExists($backlink_id) {
        $backlink_row = $this->findByBacklinkId($backlink_id);
        return (bool)$backlink_row;
    }

    /**
     * @param $position
     *
     * @return array
     */
    public function findByPosition($position) {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table === null) {
            return [];
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery -- table name verified against the schema, values use placeholders
        return $wpdb->get_results($wpdb->prepare("SELECT * FROM `{$table}` WHERE `status` = %s AND `position`=%s AND (`expired_at` IS NULL OR `expired_at` > %s)", 'publish', $position, pubjet_now_myql()));
    }

    /**
     * @access  public
     * @since   1.0
     */
    public function createTable() {
        global $wpdb;
        $table = $this->schemaTableName();
        if ($table === null) {
            return;
        }

        if (!function_exists('dbDelta')) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }
        $sql = "
			CREATE TABLE IF NOT EXISTS `{$table}`
			(
				`id`           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				`backlink_id`  VARCHAR(255) NOT NULL,
				`text`         VARCHAR(255) NOT NULL,
				`url` 		   TEXT NOT NULL,
				`position` 	   VARCHAR(32) NULL,
				`nofollow` 	   TINYINT(1) DEFAULT '0',
				`status` 	   VARCHAR(16) NULL,
				`data` 	       TEXT NULL,
				`created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
				`publish_at`   DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
				`expired_at`   DATETIME NULL,
				PRIMARY KEY (`id`)
			) {$wpdb->get_charset_collate()}
		";
        dbDelta($sql);
    }
}