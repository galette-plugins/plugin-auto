<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\tests\units;

use Galette\Tests\GaletteTestCase;

/**
 * Model tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Model extends GaletteTestCase
{
    protected int $seed = 20240130141727;

    /**
     * Test add and update
     */
    public function testCrud(): void
    {
        $brand = new \GaletteAuto\Brand($this->zdb);
        //Add new brand
        $brand->setValue('Audi');
        $brand->store(new: true);
        $first_brand_id = $brand->getId();

        //add another brand
        $brand = new \GaletteAuto\Brand($this->zdb);
        $brand->setValue('Mercedes');
        $brand->store(new: true);
        $second_brand_id = $brand->getId();

        $brands = new \GaletteAuto\Repository\Properties(
            zdb: $this->zdb,
            preferences: $this->preferences,
            login: $this->login,
            class: \GaletteAuto\Brand::class
        );
        $this->assertCount(2, $brands->getList());

        $models = new \GaletteAuto\Repository\Models(
            zdb: $this->zdb,
            preferences: $this->preferences,
            login: $this->login,
            filters: new \GaletteAuto\Filters\ModelsList($this->preferences)
        );
        $this->assertCount(0, $models->getList());

        $model = new \GaletteAuto\Model($this->zdb);
        $data = [];
        $this->assertFalse($model->check($data));
        $this->assertSame(
            [
                "- You must select a brand!",
                "- You must provide a value!"
            ],
            $model->getErrors()
        );

        $data = [
            'model' => 'A3'
        ];
        $this->assertFalse($model->check($data));
        $this->assertSame(
            [
                "- You must select a brand!"
            ],
            $model->getErrors()
        );

        $data = [
            'brand' => $first_brand_id
        ];
        $this->assertFalse($model->check($data));
        $this->assertSame(
            [
                "- You must provide a value!"
            ],
            $model->getErrors()
        );

        $data = [
            'model' => 'A3',
            'brand' => $first_brand_id,
        ];
        $this->assertTrue($model->check($data));
        $model->store(new: true);

        $this->assertCount(1, $models->getList());
        $this->assertCount(1, $models->getList($first_brand_id));
        $this->assertCount(0, $models->getList($second_brand_id));

        $model = new \GaletteAuto\Model($this->zdb);
        $data = [
            'model' => 'A',
            'brand' => $first_brand_id,
        ];
        $this->assertTrue($model->check($data));
        $model->store(new: true);
        $id_model = $model->getId();

        $this->assertCount(2, $models->getList());

        $data = [
            'model' => 'A5',
            'brand' => $first_brand_id
        ];
        $this->assertTrue($model->check($data));
        $model->store();

        $this->assertCount(2, $models->getList());
        $this->assertCount(2, $models->getList($first_brand_id));
        $this->assertCount(0, $models->getList($second_brand_id));

        $model = new \GaletteAuto\Model($this->zdb);
        $data = [
            'model' => 'Class S',
            'brand' => $second_brand_id,
        ];
        $this->assertTrue($model->check($data));
        $model->store(new: true);

        $this->assertCount(3, $models->getList());
        $this->assertSame(3, $models->getCount());
        $this->assertCount(2, $models->getList($first_brand_id));
        //count follows the brand filter
        $this->assertSame(2, $models->getCount());
        $this->assertCount(1, $models->getList($second_brand_id));
        $this->assertSame(1, $models->getCount());

        $models->remove([$id_model]);

        $this->assertCount(2, $models->getList());
        $this->assertCount(1, $models->getList($first_brand_id));
        $this->assertCount(1, $models->getList($second_brand_id));
    }

    /**
     * Test load error
     */
    public function testLoadError(): void
    {
        $brand = new \GaletteAuto\Model($this->zdb);
        $this->expectNoLogEntry();
        $this->assertFalse($brand->load(999));
        $this->expectLogEntry(
            \Analog\Analog::ERROR,
            '[GaletteAuto\Model] Cannot load model #999 | Model not found'
        );
    }
}
