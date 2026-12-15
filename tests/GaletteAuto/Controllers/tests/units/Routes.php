<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\Controllers\tests\units;

use Galette\Tests\GaletteRoutingTestCase;

/**
 * Plugin routes tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Routes extends GaletteRoutingTestCase
{
    protected int $seed = 20261216003512;
    protected bool $load_plugins = true;

    /**
     * Routes are collected from controllers attributes
     */
    public function testRoutesFromAttributes(): void
    {
        $names = [];
        $public = [];
        foreach ($this->app->getRouteCollector()->getRoutes() as $route) {
            if (str_starts_with($route->getPattern(), '/plugins/auto/')) {
                $names[] = (string)$route->getName();
            }
            if ($route->getName() === 'publicVehiclesList') {
                $public[] = $route->getPattern();
            }
        }

        $expected = [
            'ajaxModels',
            'autoPreferences',
            'batch-vehicleslist',
            'bodiesList',
            'brandsList',
            'colorsList',
            'doModelAdd',
            'doModelEdit',
            'doPropertyAdd',
            'doPropertyEdit',
            'doRemoveModel',
            'doRemoveProperty',
            'doRemoveVehicle',
            'doVehicleAdd',
            'doVehicleEdit',
            'finitionsList',
            'memberVehiclesList',
            'modelAdd',
            'modelEdit',
            'modelsFilter',
            'modelsList',
            'myVehiclesList',
            'propertyAdd',
            'propertyEdit',
            'propertyFilter',
            'propertyShow',
            'publicVehiclesList',
            'removeModel',
            'removeModels',
            'removeProperty',
            'removeVehicle',
            'removeVehicles',
            'statesList',
            'storeAutoPreferences',
            'transmissionsList',
            'vehicleAdd',
            'vehicleEdit',
            'vehicleHistory',
            'vehiclePhoto',
            'vehiclesFilter',
            'vehiclesList',
        ];
        sort($names);
        $this->assertSame($expected, $names);
        $this->assertSame(['/plugins/auto/public/vehicles[/{option:page|order}/{value:\\d+}]'], $public);
    }
}
