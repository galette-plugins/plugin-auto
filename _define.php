<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

use Galette\Core\Plugins\PluginDefinition;

return new PluginDefinition(
    name: 'Galette Auto',                      //Name
    desc: 'Plugin to manage Automobile clubs', //Short description
    author: 'Johan Cwiklinski',                //Author
    version: '2.3.0',                          //Version
    compver: '1.4.0',                          //Galette compatible version
    route: 'auto',                             //routing name
    date: '2026-10-03',                        //Release date
    acls: [                                    //routes permissions
        'vehiclesList'      => 'auto:manage',
        'memberVehiclesList' => 'auto:manage',
        'myVehiclesList'    => 'member',
        'vehiclesFilter'    => 'member',
        'vehicleAdd'        => 'member',
        'vehicleEdit'       => 'member',
        'ajaxModels'        => 'member',
        'doVehicleAdd'      => 'member',
        'doVehicleEdit'     => 'member',
        'batch-vehicleslist' => 'member',
        'removeVehicle'     => 'member',
        'removeVehicles'    => 'member',
        'doRemoveVehicle'   => 'member',
        'vehicleHistory'    => 'member',
        'modelsList'        => 'auto:models',
        'modelsFilter'      => 'auto:models',
        'modelEdit'         => 'auto:models',
        'modelAdd'          => 'auto:models',
        'doModelEdit'       => 'auto:models',
        'doModelAdd'        => 'auto:models',
        'removeModel'       => 'auto:configure',
        'removeModels'      => 'auto:configure',
        'doRemoveModel'     => 'auto:configure',
        'brandsList'        => 'auto:configure',
        'colorsList'        => 'auto:configure',
        'statesList'        => 'auto:configure',
        'finitionsList'     => 'auto:configure',
        'bodiesList'        => 'auto:configure',
        'transmissionsList' => 'auto:configure',
        'propertyAdd'       => 'auto:configure',
        'propertyEdit'      => 'auto:configure',
        'doPropertyAdd'     => 'auto:configure',
        'doPropertyEdit'    => 'auto:configure',
        'propertyShow'      => 'auto:configure',
        'propertyFilter'    => 'auto:configure',
        'removeProperty'    => 'auto:configure',
        'doRemoveProperty'  => 'auto:configure',
        'autoPreferences'   => 'admin',
        'storeAutoPreferences' => 'admin'
    ],
    dbver: 1.2
);
