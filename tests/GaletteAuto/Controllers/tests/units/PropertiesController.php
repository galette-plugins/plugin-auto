<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\Controllers\tests\units;

use Galette\Tests\GaletteRoutingTestCase;
use GaletteAuto\Color;

/**
 * Properties controller tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class PropertiesController extends GaletteRoutingTestCase
{
    protected int $seed = 20260925111034;
    protected bool $load_plugins = true;

    /**
     * Cleanup after each test method
     */
    public function tearDown(): void
    {
        $this->login->logout();
        parent::tearDown();
    }

    /**
     * Create a color, bypassing controller
     *
     * @param string $value Color name
     */
    private function createColor(string $value): int
    {
        $color = new Color($this->zdb);
        $color->setValue($value);
        $color->store(new: true);
        return $color->getId();
    }

    /**
     * Get color name from database
     *
     * @param int $id Color ID
     */
    private function getColor(int $id): string
    {
        $color = new Color($this->zdb);
        $this->assertTrue($color->load($id));
        return $color->getValue();
    }

    /**
     * Stored property is the one from the route, not the posted one
     */
    public function testEditUsesRouteId(): void
    {
        $red = $this->createColor('Red');
        $blue = $this->createColor('Blue');

        $this->logSuperAdmin();
        $request = $this->createRequest(
            'doPropertyEdit',
            ['property' => 'color', 'id' => (string)$red],
            'POST'
        )->withParsedBody([Color::PK => (string)$blue, 'color' => 'Dark red']);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('colorsList')]],
            $test_response->getHeaders()
        );
        $this->expectFlashData(['success_detected' => ['Color has been saved!']]);
        $this->assertSame('Dark red', $this->getColor($red));
        $this->assertSame('Blue', $this->getColor($blue));
    }

    /**
     * A property that does not exist is not found
     */
    public function testMissingProperty(): void
    {
        $this->logSuperAdmin();
        $requests = [
            $this->createRequest('propertyEdit', ['property' => 'color', 'id' => '999999']),
            $this->createRequest('propertyShow', ['property' => 'brand', 'id' => '999999']),
            $this->createRequest('removeProperty', ['property' => 'color', 'id' => '999999']),
            $this->createRequest('doPropertyEdit', ['property' => 'color', 'id' => '999999'], 'POST')
                ->withParsedBody(['color' => 'Red']),
        ];
        foreach ($requests as $request) {
            $test_response = $this->app->handle($request);
            $this->assertSame(404, $test_response->getStatusCode());
        }
        $this->expectLogEntry(\Analog\Analog::ERROR, 'Cannot load color #999999 | Record not found');
        $this->expectLogEntry(\Analog\Analog::ERROR, 'Cannot load brand #999999 | Record not found');
        $this->expectNoLogEntry();
    }

    /**
     * Adding an empty property goes back to add form
     */
    public function testAddError(): void
    {
        $this->logSuperAdmin();
        $request = $this->createRequest('doPropertyAdd', ['property' => 'color'], 'POST')
            ->withParsedBody(['color' => '']);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('propertyAdd', ['property' => 'color'])]],
            $test_response->getHeaders()
        );
        $this->expectFlashData(['error_detected' => ['- You must provide a value!']]);
        //posted value is kept in session, not the entity
        $this->assertSame(['value' => ''], $this->session->form_values_auto_color_new);

        $test_response = $this->app->handle($this->createRequest('propertyAdd', ['property' => 'color']));
        $this->expectOK($test_response);
        $this->assertFalse(isset($this->session->form_values_auto_color_new));
    }

    /**
     * Vehicle types forms show and store the fields modes
     */
    public function testTypeFields(): void
    {
        $this->logSuperAdmin();
        $test_response = $this->app->handle($this->createRequest('propertyAdd', ['property' => 'type']));
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertStringContainsString('name="fields[body]"', $body);
        $this->assertStringContainsString('name="fields[first_registration_date]"', $body);
        $this->assertStringNotContainsString('name="fields[model]"', $body);

        //an error keeps posted modes
        $request = $this->createRequest('doPropertyAdd', ['property' => 'type'], 'POST')
            ->withParsedBody(['type' => '', 'fields' => ['body' => '0']]);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('propertyAdd', ['property' => 'type'])]],
            $test_response->getHeaders()
        );
        $this->expectFlashData(['error_detected' => ['- You must provide a value!']]);
        $test_response = $this->app->handle($this->createRequest('propertyAdd', ['property' => 'type']));
        $this->expectOK($test_response);
        $this->assertMatchesRegularExpression(
            '/name="fields\[body\]".*?<option\s+value="0"\s+selected="selected"/s',
            (string)$test_response->getBody()
        );
        $this->assertFalse(isset($this->session->auto_type_fields));

        $request = $this->createRequest('doPropertyAdd', ['property' => 'type'], 'POST')
            ->withParsedBody([
                'type' => 'Moped',
                'fields' => ['body' => '0', 'registration' => '0', 'name' => '2'],
            ]);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('typesList')]],
            $test_response->getHeaders()
        );
        $this->expectFlashData(['success_detected' => ['New Vehicle type has been added!']]);

        $select = $this->zdb->select(AUTO_PREFIX . \GaletteAuto\VehicleType::TABLE);
        $select->where([\GaletteAuto\VehicleType::FIELD => 'Moped']);
        $id = (int)$this->zdb->execute($select)->current()[\GaletteAuto\VehicleType::PK];
        $type = new \GaletteAuto\VehicleType($this->zdb, $id);
        $this->assertTrue($type->isHidden('body'));
        $this->assertTrue($type->isHidden('registration'));
        $this->assertTrue($type->isRequired('name'));
        $this->assertFalse($type->isHidden('color'));

        //edit form shows stored modes
        $test_response = $this->app->handle(
            $this->createRequest('propertyEdit', ['property' => 'type', 'id' => (string)$id])
        );
        $this->expectOK($test_response);
        $this->assertMatchesRegularExpression(
            '/name="fields\[registration\]".*?<option\s+value="0"\s+selected="selected"/s',
            (string)$test_response->getBody()
        );

        //other properties have no fields
        $test_response = $this->app->handle($this->createRequest('propertyAdd', ['property' => 'color']));
        $this->expectOK($test_response);
        $this->assertStringNotContainsString('name="fields[', (string)$test_response->getBody());
    }

    /**
     * Log in member one
     */
    private function logMemberOne(): void
    {
        $this->getMemberOne();
        $mdata = $this->dataAdherentOne();
        $this->assertTrue($this->login->login($mdata['login_adh'], $mdata['mdp_adh']));
    }

    /**
     * Every property list, sorted by value
     */
    public function testLists(): void
    {
        $routes = [
            'body' => 'bodiesList',
            'brand' => 'brandsList',
            'color' => 'colorsList',
            'finition' => 'finitionsList',
            'state' => 'statesList',
            'transmission' => 'transmissionsList',
            'type' => 'typesList',
        ];
        $this->logSuperAdmin();
        foreach ($routes as $property => $route) {
            $class = \GaletteAuto\AbstractObject::getClassForPropName($property);
            foreach (['Zeta ' . $property, 'Alpha ' . $property] as $value) {
                $object = new $class($this->zdb);
                $object->setValue($value);
                $object->store(new: true);
            }

            $test_response = $this->app->handle($this->createRequest($route));
            $this->expectOK($test_response);
            $body = (string)$test_response->getBody();
            $this->assertNotFalse(strpos($body, 'Zeta ' . $property), $property);
            $this->assertLessThan(strpos($body, 'Zeta ' . $property), strpos($body, 'Alpha ' . $property), $property);

            $test_response = $this->app->handle($this->createRequest('propertyAdd', ['property' => $property]));
            $this->expectOK($test_response);
        }
    }

    /**
     * Properties are managed by staff only
     */
    public function testMemberAccess(): void
    {
        $id = $this->createColor('Red');
        $this->logMemberOne();
        $this->expectAuthMiddlewareRefused($this->app->handle($this->createRequest('colorsList')));
        $this->expectAuthMiddlewareRefused(
            $this->app->handle($this->createRequest('propertyEdit', ['property' => 'color', 'id' => (string)$id]))
        );
    }

    /**
     * Edit form and brand page
     */
    public function testEditAndShow(): void
    {
        $id = $this->createColor('Red');
        $brand = new \GaletteAuto\Brand($this->zdb);
        $brand->setValue('Peugeot');
        $brand->store(new: true);
        $model = new \GaletteAuto\Model($this->zdb);
        $this->assertTrue($model->check(['model' => '307', 'brand' => $brand->getId()]));
        $model->store(new: true);

        $this->logSuperAdmin();
        $test_response = $this->app->handle(
            $this->createRequest('propertyEdit', ['property' => 'color', 'id' => (string)$id])
        );
        $this->expectOK($test_response);
        $this->assertStringContainsString('value="Red"', (string)$test_response->getBody());

        $test_response = $this->app->handle(
            $this->createRequest('propertyShow', ['property' => 'brand', 'id' => (string)$brand->getId()])
        );
        $this->expectOK($test_response);
        $body = (string)$test_response->getBody();
        $this->assertStringContainsString('Peugeot', $body);
        $this->assertStringContainsString('307', $body);
    }

    /**
     * Filters are kept in session
     */
    public function testFilter(): void
    {
        $this->logSuperAdmin();
        $request = $this->createRequest('propertyFilter', ['property' => 'color'], 'POST')
            ->withParsedBody(['nbshow' => '10']);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('colorsList')]],
            $test_response->getHeaders()
        );
        $this->assertSame(10, $this->session->filter_autocolor->show);

        $request = $this->createRequest('propertyFilter', ['property' => 'color'], 'POST')
            ->withParsedBody(['clear_filter' => '1']);
        $this->app->handle($request);
        $this->assertSame((int)$this->preferences->pref_numrows, $this->session->filter_autocolor->show);
    }

    /**
     * Remove properties
     */
    public function testRemove(): void
    {
        $unused = $this->createColor('Red');
        $used = $this->createColor('Blue');
        $values = [Color::PK => $used];
        foreach (['Body', 'Finition', 'State', 'Transmission', 'VehicleType'] as $property) {
            $class = '\\GaletteAuto\\' . $property;
            $object = new $class($this->zdb);
            $object->setValue('Test ' . $property);
            $object->store(true);
            $values[$class::PK] = $object->getId();
        }
        $brand = new \GaletteAuto\Brand($this->zdb);
        $brand->setValue('Peugeot');
        $brand->store(new: true);
        $model = new \GaletteAuto\Model($this->zdb);
        $this->assertTrue($model->check(['model' => '307', 'brand' => $brand->getId()]));
        $model->store(new: true);
        $insert = $this->zdb->insert(AUTO_PREFIX . \GaletteAuto\Auto::TABLE);
        $insert->values($values + [
            'car_name' => 'Titine',
            'car_registration' => 'GA-123-TE',
            'car_first_registration_date' => '2001-02-12',
            'car_first_circulation_date' => '2001-02-13',
            'car_creation_date' => date('Y-m-d'),
            \GaletteAuto\Model::PK => $model->getId(),
            \Galette\Entity\Adherent::PK => $this->getMemberOne()->id,
        ]);
        $this->zdb->execute($insert);

        $this->logSuperAdmin();
        $test_response = $this->app->handle(
            $this->createRequest('removeProperty', ['property' => 'color', 'id' => (string)$unused])
        );
        $this->expectOK($test_response);
        $this->assertStringContainsString('Remove Color Red', (string)$test_response->getBody());

        $request = $this->createRequest('doRemoveProperty', ['property' => 'color', 'id' => (string)$unused], 'POST')
            ->withParsedBody([
                'id' => (string)$unused,
                'confirm' => '1',
                'redirect_uri' => $this->routeparser->urlFor('colorsList'),
            ]);
        $test_response = $this->app->handle($request);
        $this->assertSame(
            ['Location' => [$this->routeparser->urlFor('colorsList')]],
            $test_response->getHeaders()
        );
        $this->expectFlashData(['success_detected' => ['1 color has been successfully deleted.']]);

        //used color cannot be removed; last check, pgsql aborts the transaction
        $request = $this->createRequest('doRemoveProperty', ['property' => 'color', 'id' => (string)$used], 'POST')
            ->withParsedBody([
                'id' => (string)$used,
                'confirm' => '1',
                'redirect_uri' => $this->routeparser->urlFor('colorsList'),
            ]);
        $this->app->handle($request);
        $this->expectFlashData(
            ['error_detected' => ['This color is used by one or more vehicles, it cannot be deleted.']]
        );
        $this->expectLogEntry(\Analog\Analog::ERROR, 'Query error: DELETE FROM');
        $this->expectLogEntry(\Analog\Analog::ERROR, 'Cannot remove colors #' . $used . ' |');
        $this->expectNoLogEntry();
        if (!$this->zdb->isPostgres()) {
            $this->expected_mysql_warnings[] = new \ArrayObject([
                'Level' => 'Error',
                'Code' => 1451,
                'Message' => 'regex:/^Cannot delete or update a parent row: a foreign key constraint fails/',
            ]);
        }
    }
}
