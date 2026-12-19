<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\tests\units;

use Galette\Core\Plugins\FixturesContext;
use Galette\Tests\GaletteTestCase;

/**
 * Fixtures tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Fixtures extends GaletteTestCase
{
    protected int $seed = 20261004140000;
    protected bool $load_plugins = true;

    protected \Galette\Core\Plugins $plugins;

    /**
     * Set up tests
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->plugins = $this->container->get(\Galette\Core\Plugins::class);
        //start without the vehicle types the plugin creates on install or upgrade;
        //removed in the test transaction, they are back once it is rolled back
        $this->zdb->execute($this->zdb->delete(AUTO_PREFIX . \GaletteAuto\VehicleType::FIELDS_TABLE));
        $this->zdb->execute($this->zdb->delete(AUTO_PREFIX . \GaletteAuto\VehicleType::TABLE));
    }

    /**
     * Count rows of a plugin table
     *
     * @param string $table Table name, without prefixes
     */
    private function countRows(string $table): int
    {
        return $this->zdb->execute($this->zdb->select(AUTO_PREFIX . $table))->count();
    }

    /**
     * Get stored vehicles photos
     *
     * @return list<string>
     */
    private function getStoredPhotos(): array
    {
        return \Safe\glob(GALETTE_PHOTOS_PATH . '/auto_photos/*.jpg');
    }

    /**
     * Test seeding and cleaning fixtures
     */
    public function testFixtures(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $this->logSuperAdmin();

        //a value fixtures also use, that must be kept
        $color = new \GaletteAuto\Color($this->zdb);
        $color->setValue('Rouge');
        $color->store(new: true);
        $colors = $this->countRows(\GaletteAuto\Color::TABLE);

        $context = new FixturesContext(
            zdb: $this->zdb,
            login: $this->login,
            preferences: $this->preferences,
            history: $this->history,
            plugins: $this->plugins,
            members: ['one' => $member_one->id, 'two' => $member_two->id]
        );

        $fixtures = $this->container->make(\GaletteAuto\Fixtures::class);
        $this->assertSame('Created 27 vehicles', $fixtures->seedFixtures($context));
        $this->assertSame(27, $this->countRows(\GaletteAuto\Auto::TABLE));
        //types come with their fields; two-wheelers have no body
        $select = $this->zdb->select(AUTO_PREFIX . \GaletteAuto\VehicleType::TABLE)->where(['type' => 'Mobylette']);
        $moped = new \GaletteAuto\VehicleType(
            $this->zdb,
            (int)$this->zdb->execute($select)->current()[\GaletteAuto\VehicleType::PK]
        );
        $this->assertTrue($moped->isHidden('body'));
        $this->assertTrue($moped->isRequired('name'));
        $select = $this->zdb->select(AUTO_PREFIX . \GaletteAuto\Auto::TABLE)->where([\GaletteAuto\VehicleType::PK => $moped->getId()]);
        $mopeds = $this->zdb->execute($select)->toArray();
        $this->assertCount(3, $mopeds);
        $this->assertSame([null], array_unique(array_column($mopeds, \GaletteAuto\Body::PK)));
        //frame number is for two-wheelers, technical inspection is not for mopeds
        $names = $moped->getDynamicFieldsNames();
        $this->assertCount(6, $names);
        $this->assertTrue($moped->isRequired((string)array_search('Numéro de cadre', $names, strict: true)));
        $this->assertTrue($moped->isHidden((string)array_search('Prochain contrôle technique', $names, strict: true)));
        $select = $this->zdb->select(\Galette\Entity\DynamicFieldsHandle::TABLE, 'v')
            ->join(['f' => PREFIX_DB . \Galette\DynamicFields\DynamicField::TABLE], 'f.field_id = v.field_id', ['field_name'])
            ->where(['v.field_form' => \GaletteAuto\Auto::DYNAMIC_FORM, 'v.item_id' => (int)$mopeds[0][\GaletteAuto\Auto::PK]]);
        $stored = array_count_values(array_column($this->zdb->execute($select)->toArray(), 'field_name'));
        $this->assertSame(1, $stored['Numéro de cadre']);
        $this->assertSame(3, $stored['Travaux effectués']);
        $this->assertArrayNotHasKey('Prochain contrôle technique', $stored);
        //existing value is reused
        $select = $this->zdb->select(AUTO_PREFIX . \GaletteAuto\Color::TABLE)->where(['color' => 'Rouge']);
        $this->assertSame(1, $this->zdb->execute($select)->count());

        //vehicles are owned by context members, added before today
        $today = date('Y-m-d');
        foreach ($this->zdb->execute($this->zdb->select(AUTO_PREFIX . \GaletteAuto\Auto::TABLE)) as $row) {
            $this->assertContains((int)$row['id_adh'], [$member_one->id, $member_two->id]);
            $this->assertLessThan($today, $row['car_creation_date']);
        }

        //one history entry per vehicle, and a former owner for two of them
        $this->assertSame(29, $this->countRows(\GaletteAuto\History::TABLE));
        $select = $this->zdb->select(AUTO_PREFIX . \GaletteAuto\History::TABLE);
        $select->where->lessThan('history_date', $today);
        $this->assertSame(29, $this->zdb->execute($select)->count());

        //some of them have a photo, shipped ones are still there
        $photos = \Safe\glob(dirname(__DIR__, 4) . '/fixtures/photos/*.jpg');
        $this->assertCount(9, $photos);
        $this->assertCount(9, $this->getStoredPhotos());

        $fixtures->cleanFixtures($context);
        $this->assertSame([], $this->getStoredPhotos());
        $this->assertSame(0, $this->countRows(\GaletteAuto\Auto::TABLE));
        $this->assertSame(0, $this->countRows(\GaletteAuto\History::TABLE));
        $this->assertSame(0, $this->countRows(\GaletteAuto\Model::TABLE));
        $this->assertSame(0, $this->countRows(\GaletteAuto\Brand::TABLE));
        $this->assertSame(0, $this->countRows(\GaletteAuto\Body::TABLE));
        $this->assertSame(0, $this->countRows(\GaletteAuto\VehicleType::TABLE));
        foreach ([\Galette\DynamicFields\DynamicField::TABLE, \Galette\Entity\DynamicFieldsHandle::TABLE] as $table) {
            $select = $this->zdb->select($table)->where(['field_form' => \GaletteAuto\Auto::DYNAMIC_FORM]);
            $this->assertCount(0, $this->zdb->execute($select));
        }
        //color that existed before seeding is gone as well: nothing tells it from a fixture one
        $this->assertSame($colors - 1, $this->countRows(\GaletteAuto\Color::TABLE));
    }

    /**
     * Nothing is created without members
     */
    public function testNoMembers(): void
    {
        $this->logSuperAdmin();
        $context = new FixturesContext(
            zdb: $this->zdb,
            login: $this->login,
            preferences: $this->preferences,
            history: $this->history,
            plugins: $this->plugins
        );
        $this->assertSame('No member to give vehicles to', ($this->container->make(\GaletteAuto\Fixtures::class))->seedFixtures($context));
        $this->assertSame(0, $this->countRows(\GaletteAuto\Auto::TABLE));
    }
}
