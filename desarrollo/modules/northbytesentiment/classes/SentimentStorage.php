<?php

/**

- Persistencia del módulo northbytesentiment (AP04 Northbyte).
- Sin credenciales: usa la conexión de PrestaShop (Db).

 */

if (!defined('_PS_VERSION_')) {

    exit;

}

class SentimentStorage

{

    public const TABLE = 'northbytesentiment';

    public const STATUS_CAPTURED  = 'captured';

    public const STATUS_ANALYZED  = 'analyzed';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ERROR     = 'error';

    public const MAX_TEXT      = 500;

    public const MAX_REPLY     = 200;

    public const MAX_SENTIMENT = 32;

    public const MAX_ERROR     = 255;

    /** Crea la tabla (idempotente). Usar desde install(). */

    public static function createTable(): bool

    {

        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (

            `id_capture` INT UNSIGNED NOT NULL AUTO_INCREMENT,

            `source_type` VARCHAR(32) NOT NULL,

            `source_id` INT UNSIGNED NOT NULL,

            `product_id` INT UNSIGNED NOT NULL,

            `text_content` VARCHAR(' . self::MAX_TEXT . ') NOT NULL,

            `sentiment` VARCHAR(' . self::MAX_SENTIMENT . ') DEFAULT NULL,

            `generated_reply` VARCHAR(' . self::MAX_REPLY . ') DEFAULT NULL,

            `status` ENUM(\'captured\',\'analyzed\',\'published\',\'error\') NOT NULL DEFAULT \'captured\',

            `error_message` VARCHAR(' . self::MAX_ERROR . ') DEFAULT NULL,

            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

            PRIMARY KEY (`id_capture`),

            UNIQUE KEY `uniq_source` (`source_type`, `source_id`),

            KEY `idx_product_status` (`product_id`, `status`)

        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        return (bool) Db::getInstance()->execute($sql);

    }

    /** Elimina la tabla. NO llamar en uninstall() salvo que queráis borrar datos. */

    public static function dropTable(): bool

    {

        return (bool) Db::getInstance()->execute(

            'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`'

        );

    }

    /**

-

* Guarda el texto capturado. Devuelve id_capture, o 0 si falla.
* Duplicado (mismo source_type + source_id): devuelve el id existente sin crear otro.

     */

    public static function saveCapturedText(

        string $sourceType,

        int $sourceId,

        int $productId,

        string $text

    ): int {

        $text = mb_substr(trim($text), 0, self::MAX_TEXT);

        $sourceType = mb_substr(trim($sourceType), 0, 32);

        if ($text === '' || $sourceType === '' || $sourceId <= 0 || $productId <= 0) {

            return 0;

        }

        $sql = 'INSERT INTO `' . _DB_PREFIX_ . self::TABLE . '`

                (`source_type`, `source_id`, `product_id`, `text_content`, `status`)

                VALUES (\'' . pSQL($sourceType) . '\', ' . (int) $sourceId . ', '

                . (int) $productId . ', \'' . pSQL($text) . '\', \'' . self::STATUS_CAPTURED . '\')

                ON DUPLICATE KEY UPDATE `id_capture` = LAST_INSERT_ID(`id_capture`)';

        if (!Db::getInstance()->execute($sql)) {

            self::log('saveCapturedText falló: ' . Db::getInstance()->getMsgError());

            return 0;

        }

        return (int) Db::getInstance()->Insert_ID();

    }

    /** Guarda sentimiento y respuesta (estado -> analyzed). No toca registros ya publicados. */

    public static function saveAiResult(int $captureId, string $sentiment, string $reply): bool

    {

        $sentiment = mb_substr(trim($sentiment), 0, self::MAX_SENTIMENT);

        $reply = mb_substr(trim($reply), 0, self::MAX_REPLY);

        if ($captureId <= 0 || $sentiment === '' || $reply === '') {

            return false;

        }

        $ok = Db::getInstance()->execute(

            'UPDATE `' . _DB_PREFIX_ . self::TABLE . '`

             SET `sentiment` = \'' . pSQL($sentiment) . '\',

                 `generated_reply` = \'' . pSQL($reply) . '\',

                 `status` = \'' . self::STATUS_ANALYZED . '\',

                 `error_message` = NULL

             WHERE `id_capture` = ' . (int) $captureId . '

               AND `status` <> \'' . self::STATUS_PUBLISHED . '\''

        );

        return $ok && Db::getInstance()->Affected_Rows() > 0;

    }

    /** Marca como publicado. Solo desde 'analyzed'. */

    public static function markPublished(int $captureId): bool

    {

        if ($captureId <= 0) {

            return false;

        }

        $ok = Db::getInstance()->execute(

            'UPDATE `' . _DB_PREFIX_ . self::TABLE . '`

             SET `status` = \'' . self::STATUS_PUBLISHED . '\'

             WHERE `id_capture` = ' . (int) $captureId . '

               AND `status` = \'' . self::STATUS_ANALYZED . '\''

        );

        return $ok && Db::getInstance()->Affected_Rows() > 0;

    }

    /** Registra un fallo sin borrar texto/sentimiento/respuesta. */

    public static function markFailed(int $captureId, string $reason): bool

    {

        if ($captureId <= 0) {

            return false;

        }

        $reason = mb_substr(trim($reason), 0, self::MAX_ERROR);

        $ok = Db::getInstance()->execute(

            'UPDATE `' . _DB_PREFIX_ . self::TABLE . '`

             SET `status` = \'' . self::STATUS_ERROR . '\',

                 `error_message` = \'' . pSQL($reason) . '\'

             WHERE `id_capture` = ' . (int) $captureId

        );

        return $ok && Db::getInstance()->Affected_Rows() > 0;

    }

    /** Respuestas publicadas de un producto, más recientes primero. */

    public static function getPublishedByProduct(int $productId): array

    {

        if ($productId <= 0) {

            return [];

        }

        $rows = Db::getInstance()->executeS(

            'SELECT `id_capture`, `source_type`, `source_id`, `sentiment`,

                    `generated_reply`, `updated_at`

             FROM `' . _DB_PREFIX_ . self::TABLE . '`

             WHERE `product_id` = ' . (int) $productId . '

               AND `status` = \'' . self::STATUS_PUBLISHED . '\'

             ORDER BY `updated_at` DESC'

        );

        return is_array($rows) ? $rows : [];

    }

    private static function log(string $msg): void

    {

        PrestaShopLogger::addLog('[northbytesentiment] ' . $msg, 3);

    }

}
