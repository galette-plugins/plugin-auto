<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2027 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\Controllers\tests\units;

use Analog\Analog;
use Galette\Entity\Adherent;
use Galette\Tests\GaletteRoutingTestCase;
use GaletteAuto\Auto;
use GaletteAuto\Filters\AutosList;

/**
 * Vehicles controller tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Controller extends GaletteRoutingTestCase
{
    protected int $seed = 20260925101512;
    protected bool $load_plugins = true;

    /** @var array<string, int> */
    private array $props = [];

    /**
     * Set up tests
     */
    public function setUp(): void
    {
        parent::setUp();

        $values = [
            'body' => 'Berline',
            'color' => 'Grey',
            'finition' => 'Standard',
            'state' => 'Correct',
            'transmission' => 'Manual',
            'brand' => 'Peugeot',
        ];
        foreach ($values as $property => $value) {
            $class = '\GaletteAuto\\' . ucfirst($property);
            $object = new $class($this->zdb);
            $object->setValue($value);
            $object->store(true);
            $this->props[$property] = $object->getId();
        }

        $model = new \GaletteAuto\Model($this->zdb);
        $this->assertTrue($model->check(['model' => '307', 'brand' => $this->props['brand']]));
        $model->store(new: true);
        $this->props['model'] = $model->getId();
    }

    /**
     * Cleanup after each test method
     */
    public function tearDown(): void
    {
        $this->login->logout();
        parent::tearDown();
    }

    /**
     * Create a vehicle, bypassing controller
     *
     * @param int    $id_adh Owner ID
     * @param string $name   Vehicle name
     */
    private function createVehicle(int $id_adh, string $name = 'Titine'): int
    {
        $insert = $this->zdb->insert(AUTO_PREFIX . Auto::TABLE);
        $insert->values([
            'car_name' => $name,
            'car_registration' => 'GA-123-TE',
            'car_first_registration_date' => '2001-02-12',
            'car_first_circulation_date' => '2001-02-13',
            'car_creation_date' => date('Y-m-d'),
            'car_fuel' => Auto::FUEL_DIESEL,
            \GaletteAuto\Color::PK => $this->props['color'],
            \GaletteAuto\Body::PK => $this->props['body'],
            \GaletteAuto\State::PK => $this->props['state'],
            \GaletteAuto\Transmission::PK => $this->props['transmission'],
            \GaletteAuto\Finition::PK => $this->props['finition'],
            \GaletteAuto\Model::PK => $this->props['model'],
            Adherent::PK => $id_adh,
        ]);
        $this->zdb->execute($insert);

        $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE);
        $select->columns([Auto::PK])->where(['car_name' => $name])->order(Auto::PK . ' DESC')->limit(1);
        return (int)$this->zdb->execute($select)->current()[Auto::PK];
    }

    /**
     * Get vehicle name from database
     *
     * @param int $car_id Vehicle ID
     */
    private function getVehicleName(int $car_id): string
    {
        $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE);
        $select->where([Auto::PK => $car_id]);
        return $this->zdb->execute($select)->current()['car_name'];
    }

    /**
     * Build vehicle store request
     *
     * @param array<string,mixed> $data   Posted data
     * @param ?int                $car_id Vehicle ID, null for a new one
     */
    private function storeRequest(array $data, ?int $car_id = null): \Slim\Psr7\Request
    {
        $request = $car_id === null
            ? $this->createRequest('doVehicleAdd', [], 'POST')
            : $this->createRequest('doVehicleEdit', ['id' => (string)$car_id], 'POST');
        return $request->withParsedBody(
            $data + [
                'registration' => 'GA-456-TE',
                'name' => 'Changed',
                'first_registration_date' => '2001-02-12',
                'first_circulation_date' => '2001-02-13',
                'fuel' => (string)Auto::FUEL_PETROL,
                'model' => (string)$this->props['model'],
                'color' => (string)$this->props['color'],
                'body' => (string)$this->props['body'],
                'finition' => (string)$this->props['finition'],
                'state' => (string)$this->props['state'],
                'transmission' => (string)$this->props['transmission'],
            ]
        );
    }

    /**
     * Log in given member
     *
     * @param array<string,mixed> $mdata Member data
     */
    private function logMember(array $mdata): void
    {
        $this->assertTrue($this->login->login($mdata['login_adh'], $mdata['mdp_adh']));
    }

    /**
     * Make member two manager of a group
     *
     * @param Adherent[] $members Group members
     */
    private function makeMemberTwoManager(array $members): void
    {
        $group = $this->container->make(\Galette\Entity\Group::class);
        $group->setName('Auto group');
        $this->assertTrue($group->store());
        $this->assertTrue($group->setManagers([$this->getMemberTwo()]));
        $this->assertTrue($group->setMembers($members));
    }

    /**
     * Assert access has been refused by the controller
     *
     * @param \Psr\Http\Message\ResponseInterface $test_response Response
     * @param string                              $log           Expected log message
     */
    private function expectAccessDenied(\Psr\Http\Message\ResponseInterface $test_response, string $log): void
    {
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('myVehiclesList')]],
            $test_response->getHeaders()
        );
        $this->assertSame(301, $test_response->getStatusCode());
        $this->expectFlashData(['error_detected' => ['You do not have enough privileges.']]);
        $this->expectLogEntry(Analog::WARNING, $log);
        $this->expectNoLogEntry();
    }

    /**
     * A group manager cannot list vehicles of a member outside its groups
     */
    public function testManagerCannotListOtherMemberVehicles(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $this->makeMemberTwoManager([$member_two]);

        $this->logMember($this->dataAdherentTwo());
        $request = $this->createRequest('memberVehiclesList', ['id' => (string)$member_one->id]);
        $this->expectAccessDenied(
            $this->app->handle($request),
            'Trying to list vehicles of member #' . $member_one->id
        );
    }

    /**
     * A group manager can list vehicles of a member of its groups
     */
    public function testManagerListsManagedMemberVehicles(): void
    {
        $member_one = $this->getMemberOne();
        $this->makeMemberTwoManager([$member_one]);
        $this->createVehicle($member_one->id);

        $this->logMember($this->dataAdherentTwo());
        $request = $this->createRequest('memberVehiclesList', ['id' => (string)$member_one->id]);
        $test_response = $this->app->handle($request);
        $this->expectOK($test_response);
        $this->assertStringContainsString('Titine', (string)$test_response->getBody());
    }

    /**
     * A member cannot edit the vehicle of another member
     */
    public function testMemberCannotShowOtherVehicle(): void
    {
        $car_id = $this->createVehicle($this->getMemberOne()->id);
        $this->getMemberTwo();

        $this->logMember($this->dataAdherentTwo());
        $request = $this->createRequest('vehicleEdit', ['id' => (string)$car_id]);
        $this->expectAccessDenied(
            $this->app->handle($request),
            'Trying to edit vehicle #' . $car_id
        );
    }

    /**
     * An owner can edit its vehicle
     */
    public function testOwnerShowsVehicle(): void
    {
        $car_id = $this->createVehicle($this->getMemberOne()->id);

        $this->logMember($this->dataAdherentOne());
        $request = $this->createRequest('vehicleEdit', ['id' => (string)$car_id]);
        $test_response = $this->app->handle($request);
        $this->expectOK($test_response);
        $this->assertStringContainsString('Titine', (string)$test_response->getBody());
    }

    /**
     * Editing a vehicle that does not exist is refused
     */
    public function testShowMissingVehicle(): void
    {
        $this->logSuperAdmin();
        $request = $this->createRequest('vehicleEdit', ['id' => '999999']);
        $test_response = $this->app->handle($request);
        $this->expectLogEntry(Analog::ERROR, 'Cannot load vehicle #999999 |');
        $this->expectAccessDenied($test_response, 'Trying to edit vehicle #999999');
    }

    /**
     * A member cannot show history of the vehicle of another member
     */
    public function testMemberCannotShowOtherVehicleHistory(): void
    {
        $car_id = $this->createVehicle($this->getMemberOne()->id);
        $this->getMemberTwo();

        $this->logMember($this->dataAdherentTwo());
        $request = $this->createRequest('vehicleHistory', ['id' => (string)$car_id]);
        $this->expectAccessDenied(
            $this->app->handle($request),
            'Trying to show history of vehicle #' . $car_id
        );
    }

    /**
     * A member cannot get the removal confirmation of the vehicle of another member
     */
    public function testMemberCannotConfirmOtherVehicleRemoval(): void
    {
        $car_id = $this->createVehicle($this->getMemberOne()->id);
        $this->getMemberTwo();

        $this->logMember($this->dataAdherentTwo());
        $request = $this->createRequest('removeVehicle', ['id' => (string)$car_id]);
        $this->expectAccessDenied(
            $this->app->handle($request),
            'Trying to remove vehicle #' . $car_id
        );
    }

    /**
     * Every vehicle of a batch removal is checked, not only the first one
     */
    public function testMemberCannotConfirmBatchRemovalWithOtherVehicle(): void
    {
        $member_two = $this->getMemberTwo();
        $own_id = $this->createVehicle($member_two->id, 'Mine');
        $other_id = $this->createVehicle($this->getMemberOne()->id);

        $this->logMember($this->dataAdherentTwo());
        $request = $this->createRequest('removeVehicles', [], 'POST');
        $request = $request->withParsedBody(['entries_sel' => [(string)$own_id, (string)$other_id]]);
        $this->expectAccessDenied(
            $this->app->handle($request),
            'Trying to remove vehicles #' . $own_id . ', #' . $other_id
        );

        //own vehicles only is fine
        $request = $this->createRequest('removeVehicles', [], 'POST');
        $request = $request->withParsedBody(['entries_sel' => [(string)$own_id]]);
        $this->expectOK($this->app->handle($request));
    }

    /**
     * A member cannot modify the vehicle of another member
     */
    public function testMemberCannotStoreOtherVehicle(): void
    {
        $car_id = $this->createVehicle($this->getMemberOne()->id);
        $this->getMemberTwo();

        $this->logMember($this->dataAdherentTwo());
        $this->expectAccessDenied(
            $this->app->handle($this->storeRequest([], $car_id)),
            'Trying to store vehicle #' . $car_id
        );
        $this->assertSame('Titine', $this->getVehicleName($car_id));
    }

    /**
     * Stored vehicle is the one from the route, not the posted one
     */
    public function testStoreUsesRouteVehicle(): void
    {
        $member_two = $this->getMemberTwo();
        $own_id = $this->createVehicle($member_two->id, 'Mine');
        $other_id = $this->createVehicle($this->getMemberOne()->id);

        $this->logMember($this->dataAdherentTwo());
        $test_response = $this->app->handle(
            $this->storeRequest([Auto::PK => (string)$other_id], $own_id)
        );
        $this->assertSame(301, $test_response->getStatusCode());
        $this->expectFlashData(['success_detected' => ['Vehicle has been saved!']]);
        $this->assertSame('Titine', $this->getVehicleName($other_id));
        $this->assertSame('Changed', $this->getVehicleName($own_id));
    }

    /**
     * Count vehicles in database
     */
    private function countVehicles(): int
    {
        $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE);
        return $this->zdb->execute($select)->count();
    }

    /**
     * A member cannot remove the vehicle of another member
     */
    public function testMemberCannotRemoveOtherVehicle(): void
    {
        $member_two = $this->getMemberTwo();
        $own_id = $this->createVehicle($member_two->id, 'Mine');
        $other_id = $this->createVehicle($this->getMemberOne()->id);
        $this->storePicture($own_id);
        $this->storePicture($other_id);
        $own_file = GALETTE_PHOTOS_PATH . '/auto_photos/' . $own_id . '.png';
        $other_file = GALETTE_PHOTOS_PATH . '/auto_photos/' . $other_id . '.png';

        $this->logMember($this->dataAdherentTwo());
        $request = $this->createRequest('doRemoveVehicle', [], 'POST')->withParsedBody([
            'id' => [(string)$own_id, (string)$other_id],
            'confirm' => '1',
            'redirect_uri' => $this->routeparser->urlFor('myVehiclesList'),
        ]);
        $this->expectAccessDenied(
            $this->app->handle($request),
            'Trying to remove vehicles #' . $own_id . ', #' . $other_id
        );
        $this->assertSame(2, $this->countVehicles());
        $this->assertFileExists($own_file);

        //own vehicle can be removed
        $request = $this->createRequest('doRemoveVehicle', ['id' => (string)$own_id], 'POST')->withParsedBody([
            'id' => (string)$own_id,
            'confirm' => '1',
            'redirect_uri' => $this->routeparser->urlFor('myVehiclesList'),
        ]);
        $test_response = $this->app->handle($request);
        $this->assertSame(301, $test_response->getStatusCode());
        $this->expectFlashData(['success_detected' => ['1 vehicles have been successfully deleted.']]);
        $this->assertSame(1, $this->countVehicles());
        //its picture goes along
        $this->assertFileDoesNotExist($own_file);
        $this->assertFileExists($other_file);
        unlink($other_file);
    }

    /**
     * Get vehicle owner from database
     *
     * @param ?int $car_id Vehicle ID, last one if null
     */
    private function getVehicleOwner(?int $car_id = null): int
    {
        $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE);
        if ($car_id !== null) {
            $select->where([Auto::PK => $car_id]);
        } else {
            $select->order(Auto::PK . ' DESC')->limit(1);
        }
        return (int)$this->zdb->execute($select)->current()[Adherent::PK];
    }

    /**
     * A simple member always creates vehicles for itself
     */
    public function testMemberCreatesVehicleForItself(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();

        $this->logMember($this->dataAdherentOne());
        $test_response = $this->app->handle(
            $this->storeRequest(['owner_id' => (string)$member_two->id, 'change_owner' => '1'])
        );
        $this->assertSame(301, $test_response->getStatusCode());
        $this->expectFlashData(['success_detected' => ['Vehicle has been saved!']]);
        $this->assertSame(1, $this->countVehicles());
        $this->assertSame($member_one->id, $this->getVehicleOwner());
    }

    /**
     * A simple member cannot give its vehicle to another member
     */
    public function testMemberCannotChangeOwner(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $car_id = $this->createVehicle($member_one->id);

        $this->logMember($this->dataAdherentOne());
        $test_response = $this->app->handle(
            $this->storeRequest(['owner_id' => (string)$member_two->id, 'change_owner' => '1'], $car_id)
        );
        $this->assertSame(301, $test_response->getStatusCode());
        $this->expectFlashData(['success_detected' => ['Vehicle has been saved!']]);
        $this->assertSame($member_one->id, $this->getVehicleOwner($car_id));
    }

    /**
     * A group manager cannot attach a vehicle to a member outside its groups
     */
    public function testManagerCannotAttachToOtherMember(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $this->makeMemberTwoManager([$member_two]);

        $this->logMember($this->dataAdherentTwo());
        $test_response = $this->app->handle(
            $this->storeRequest(['owner_id' => (string)$member_one->id, 'change_owner' => '1'])
        );
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('vehicleAdd')]],
            $test_response->getHeaders()
        );
        $this->expectFlashData(['error_detected' => ['- you cannot attach this car to this member']]);
        $this->expectLogEntry(
            Analog::WARNING,
            'Trying to attach vehicle to member #' . $member_one->id . ' (user #' . $member_two->id . ')'
        );
        $this->assertSame(0, $this->countVehicles());
    }

    /**
     * A group manager can attach a vehicle to a member of its groups
     */
    public function testManagerAttachesToManagedMember(): void
    {
        $member_one = $this->getMemberOne();
        $this->makeMemberTwoManager([$member_one]);

        $this->logMember($this->dataAdherentTwo());
        $test_response = $this->app->handle(
            $this->storeRequest(['owner_id' => (string)$member_one->id, 'change_owner' => '1'])
        );
        $this->assertSame(301, $test_response->getStatusCode());
        $this->expectFlashData(['success_detected' => ['Vehicle has been saved!']]);
        $this->assertSame($member_one->id, $this->getVehicleOwner());
    }

    /**
     * Staff can change owner of a vehicle
     */
    public function testAdminChangesOwner(): void
    {
        $member_two = $this->getMemberTwo();
        $car_id = $this->createVehicle($this->getMemberOne()->id);

        $this->logSuperAdmin();
        $test_response = $this->app->handle(
            $this->storeRequest(['owner_id' => (string)$member_two->id, 'change_owner' => '1'], $car_id)
        );
        $this->assertSame(301, $test_response->getStatusCode());
        $this->expectFlashData(['success_detected' => ['Vehicle has been saved!']]);
        $this->assertSame($member_two->id, $this->getVehicleOwner($car_id));
    }

    /**
     * Store a picture for a vehicle, bypassing controller
     *
     * @param int $car_id Vehicle ID
     *
     * @return string Picture checksum
     */
    private function storePicture(int $car_id): string
    {
        $content = file_get_contents(GALETTE_ROOT . '../tests/fixtures/galette_pro.png');
        $dir = GALETTE_PHOTOS_PATH . '/auto_photos/';
        if (!is_dir($dir)) {
            mkdir($dir, 0o755, recursive: true);
        }
        file_put_contents($dir . $car_id . '.png', $content);
        return md5($content);
    }

    /**
     * Get vehicle photo checksum as current user
     *
     * The photo is asked at twice the size it is displayed at: small enough,
     * the stored one is served as is.
     *
     * @param int $car_id Vehicle ID
     */
    private function getPhoto(int $car_id): string
    {
        $request = $this->createRequest('vehiclePhoto', ['id' => (string)$car_id, 'size' => 'thumb2x']);
        $test_response = $this->app->handle($request);
        $this->assertSame(200, $test_response->getStatusCode());
        return md5((string)$test_response->getBody());
    }

    /**
     * Get the size of a vehicle photo, as current user
     *
     * @param int     $car_id Vehicle ID
     * @param ?string $size   Requested size
     *
     * @return array{int, int}
     */
    private function getPhotoSize(int $car_id, ?string $size = null): array
    {
        $args = ['id' => (string)$car_id];
        if ($size !== null) {
            $args['size'] = $size;
        }
        $test_response = $this->app->handle($this->createRequest('vehiclePhoto', $args));
        $this->assertSame(200, $test_response->getStatusCode());
        $this->assertSame('image/jpeg', $test_response->getHeaderLine('Content-Type'));
        [$width, $height] = \Safe\getimagesizefromstring((string)$test_response->getBody());
        return [$width, $height];
    }

    /**
     * Enable public pages, and set the visibility of the public vehicles page
     *
     * @param \Galette\Enums\PublicPageVisibility $page    Vehicles page visibility
     * @param \Galette\Enums\PublicPageVisibility $generic Default visibility
     */
    private function setPublicVehicles(
        \Galette\Enums\PublicPageVisibility $page,
        \Galette\Enums\PublicPageVisibility $generic = \Galette\Enums\PublicPageVisibility::Everyone
    ): void {
        $this->setRawPreference('pref_bool_publicpages', value: true);
        $this->setRawPreference('pref_publicpages_visibility_generic', $generic->value);
        $this->setRawPreference('pref_auto_publicpages_visibility_vehicles', $page->value);
    }

    /**
     * Vehicle photo is served to whoever may see the public vehicles page,
     * whatever its owner, and always to the owner and managers
     */
    public function testVehiclePhoto(): void
    {
        $default = md5_file(__DIR__ . '/../../../../../webroot/images/1f698.png');
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $car_id = $this->createVehicle($member_two->id);
        $content = $this->storePicture($car_id);
        $other_car_id = $this->createVehicle($member_one->id, 'Other');
        $other_content = $this->storePicture($other_car_id);
        $this->assertNotSame($default, $content);

        try {
            //public pages are disabled
            $this->assertSame($default, $this->getPhoto($car_id));
            $this->assertSame($default, $this->getPhoto($other_car_id));

            //another member
            $this->logMember($this->dataAdherentOne());
            $this->assertSame($default, $this->getPhoto($car_id));
            $this->login->logout();

            //owner
            $this->logMember($this->dataAdherentTwo());
            $this->assertSame($content, $this->getPhoto($car_id));
            $this->login->logout();

            //the page inherits a default visible to everyone: every photo is,
            //members kept out of the members list included
            $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Inherit);
            $this->assertSame($content, $this->getPhoto($car_id));
            $this->assertSame($other_content, $this->getPhoto($other_car_id));

            //its own visibility wins over the default one
            $this->setPublicVehicles(
                \Galette\Enums\PublicPageVisibility::Everyone,
                \Galette\Enums\PublicPageVisibility::Hidden
            );
            $this->assertSame($content, $this->getPhoto($car_id));

            $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::UpToDateMembers);
            $this->assertSame($default, $this->getPhoto($car_id));

            $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Hidden);
            $this->assertSame($default, $this->getPhoto($car_id));

            //owner and managers still get it
            $this->logMember($this->dataAdherentTwo());
            $this->assertSame($content, $this->getPhoto($car_id));
            $this->login->logout();
            $this->logSuperAdmin();
            $this->assertSame($content, $this->getPhoto($car_id));
            $this->expectNoLogEntry();
        } finally {
            foreach ([$car_id, $other_car_id] as $id) {
                $file = GALETTE_PHOTOS_PATH . '/auto_photos/' . $id . '.png';
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }
    }

    /**
     * Vehicle photo is served at the size it is displayed at, twice that size
     * for high density screens, and as it is stored to those who manage the vehicle
     */
    public function testVehiclePhotoSizes(): void
    {
        $member_two = $this->getMemberTwo();
        $car_id = $this->createVehicle($member_two->id);
        $dir = GALETTE_PHOTOS_PATH . '/auto_photos/';
        if (!is_dir($dir)) {
            \Safe\mkdir($dir, 0o755, recursive: true);
        }
        //800x400
        \Safe\copy(GALETTE_ROOT . '../tests/fake_image.jpg', $dir . $car_id . '.jpg');

        try {
            //owner
            $this->logMember($this->dataAdherentTwo());
            $this->assertSame([200, 100], $this->getPhotoSize($car_id));
            $this->assertSame([200, 100], $this->getPhotoSize($car_id, 'thumb'));
            $this->assertSame([400, 200], $this->getPhotoSize($car_id, 'thumb2x'));
            $this->assertSame([800, 400], $this->getPhotoSize($car_id, 'full'));
            $this->assertFileExists($dir . 'thumbs/' . $car_id . '_200.jpg');
            $this->assertFileExists($dir . 'thumbs/' . $car_id . '_400.jpg');

            //enlarged from the form, and sharper on high density screens
            $body = (string)$this->app->handle($this->createRequest('vehicleEdit', ['id' => (string)$car_id]))->getBody();
            $photo = $this->routeparser->urlFor('vehiclePhoto', ['id' => (string)$car_id]);
            $this->assertStringContainsString('<a href="' . $photo . '/full" class="fullimage"', $body);
            $this->assertStringContainsString('src="' . $photo . '" srcset="' . $photo . '/thumb2x 2x"', $body);
            $this->assertStringContainsString('width="200" height="100"', $body);
            $this->login->logout();

            //visitors of the public page get the sizes it displays
            $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Everyone);
            $this->assertSame([200, 100], $this->getPhotoSize($car_id));
            $this->assertSame([400, 200], $this->getPhotoSize($car_id, 'thumb2x'));
            $this->assertSame([400, 200], $this->getPhotoSize($car_id, 'full'));

            //nor do they get the stored photo when a smaller version cannot be made
            $blocker = $dir . 'thumbs/' . $car_id . '_400.jpg';
            \Safe\unlink($blocker);
            \Safe\mkdir($blocker);
            try {
                $response = $this->app->handle(
                    $this->createRequest('vehiclePhoto', ['id' => (string)$car_id, 'size' => 'full'])
                );
                $this->assertSame(
                    \Safe\file_get_contents((new \GaletteAuto\Picture())->getPath()),
                    (string)$response->getBody()
                );
                $this->expectLogEntry(\Analog\Analog::WARNING, 'Unable to make a smaller version of');
            } finally {
                \Safe\rmdir($blocker);
            }

            //smaller versions are removed with the vehicle
            $this->logMember($this->dataAdherentTwo());
            $request = $this->createRequest('doRemoveVehicle', ['id' => (string)$car_id], 'POST')->withParsedBody([
                'id' => (string)$car_id,
                'confirm' => '1',
                'redirect_uri' => $this->routeparser->urlFor('myVehiclesList'),
            ]);
            $this->assertSame(301, $this->app->handle($request)->getStatusCode());
            $this->expectFlashData(['success_detected' => ['1 vehicles have been successfully deleted.']]);
            $this->assertSame([], \Safe\glob($dir . 'thumbs/' . $car_id . '_*'));
            $this->assertFileDoesNotExist($dir . $car_id . '.jpg');
        } finally {
            foreach ([$dir . $car_id . '.jpg', ...\Safe\glob($dir . 'thumbs/' . $car_id . '_*')] as $file) {
                if (file_exists($file)) {
                    \Safe\unlink($file);
                }
            }
        }
    }

    /**
     * A photo the browser already has is not sent again, as long as it may be seen
     */
    public function testKnownVehiclePhotoIsNotSentAgain(): void
    {
        $car_id = $this->createVehicle($this->getMemberTwo()->id);
        $this->storePicture($car_id);
        $request = $this->createRequest('vehiclePhoto', ['id' => (string)$car_id]);

        try {
            $this->logMember($this->dataAdherentTwo());
            $response = $this->app->handle($request);
            $this->assertSame(200, $response->getStatusCode());
            $etag = $response->getHeaderLine('ETag');
            $this->assertNotSame('', $etag);

            $request = $request->withHeader('If-None-Match', $etag);
            $response = $this->app->handle($request);
            $this->assertSame(304, $response->getStatusCode());
            $this->assertSame('', (string)$response->getBody());

            //rights are checked again: visitors get the default picture
            $this->login->logout();
            $response = $this->app->handle($request);
            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame(
                \Safe\file_get_contents((new \GaletteAuto\Picture())->getPath()),
                (string)$response->getBody()
            );
        } finally {
            $dir = GALETTE_PHOTOS_PATH . '/auto_photos/';
            foreach ([$dir . $car_id . '.png', ...\Safe\glob($dir . 'thumbs/' . $car_id . '_*')] as $file) {
                \Safe\unlink($file);
            }
        }
    }

    /**
     * A photo that is not stored larger than it is displayed is not enlarged
     */
    public function testSmallVehiclePhotoIsNotEnlarged(): void
    {
        $member_two = $this->getMemberTwo();
        $car_id = $this->createVehicle($member_two->id);
        $dir = GALETTE_PHOTOS_PATH . '/auto_photos/';
        if (!is_dir($dir)) {
            \Safe\mkdir($dir, 0o755, recursive: true);
        }
        \Safe\imagepng(\Safe\imagecreatetruecolor(150, 100), $dir . $car_id . '.png');

        try {
            $this->logMember($this->dataAdherentTwo());
            $body = (string)$this->app->handle($this->createRequest('vehicleEdit', ['id' => (string)$car_id]))->getBody();
            $this->assertStringNotContainsString('class="fullimage"', $body);
            $this->assertStringContainsString('width="150" height="100"', $body);
        } finally {
            \Safe\unlink($dir . $car_id . '.png');
        }
    }

    /**
     * Owner and managers of its groups can show vehicle history
     */
    public function testShowHistory(): void
    {
        $member_one = $this->getMemberOne();
        $this->makeMemberTwoManager([$member_one]);
        $car_id = $this->createVehicle($member_one->id);

        foreach ([$this->dataAdherentOne(), $this->dataAdherentTwo()] as $mdata) {
            $this->logMember($mdata);
            $request = $this->createRequest('vehicleHistory', ['id' => (string)$car_id]);
            $test_response = $this->app->handle($request);
            $this->expectOK($test_response);
            $this->assertStringContainsString('History of car #' . $car_id, (string)$test_response->getBody());
            $this->login->logout();
        }
    }

    /**
     * Vehicles list filters are kept in session
     */
    public function testFilter(): void
    {
        $this->getMemberOne();
        $this->logMember($this->dataAdherentOne());
        $request = $this->createRequest('vehiclesFilter', [], 'POST')->withParsedBody(['nbshow' => '10']);
        $test_response = $this->app->handle($request);
        //simple members cannot access the full list
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('myVehiclesList')]],
            $test_response->getHeaders()
        );
        $this->assertSame(10, $this->session->vehicles_filters->show);

        $this->login->logout();
        $this->logSuperAdmin();
        $request = $this->createRequest('vehiclesFilter', [], 'POST')->withParsedBody(['clear_filter' => '1']);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('vehiclesList')]],
            $test_response->getHeaders()
        );
        $this->assertSame((int)$this->preferences->pref_numrows, $this->session->vehicles_filters->show);
    }

    /**
     * Batch actions on vehicles list
     */
    public function testBatch(): void
    {
        $this->logSuperAdmin();

        //no selection
        $request = $this->createRequest('batch-vehicleslist', [], 'POST')->withParsedBody(['delete' => '1']);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('vehiclesList')]],
            $test_response->getHeaders()
        );
        $this->expectFlashData(['error_detected' => ['No vehicle was selected, please check at least one name.']]);

        //unknown action
        $request = $this->createRequest('batch-vehicleslist', [], 'POST')->withParsedBody(['entries_sel' => ['1']]);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('vehiclesList')]],
            $test_response->getHeaders()
        );
        $this->expectLogEntry(Analog::WARNING, 'Unknown batch action on vehicles list: entries_sel');

        //removal
        $car_id = $this->createVehicle($this->getMemberOne()->id);
        $request = $this->createRequest('batch-vehicleslist', [], 'POST')->withParsedBody([
            'entries_sel' => [(string)$car_id],
            'delete' => '1',
        ]);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('removeVehicles')]],
            $test_response->getHeaders()
        );
        $this->assertSame([$car_id], $this->session->filter_vehicles);

        $request = $this->createRequest('doRemoveVehicle', [], 'POST')->withParsedBody([
            'id' => [(string)$car_id],
            'confirm' => '1',
            'redirect_uri' => $this->routeparser->urlFor('vehiclesList'),
        ]);
        $this->app->handle($request);
        $this->expectFlashData(['success_detected' => ['1 vehicles have been successfully deleted.']]);
        $this->assertFalse(isset($this->session->filter_vehicles));
    }

    /**
     * A vehicle without fuel can be loaded (the column is nullable)
     */
    public function testShowVehicleWithoutFuel(): void
    {
        $car_id = $this->createVehicle($this->getMemberOne()->id);
        $update = $this->zdb->update(AUTO_PREFIX . Auto::TABLE)
            ->set(['car_fuel' => null])
            ->where([Auto::PK => $car_id]);
        $this->zdb->execute($update);

        $this->logMember($this->dataAdherentOne());
        $request = $this->createRequest('vehicleEdit', ['id' => (string)$car_id]);
        $this->expectOK($this->app->handle($request));
    }

    /**
     * Public list shows every vehicle, naming only owners who appear in the
     * members list
     */
    public function testPublicList(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $this->createVehicle($member_one->id, 'First public');
        $second_id = $this->createVehicle($member_two->id, 'Second public');
        $this->assertTrue($member_one->appearsInMembersList());
        $this->assertFalse($member_two->appearsInMembersList());

        $request = $this->createRequest('publicVehiclesList');

        //hidden, even though the default visibility is not
        $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Hidden);
        $test_response = $this->app->handle($request);
        $this->assertSame(302, $test_response->getStatusCode());
        $this->expectFlashData(['error_detected' => ['Unauthorized']]);

        //inheriting: the default visibility applies
        $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Inherit);
        $test_response = $this->app->handle($request);
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertStringContainsString('First public', $body);
        $this->assertStringContainsString('Second public', $body);
        $this->assertStringContainsString($member_one->sfullname, $body);
        $this->assertStringNotContainsString($member_two->sfullname, $body);
        $this->assertStringContainsString(
            $this->routeparser->urlFor('vehiclePhoto', ['id' => (string)$second_id]),
            $body
        );

        $this->setPublicVehicles(
            \Galette\Enums\PublicPageVisibility::Inherit,
            \Galette\Enums\PublicPageVisibility::StaffOnly
        );
        $test_response = $this->app->handle($request);
        $this->assertSame(302, $test_response->getStatusCode());
        $this->expectFlashData(['error_detected' => ['Unauthorized']]);

        //one vehicle per page
        $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Everyone);
        $this->setRawPreference('pref_numrows', 1);
        $this->session->public_vehicles_filters = null;
        $test_response = $this->app->handle($request);
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertStringContainsString('First public', $body);
        $this->assertStringNotContainsString('Second public', $body);
        $this->assertStringContainsString(
            $this->routeparser->urlFor('publicVehiclesList', ['option' => 'page', 'value' => '2']),
            $body
        );

        $request = $this->createRequest('publicVehiclesList', ['option' => 'page', 'value' => '2']);
        $test_response = $this->app->handle($request);
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertStringNotContainsString('First public', $body);
        $this->assertStringContainsString('Second public', $body);

        //the management list keeps its own pagination
        $this->assertFalse(isset($this->session->vehicles_filters));
    }

    /**
     * Public page describes vehicles: identity, then technical specifications
     */
    public function testPublicListDescription(): void
    {
        $car_id = $this->createVehicle($this->getMemberOne()->id);
        $other_id = $this->createVehicle($this->getMemberOne()->id, 'Unknown');
        $update = $this->zdb->update(AUTO_PREFIX . Auto::TABLE)
            ->set(['car_engine_size' => 1998, 'car_horsepower' => 110])
            ->where([Auto::PK => $car_id]);
        $this->zdb->execute($update);
        $update = $this->zdb->update(AUTO_PREFIX . Auto::TABLE)
            ->set(['car_fuel' => null])
            ->where([Auto::PK => $other_id]);
        $this->zdb->execute($update);

        $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Everyone);
        $test_response = $this->app->handle($this->createRequest('publicVehiclesList'));
        $this->assertSame(200, $test_response->getStatusCode());
        $this->expectNoLogEntry();
        $body = (string)$test_response->getBody();
        $this->assertStringContainsString('<strong>2001 · Berline · Standard</strong>', $body);
        $this->assertStringContainsString(
            '<div class="ui small grey text">1,998 cc · 110 hp · Diesel · Manual · Grey</div>',
            $body
        );
        //missing specifications are left out
        $this->assertStringContainsString('<div class="ui small grey text">Manual · Grey</div>', $body);
    }

    /**
     * Public page links vehicles history for whoever may see it
     */
    public function testPublicListHistory(): void
    {
        $own_id = $this->createVehicle($this->getMemberOne()->id, 'Mine');
        $other_id = $this->createVehicle($this->getMemberTwo()->id, 'Other');
        $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Everyone);
        $links = function (): array {
            $test_response = $this->app->handle($this->createRequest('publicVehiclesList'));
            $this->assertSame(200, $test_response->getStatusCode());
            preg_match_all(
                '#<button type="button" class="[^"]*vehicle-history" data-url="[^"]*/vehicle/history/(\d+)"#',
                (string)$test_response->getBody(),
                $matches
            );
            return array_map(intval(...), $matches[1]);
        };

        $this->assertSame([], $links());

        $this->logMember($this->dataAdherentOne());
        $this->assertSame([$own_id], $links());
        $this->login->logout();

        $this->logSuperAdmin();
        $this->assertSame([$own_id, $other_id], $links());
        $this->expectNoLogEntry();
    }

    /**
     * Vehicle form opens history with a button, for the owner too
     */
    public function testFormHistoryButton(): void
    {
        $car_id = $this->createVehicle($this->getMemberOne()->id);
        $this->logSuperAdmin();
        $test_response = $this->app->handle($this->createRequest('vehicleEdit', ['id' => (string)$car_id]));
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertMatchesRegularExpression(
            '#<button type="button" class="ui mini basic icon button vehicle-history" data-url="[^"]*/vehicle/history/' . $car_id . '"#',
            $body
        );
        $this->assertStringContainsString('<label for="change_owner">', $body);
        $this->login->logout();

        //owner sees history too, but cannot give the vehicle away
        $this->logMember($this->dataAdherentOne());
        $test_response = $this->app->handle($this->createRequest('vehicleEdit', ['id' => (string)$car_id]));
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertMatchesRegularExpression(
            '#<button type="button" class="ui mini basic icon button vehicle-history" data-url="[^"]*/vehicle/history/' . $car_id . '"#',
            $body
        );
        $this->assertStringNotContainsString('change_owner', $body);
    }

    /**
     * Get vehicles names listed on a page
     *
     * @param \Psr\Http\Message\ResponseInterface $test_response Response
     * @param string[]                            $names         Names to look for
     *
     * @return string[]
     */
    private function getListedNames(\Psr\Http\Message\ResponseInterface $test_response, array $names): array
    {
        $body = (string)$test_response->getBody();
        return array_values(array_filter($names, fn($name) => str_contains($body, $name)));
    }

    /**
     * Vehicles lists content depends on profile
     */
    public function testVehiclesListByProfile(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $this->createVehicle($member_one->id, 'Car of one');
        $this->createVehicle($member_two->id, 'Car of two');
        $names = ['Car of one', 'Car of two'];

        //staff sees every vehicle
        $this->logSuperAdmin();
        $test_response = $this->app->handle($this->createRequest('vehiclesList'));
        $this->expectOK($test_response);
        $this->assertSame($names, $this->getListedNames($test_response, $names));
        $this->login->logout();

        //simple member cannot access the full list, only its own
        $this->logMember($this->dataAdherentOne());
        $this->expectAuthMiddlewareRefused($this->app->handle($this->createRequest('vehiclesList')));
        $test_response = $this->app->handle($this->createRequest('myVehiclesList'));
        $this->expectOK($test_response);
        $this->assertSame(['Car of one'], $this->getListedNames($test_response, $names));
        $this->login->logout();

        //group manager sees its own vehicles and the ones of the members it manages
        $member_three = $this->createMember(
            ['login_adh' => 'third.member', 'nom_adh' => 'THIRD', 'prenom_adh' => 'Member', 'email_adh' => 'third@galette.eu']
            + $this->dataAdherentOne()
            + ['mdp_adh' => 'third.member']
        );
        $this->createVehicle($member_three->id, 'Car of three');
        $this->makeMemberTwoManager([$member_one]);
        $this->logMember($this->dataAdherentTwo());
        $test_response = $this->app->handle($this->createRequest('vehiclesList'));
        $this->expectOK($test_response);
        $this->assertSame($names, $this->getListedNames($test_response, $names + [2 => 'Car of three']));
    }

    /**
     * Add form shows owner choice to managers only
     */
    public function testAddForm(): void
    {
        $member_one = $this->getMemberOne();

        $this->logMember($this->dataAdherentOne());
        $test_response = $this->app->handle($this->createRequest('vehicleAdd'));
        $this->expectOK($test_response);
        $this->assertStringNotContainsString('owner_id_elt', (string)$test_response->getBody());
        $this->login->logout();

        $this->logSuperAdmin();
        $request = $this->createRequest(
            route_name: 'vehicleAdd',
            route_args: [],
            method: 'GET',
            content_type: 'text/html',
            query_params: ['id_adh' => (string)$member_one->id]
        );
        $test_response = $this->app->handle($request);
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertStringContainsString('owner_id_elt', $body);
        $this->assertStringContainsString($member_one->sfullname, $body);
    }

    /**
     * History entries are added when registration, color, state or owner change
     */
    public function testHistoryTracksChanges(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $this->logSuperAdmin();

        $this->app->handle($this->storeRequest(['owner_id' => (string)$member_one->id, 'change_owner' => '1']));
        $this->expectFlashData(['success_detected' => ['Vehicle has been saved!']]);
        $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE);
        $car_id = (int)$this->zdb->execute($select)->current()[Auto::PK];
        $history = $this->container->make(\GaletteAuto\History::class, ['id' => $car_id]);
        $this->assertCount(1, $history->getEntries());

        //no tracked change: no new entry
        $this->app->handle($this->storeRequest(['comment' => 'A comment'], $car_id));
        $this->expectFlashData(['success_detected' => ['Vehicle has been saved!']]);
        $history = $this->container->make(\GaletteAuto\History::class, ['id' => $car_id]);
        $this->assertCount(1, $history->getEntries());

        //history primary key is on a date with seconds
        sleep(1);
        $this->app->handle(
            $this->storeRequest(['owner_id' => (string)$member_two->id, 'change_owner' => '1'], $car_id)
        );
        $this->expectFlashData(['success_detected' => ['Vehicle has been saved!']]);
        $history = $this->container->make(\GaletteAuto\History::class, ['id' => $car_id]);
        $entries = $history->getEntries();
        $this->assertCount(2, $entries);
        $this->assertSame($member_one->id, (int)$entries[0]['id_adh']);
        $this->assertSame($member_two->id, (int)$entries[1]['id_adh']);

        $test_response = $this->app->handle($this->createRequest('vehicleHistory', ['id' => (string)$car_id]));
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertStringContainsString($member_one->sfullname, $body);
        $this->assertStringContainsString($member_two->sfullname, $body);
    }

    /**
     * Models of a brand are listed for the vehicle form
     */
    public function testAjaxModels(): void
    {
        $model = new \GaletteAuto\Model($this->zdb);
        $brand = new \GaletteAuto\Brand($this->zdb);
        $brand->setValue('Renault');
        $brand->store(new: true);
        $this->assertTrue($model->check(['model' => 'Clio', 'brand' => $brand->getId()]));
        $model->store(new: true);

        $this->getMemberOne();
        $this->logMember($this->dataAdherentOne());
        $request = $this->createRequest('ajaxModels', [], 'POST')->withParsedBody(['brand' => (string)$brand->getId()]);
        $test_response = $this->app->handle($request);
        $this->assertSame(200, $test_response->getStatusCode());
        $models = json_decode((string)$test_response->getBody(), associative: true);
        $this->assertSame(['Clio'], array_column($models, 'model'));
    }

    /**
     * Create a model
     *
     * @param string $name  Model name
     * @param int    $brand Brand ID
     */
    private function createModel(string $name, int $brand): int
    {
        $model = new \GaletteAuto\Model($this->zdb);
        $this->assertTrue($model->check(['model' => $name, 'brand' => $brand]));
        $model->store(new: true);
        return (int)$model->getId();
    }

    /**
     * Get vehicles names in the order they are listed on a page
     *
     * @param \Psr\Http\Message\ResponseInterface $test_response Response
     * @param string[]                            $names         Names to look for
     *
     * @return string[]
     */
    private function getListedOrder(\Psr\Http\Message\ResponseInterface $test_response, array $names): array
    {
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $positions = [];
        foreach ($names as $name) {
            $position = strpos($body, $name);
            $this->assertNotFalse($position, $name . ' is not listed');
            $positions[$name] = $position;
        }
        asort($positions);
        return array_keys($positions);
    }

    /**
     * Vehicles lists are sorted by name, owner, brand or model
     */
    public function testVehiclesListOrder(): void
    {
        $member_one = $this->getMemberOne();
        $member_two = $this->getMemberTwo();
        $renault = new \GaletteAuto\Brand($this->zdb);
        $renault->setValue('Renault');
        $renault->store(new: true);

        //each order gives a different sequence
        $vehicles = [
            'Car Alpha' => [$member_two->id, $this->createModel('308', (int)$renault->getId())],
            'Car Beta' => [$member_two->id, $this->props['model']],
            'Car Gamma' => [$member_one->id, $this->createModel('407', $this->props['brand'])],
        ];
        foreach ($vehicles as $name => [$id_adh, $id_model]) {
            $update = $this->zdb->update(AUTO_PREFIX . Auto::TABLE);
            $update->set([\GaletteAuto\Model::PK => $id_model])->where([Auto::PK => $this->createVehicle($id_adh, $name)]);
            $this->zdb->execute($update);
        }
        $names = array_keys($vehicles);
        $order = fn(int $orderby): \Psr\Http\Message\ResponseInterface => $this->app->handle(
            $this->createRequest('vehiclesList', ['option' => 'order', 'value' => (string)$orderby])
        );

        $this->logSuperAdmin();
        $test_response = $this->app->handle($this->createRequest('vehiclesList'));
        $this->assertSame(['Car Alpha', 'Car Beta', 'Car Gamma'], $this->getListedOrder($test_response, $names));
        $this->assertStringContainsString(
            $this->routeparser->urlFor('vehiclesList', ['option' => 'order', 'value' => (string)AutosList::ORDERBY_OWNER]),
            (string)$test_response->getBody()
        );

        //same column again: reversed
        $test_response = $order(AutosList::ORDERBY_NAME);
        $this->assertSame(['Car Gamma', 'Car Beta', 'Car Alpha'], $this->getListedOrder($test_response, $names));
        $this->assertStringContainsString('aria-sort="descending"', (string)$test_response->getBody());

        //owner, then vehicle name
        $this->assertSame(['Car Gamma', 'Car Alpha', 'Car Beta'], $this->getListedOrder($order(AutosList::ORDERBY_OWNER), $names));
        //brand, then model
        $this->assertSame(['Car Beta', 'Car Gamma', 'Car Alpha'], $this->getListedOrder($order(AutosList::ORDERBY_BRAND), $names));
        $test_response = $order(AutosList::ORDERBY_MODEL);
        $this->assertSame(['Car Beta', 'Car Alpha', 'Car Gamma'], $this->getListedOrder($test_response, $names));
        $this->assertStringContainsString('aria-sort="ascending"', (string)$test_response->getBody());

        //member list sorts on its own route
        $test_response = $this->app->handle($this->createRequest('memberVehiclesList', ['id' => (string)$member_two->id]));
        $this->assertSame(['Car Beta', 'Car Alpha'], $this->getListedOrder($test_response, ['Car Alpha', 'Car Beta']));
        $this->assertStringContainsString(
            $this->routeparser->urlFor(
                'memberVehiclesList',
                ['id' => (string)$member_two->id, 'option' => 'order', 'value' => (string)AutosList::ORDERBY_NAME]
            ),
            (string)$test_response->getBody()
        );
        $this->login->logout();

        //own vehicles can be sorted and paginated
        $this->logMember($this->dataAdherentTwo());
        $test_response = $this->app->handle(
            $this->createRequest('myVehiclesList', ['option' => 'order', 'value' => (string)AutosList::ORDERBY_NAME])
        );
        $this->assertSame(['Car Alpha', 'Car Beta'], $this->getListedOrder($test_response, ['Car Alpha', 'Car Beta']));
        $this->setRawPreference('pref_numrows', 1);
        $this->session->vehicles_filters = null;
        $test_response = $this->app->handle($this->createRequest('myVehiclesList'));
        $this->assertStringContainsString(
            $this->routeparser->urlFor('myVehiclesList', ['option' => 'page', 'value' => '2']),
            (string)$test_response->getBody()
        );
        $this->login->logout();

        //public list cannot be sorted on owners, some of them are hidden
        $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Everyone);
        $test_response = $this->app->handle(
            $this->createRequest('publicVehiclesList', ['option' => 'order', 'value' => (string)AutosList::ORDERBY_OWNER])
        );
        //still one vehicle per page: the first by name, not by owner
        $this->assertSame(['Car Alpha'], $this->getListedOrder($test_response, ['Car Alpha']));
        $this->assertStringNotContainsString('Car Gamma', (string)$test_response->getBody());
        $this->assertSame(AutosList::ORDERBY_NAME, $this->session->public_vehicles_filters->orderby);
        $this->assertStringNotContainsString(
            $this->routeparser->urlFor('publicVehiclesList', ['option' => 'order', 'value' => (string)AutosList::ORDERBY_OWNER]),
            (string)$test_response->getBody()
        );
    }

    /**
     * Values of a failed submission are kept for the vehicle they were posted for
     */
    public function testFormValuesKeptPerVehicle(): void
    {
        $member_one = $this->getMemberOne();
        $car_id = $this->createVehicle($member_one->id);
        $other_id = $this->createVehicle($member_one->id, 'Other');
        $this->logSuperAdmin();

        $test_response = $this->app->handle(
            $this->storeRequest(['name' => '', 'comment' => 'Kept comment'], $car_id)
        );
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('vehicleEdit', ['id' => (string)$car_id])]],
            $test_response->getHeaders()
        );
        $this->assertSame('Kept comment', $this->session->{'form_values_auto_vehicle_' . $car_id}['comment']);
        $this->expectFlashData(['error_detected' => ['- Mandatory field <a href="#name">name</a> empty.']]);

        //another vehicle form does not get them
        $test_response = $this->app->handle($this->createRequest('vehicleEdit', ['id' => (string)$other_id]));
        $this->expectOK($test_response);
        $this->assertStringNotContainsString('Kept comment', (string)$test_response->getBody());
        $this->assertTrue(isset($this->session->{'form_values_auto_vehicle_' . $car_id}));
    }

    /**
     * Plugin permissions open vehicles of other members, models and reference lists
     */
    public function testPermissions(): void
    {
        $this->getMemberOne();
        $other_vehicle = (string)$this->createVehicle($this->getMemberTwo()->id);
        $this->logMember($this->dataAdherentOne());
        $model = ['id' => (string)$this->props['model']];
        $handle = fn(string $route, array $args = []) => $this->app->handle(
            $this->createRequest(route_name: $route, route_args: $args)
        );

        //own vehicles only
        $this->expectOK($handle('myVehiclesList'));
        foreach (['vehiclesList', 'modelsList', 'colorsList'] as $route) {
            $this->expectAuthMiddlewareRefused($handle($route));
        }
        $this->expectAccessDenied(
            $handle('vehicleEdit', ['id' => $other_vehicle]),
            'Trying to edit vehicle #' . $other_vehicle
        );

        $this->grantToRole(\Galette\Access\Roles::MEMBER, 'auto:manage');
        $test_response = $handle('vehiclesList');
        $this->expectOK($test_response);
        $this->assertStringContainsString('Titine', (string)$test_response->getBody());
        $this->expectOK($handle('vehicleEdit', ['id' => $other_vehicle]));
        $this->expectAuthMiddlewareRefused($handle('modelsList'));

        $this->grantToRole(\Galette\Access\Roles::MEMBER, 'auto:models');
        $test_response = $handle('modelsList');
        $this->expectOK($test_response);
        $this->assertStringNotContainsString('/model/remove/', (string)$test_response->getBody());
        $this->expectOK($handle('modelEdit', $model));
        $this->expectAuthMiddlewareRefused($handle('removeModel', $model));
        $this->expectAuthMiddlewareRefused($handle('colorsList'));

        $this->grantToRole(\Galette\Access\Roles::MEMBER, 'auto:configure');
        $this->expectOK($handle('colorsList'));
        $this->assertStringContainsString('/model/remove/', (string)$handle('modelsList')->getBody());
        $this->expectOK($handle('removeModel', $model));

        //preferences stay for administrators
        $this->expectAuthMiddlewareRefused($handle('autoPreferences'));
        $this->expectNoLogEntry();
    }

    /**
     * Scripts of the vehicle form carry the Content Security Policy nonce
     */
    public function testVehicleFormScriptsHaveNonce(): void
    {
        $this->logSuperAdmin();
        $this->expectScriptsNonce($this->createRequest('vehicleAdd'));
    }

    /**
     * Scripts of the public vehicles list carry the Content Security Policy nonce
     */
    public function testPublicListScriptsHaveNonce(): void
    {
        $this->setPublicVehicles(\Galette\Enums\PublicPageVisibility::Everyone);
        //public pages do not load plugins scripts files
        $this->expectScriptsNonce($this->createRequest('publicVehiclesList'), with_files: false);
    }

    /**
     * Check every script of a page, plugin ones included, carries the nonce
     *
     * Lists set Twig globals: one page per test.
     *
     * @param \Psr\Http\Message\ServerRequestInterface $request    Page request
     * @param bool                                     $with_files Whether the page loads plugin scripts files
     */
    private function expectScriptsNonce(\Psr\Http\Message\ServerRequestInterface $request, bool $with_files = true): void
    {
        $test_response = $this->app->handle($request);
        $this->assertSame(200, $test_response->getStatusCode());
        $body = (string)$test_response->getBody();
        if ($with_files) {
            $this->assertStringContainsString('auto.js"', $body);
        }
        preg_match_all('/<script\b[^>]*>/', $body, $matches);
        $this->assertGreaterThan(1, count($matches[0]));
        foreach ($matches[0] as $tag) {
            $this->assertMatchesRegularExpression('/\snonce="[^"]+"/', $tag);
        }
        $this->expectNoLogEntry();
    }
}
