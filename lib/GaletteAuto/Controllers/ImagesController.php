<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2027 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\Controllers;

use Galette\Controllers\Attributes\Route;
use Galette\Controllers\ImagesController as GImagesController;
use Galette\Core\PictureSize;
use GaletteAuto\Picture;
use GaletteAuto\Repository\Vehicles;
use GaletteAuto\VehicleAccess;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

/**
 * Galette Auto images controller
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class ImagesController extends GImagesController
{
    /**
     * Vehicle photo
     *
     * @param ?int    $id   Vehicle id
     * @param ?string $size Requested size; the displayed one when missing
     */
    #[Route(
        name: 'vehiclePhoto',
        pattern: '/vehicle/photo[/{id:\d+}[/{size:thumb|thumb2x|full}]]',
        requiresAuth: false
    )]
    public function vehiclePhoto(Request $request, Response $response, ?int $id = null, ?string $size = null): Response
    {
        $access = $this->factory->make(VehicleAccess::class);
        $owner = $id === null ? null : $this->factory->make(Vehicles::class)->getOwners([$id])[$id] ?? null;
        $can_manage = $owner !== null && $access->canManageMember($owner);

        if ($owner === null || (!$can_manage && !$access->canViewVehicles())) {
            //no such vehicle, or not allowed: serve default picture
            $id = null;
        }
        $picture = new Picture($id);

        $size = PictureSize::tryFrom((string)$size) ?? PictureSize::Thumb;
        if (!$can_manage) {
            //the stored photo is for those who manage the vehicle, the public page shows smaller ones
            if ($size === PictureSize::Full) {
                $size = PictureSize::Thumb2x;
            }
            //not even when its smaller version cannot be made
            if (!$picture->fitsIn($size) && $picture->getPath($size) === $picture->getPath()) {
                $picture = new Picture();
            }
        }

        return $this->sendResponse(
            response: $response,
            picture: $picture,
            size: $size,
            request: $request
        );
    }
}
