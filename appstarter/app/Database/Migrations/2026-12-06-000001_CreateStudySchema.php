<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The whole study schema. Every table gets the `study_` prefix from DBPrefix,
 * because the MySQL database is shared with the other personal apps.
 *
 * Word, reading and form columns use utf8mb4_bin: MySQL's case-insensitive
 * collations treat はは and ぱぱ (or ハ and は) as equal, which breaks exact
 * lookups and duplicate checks for Japanese.
 */
class CreateStudySchema extends Migration
{
    public function up()
    {
        $t = fn (string $name) => $this->db->prefixTable($name);
        $engine = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $bin = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_bin';

        $sql = [];

        // ---------- users ----------
        $sql[] = "CREATE TABLE {$t('user')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            display_name VARCHAR(100) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            last_login_at DATETIME NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_username (username)
        ) {$engine}";

        // ---------- reference data ----------
        $sql[] = "CREATE TABLE {$t('language')} (
            code VARCHAR(10) NOT NULL PRIMARY KEY,
            name_en VARCHAR(50) NOT NULL,
            native_name VARCHAR(50) NOT NULL,
            reading_label VARCHAR(50) NULL,
            romanization_label VARCHAR(50) NULL,
            sort_order SMALLINT NOT NULL DEFAULT 0
        ) {$engine}";

        // Hierarchical: verb > Group 1/2/3, adjective > i-adj/na-adj.
        // language_code NULL means it applies to every language.
        $sql[] = "CREATE TABLE {$t('part_of_speech')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            parent_id INT UNSIGNED NULL,
            language_code VARCHAR(10) NULL,
            code VARCHAR(30) NOT NULL,
            name_en VARCHAR(80) NOT NULL,
            conjugation VARCHAR(20) NULL COMMENT 'godan|ichidan|irregular|i_adj|na_adj, drives auto-conjugation',
            sort_order SMALLINT NOT NULL DEFAULT 0,
            UNIQUE KEY uq_code (code),
            CONSTRAINT fk_pos_parent FOREIGN KEY (parent_id) REFERENCES {$t('part_of_speech')} (id) ON DELETE CASCADE,
            CONSTRAINT fk_pos_lang FOREIGN KEY (language_code) REFERENCES {$t('language')} (code) ON UPDATE CASCADE
        ) {$engine}";

        $sql[] = "CREATE TABLE {$t('form_type')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            language_code VARCHAR(10) NOT NULL,
            code VARCHAR(30) NOT NULL,
            name_en VARCHAR(80) NOT NULL,
            sort_order SMALLINT NOT NULL DEFAULT 0,
            UNIQUE KEY uq_lang_code (language_code, code),
            CONSTRAINT fk_ft_lang FOREIGN KEY (language_code) REFERENCES {$t('language')} (code) ON UPDATE CASCADE
        ) {$engine}";

        // ---------- shared dictionary ----------
        $sql[] = "CREATE TABLE {$t('meaning')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            meaning_en VARCHAR(255) NOT NULL,
            note TEXT NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_meaning (meaning_en),
            CONSTRAINT fk_meaning_user FOREIGN KEY (created_by) REFERENCES {$t('user')} (id) ON DELETE SET NULL
        ) {$engine}";

        $sql[] = "CREATE TABLE {$t('vocabulary')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            language_code VARCHAR(10) NOT NULL,
            word VARCHAR(100) {$bin} NOT NULL COMMENT 'Main form: jisho form for Japanese',
            reading VARCHAR(150) {$bin} NULL COMMENT 'kana / zhuyin / jyutping',
            romanization VARCHAR(150) NULL COMMENT 'romaji / pinyin',
            pos_id INT UNSIGNED NULL,
            level VARCHAR(20) NULL COMMENT 'e.g. N5, TOCFL A1',
            note TEXT NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            KEY ix_lang_word (language_code, word),
            KEY ix_reading (reading),
            KEY ix_romanization (romanization),
            CONSTRAINT fk_vocab_lang FOREIGN KEY (language_code) REFERENCES {$t('language')} (code) ON UPDATE CASCADE,
            CONSTRAINT fk_vocab_pos FOREIGN KEY (pos_id) REFERENCES {$t('part_of_speech')} (id) ON DELETE SET NULL,
            CONSTRAINT fk_vocab_user FOREIGN KEY (created_by) REFERENCES {$t('user')} (id) ON DELETE SET NULL
        ) {$engine}";

        // many-to-many: one word has many meanings, one meaning links words across languages
        $sql[] = "CREATE TABLE {$t('vocabulary_meaning')} (
            vocabulary_id INT UNSIGNED NOT NULL,
            meaning_id INT UNSIGNED NOT NULL,
            sort_order SMALLINT NOT NULL DEFAULT 0,
            PRIMARY KEY (vocabulary_id, meaning_id),
            KEY ix_meaning (meaning_id),
            CONSTRAINT fk_vm_vocab FOREIGN KEY (vocabulary_id) REFERENCES {$t('vocabulary')} (id) ON DELETE CASCADE,
            CONSTRAINT fk_vm_meaning FOREIGN KEY (meaning_id) REFERENCES {$t('meaning')} (id) ON DELETE CASCADE
        ) {$engine}";

        // other forms of a word: te-form, ta-form, nai-form, masu-form...
        $sql[] = "CREATE TABLE {$t('vocabulary_form')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            vocabulary_id INT UNSIGNED NOT NULL,
            form_type_id INT UNSIGNED NOT NULL,
            form VARCHAR(150) {$bin} NOT NULL,
            reading VARCHAR(200) {$bin} NULL,
            UNIQUE KEY uq_vocab_type (vocabulary_id, form_type_id),
            KEY ix_form (form),
            KEY ix_form_reading (reading),
            CONSTRAINT fk_vf_vocab FOREIGN KEY (vocabulary_id) REFERENCES {$t('vocabulary')} (id) ON DELETE CASCADE,
            CONSTRAINT fk_vf_type FOREIGN KEY (form_type_id) REFERENCES {$t('form_type')} (id) ON DELETE CASCADE
        ) {$engine}";

        // ---------- grammar ----------
        $sql[] = "CREATE TABLE {$t('grammar')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            language_code VARCHAR(10) NOT NULL,
            pattern VARCHAR(150) {$bin} NOT NULL COMMENT 'e.g. ～てもいい',
            meaning_en VARCHAR(255) NOT NULL COMMENT 'one-line meaning, used by the quiz',
            connection VARCHAR(255) NULL COMMENT 'how it attaches, e.g. V-te + もいい',
            explanation TEXT NULL,
            level VARCHAR(20) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            KEY ix_lang_pattern (language_code, pattern),
            CONSTRAINT fk_gr_lang FOREIGN KEY (language_code) REFERENCES {$t('language')} (code) ON UPDATE CASCADE,
            CONSTRAINT fk_gr_user FOREIGN KEY (created_by) REFERENCES {$t('user')} (id) ON DELETE SET NULL
        ) {$engine}";

        $sql[] = "CREATE TABLE {$t('grammar_example')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            grammar_id INT UNSIGNED NOT NULL,
            sentence VARCHAR(500) NOT NULL,
            reading VARCHAR(700) NULL,
            translation_en VARCHAR(500) NULL,
            sort_order SMALLINT NOT NULL DEFAULT 0,
            CONSTRAINT fk_ge_grammar FOREIGN KEY (grammar_id) REFERENCES {$t('grammar')} (id) ON DELETE CASCADE
        ) {$engine}";

        // ---------- per-user learning state (spaced repetition) ----------
        foreach (['vocabulary', 'grammar'] as $item) {
            $sql[] = "CREATE TABLE {$t('user_' . $item)} (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                {$item}_id INT UNSIGNED NOT NULL,
                box TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Leitner box 0-5',
                due_at DATETIME NULL,
                correct_count INT UNSIGNED NOT NULL DEFAULT 0,
                wrong_count INT UNSIGNED NOT NULL DEFAULT 0,
                last_reviewed_at DATETIME NULL,
                created_at DATETIME NULL COMMENT 'when the user learned it',
                UNIQUE KEY uq_user_item (user_id, {$item}_id),
                KEY ix_due (user_id, due_at),
                CONSTRAINT fk_u{$item[0]}_user FOREIGN KEY (user_id) REFERENCES {$t('user')} (id) ON DELETE CASCADE,
                CONSTRAINT fk_u{$item[0]}_item FOREIGN KEY ({$item}_id) REFERENCES {$t($item)} (id) ON DELETE CASCADE
            ) {$engine}";
        }

        $sql[] = "CREATE TABLE {$t('quiz_log')} (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            mode VARCHAR(20) NOT NULL,
            item_type VARCHAR(20) NOT NULL,
            item_id INT UNSIGNED NOT NULL,
            is_correct TINYINT(1) NOT NULL,
            answered_at DATETIME NOT NULL,
            KEY ix_user_time (user_id, answered_at),
            CONSTRAINT fk_ql_user FOREIGN KEY (user_id) REFERENCES {$t('user')} (id) ON DELETE CASCADE
        ) {$engine}";

        foreach ($sql as $q) {
            $this->db->query($q);
        }
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ([
            'quiz_log', 'user_grammar', 'user_vocabulary', 'grammar_example', 'grammar',
            'vocabulary_form', 'vocabulary_meaning', 'vocabulary', 'meaning',
            'form_type', 'part_of_speech', 'language', 'user',
        ] as $table) {
            $this->db->query('DROP TABLE IF EXISTS ' . $this->db->prefixTable($table));
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
