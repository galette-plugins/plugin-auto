<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\Updates;

use Galette\Updater\AbstractUpdater;
use GaletteAuto\PluginGaletteAuto;

use function Safe\file_get_contents;

/**
 * Galette Auto 1.2 upgrade script: pictures on disk only
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class UpgradeTo12 extends AbstractUpdater
{
    protected ?string $db_version = '1.2';

    /**
     * Main constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->setSqlScripts($this->db_version);
    }

    /**
     * Pre update instructions
     *
     * On MariaDB 12, tables older than 1.1 may have been recorded as 1.1 ones:
     * run the missed script first, while the pictures table it rebuilds exists.
     */
    protected function preUpdate(): bool
    {
        if ($this->zdb->isPostgres() || PluginGaletteAuto::hasNamedForeignKeys($this->zdb)) {
            return true;
        }
        return $this->installer->executeSql(
            $this->zdb,
            file_get_contents(__DIR__ . '/upgrade-to-1.1-mysql.sql') . "\n"
        );
    }

    /**
     * Update instructions
     *
     * Pictures are no longer stored in the database, whose table is dropped by the SQL script:
     * write those missing on disk first. On failure, the table is kept and update can be run again.
     */
    protected function update(): bool
    {
        return $this->restorePictures(
            AUTO_PREFIX . 'pictures',
            'id_car',
            GALETTE_PHOTOS_PATH . 'auto_photos/'
        );
    }
}
