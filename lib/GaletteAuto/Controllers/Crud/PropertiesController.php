<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\Controllers\Crud;

use Galette\Controllers\Attributes\Route;
use DI\Attribute\Inject;
use Galette\Controllers\AbstractPluginController;
use GaletteAuto\AbstractObject;
use GaletteAuto\Auto;
use GaletteAuto\Body;
use GaletteAuto\Brand;
use GaletteAuto\Color;
use GaletteAuto\Finition;
use GaletteAuto\State;
use GaletteAuto\Transmission;
use GaletteAuto\VehicleType;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Request;
use Slim\Psr7\Response;
use GaletteAuto\Filters\ModelsList;
use GaletteAuto\Filters\PropertiesList;
use GaletteAuto\Repository\Models;
use GaletteAuto\Repository\Properties;

/**
 * Galette Auto plugin controller for properties (brands, models, colors, ...)
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class PropertiesController extends AbstractPluginController
{
    /**
     * @var array<string, mixed>
     */
    #[Inject("Plugin Galette Auto")]
    protected array $module_info;

    /**
     * List brands
     *
     * @param string|null     $option One of 'page' or 'order'
     * @param string|int|null $value  Value of the option
     */
    #[Route(
        name: 'typesList',
        pattern: '/types[/{option:page|order}/{value:\d+}]'
    )]
    public function typesList(
        Request $request,
        Response $response,
        ?string $option = null,
        string|int|null $value = null
    ): Response {
        return $this->propertiesList(
            request: $request,
            response: $response,
            obj: new VehicleType($this->zdb),
            option: $option,
            value: $value
        );
    }

    /**
     * List brands
     *
     * @param string|null     $option One of 'page' or 'order'
     * @param string|int|null $value  Value of the option
     */
    #[Route(
        name: 'brandsList',
        pattern: '/brands[/{option:page|order}/{value:\d+}]'
    )]
    public function brandsList(
        Request $request,
        Response $response,
        ?string $option = null,
        string|int|null $value = null
    ): Response {
        return $this->propertiesList(
            request: $request,
            response: $response,
            obj: new Brand($this->zdb),
            option: $option,
            value: $value
        );
    }

    /**
     * List colors
     *
     * @param string|null     $option One of 'page' or 'order'
     * @param string|int|null $value  Value of the option
     */
    #[Route(
        name: 'colorsList',
        pattern: '/colors[/{option:page|order}/{value:\d+}]'
    )]
    public function colorsList(
        Request $request,
        Response $response,
        ?string $option = null,
        int|string|null $value = null
    ): Response {
        return $this->propertiesList(
            request: $request,
            response: $response,
            obj: new Color($this->zdb),
            option: $option,
            value: $value
        );
    }

    /**
     * List states
     *
     * @param string|null     $option One of 'page' or 'order'
     * @param string|int|null $value  Value of the option
     */
    #[Route(
        name: 'statesList',
        pattern: '/states[/{option:page|order}/{value:\d+}]'
    )]
    public function statesList(
        Request $request,
        Response $response,
        ?string $option = null,
        string|int|null $value = null
    ): Response {
        return $this->propertiesList(
            request: $request,
            response: $response,
            obj: new State($this->zdb),
            option: $option,
            value: $value
        );
    }

    /**
     * List finitions
     *
     * @param string|null     $option One of 'page' or 'order'
     * @param string|int|null $value  Value of the option
     */
    #[Route(
        name: 'finitionsList',
        pattern: '/finitions[/{option:page|order}/{value:\d+}]'
    )]
    public function finitionsList(
        Request $request,
        Response $response,
        ?string $option = null,
        string|int|null $value = null
    ): Response {
        return $this->propertiesList(
            request: $request,
            response: $response,
            obj: new Finition($this->zdb),
            option: $option,
            value: $value
        );
    }

    /**
     * List bodies
     *
     * @param string|null     $option One of 'page' or 'order'
     * @param string|int|null $value  Value of the option
     */
    #[Route(
        name: 'bodiesList',
        pattern: '/bodies[/{option:page|order}/{value:\d+}]'
    )]
    public function bodiesList(
        Request $request,
        Response $response,
        ?string $option = null,
        string|int|null $value = null
    ): Response {
        return $this->propertiesList(
            request: $request,
            response: $response,
            obj: new Body($this->zdb),
            option: $option,
            value: $value
        );
    }

    /**
     * List transmissions
     *
     * @param string|null     $option One of 'page' or 'order'
     * @param string|int|null $value  Value of the option
     */
    #[Route(
        name: 'transmissionsList',
        pattern: '/transmissions[/{option:page|order}/{value:\d+}]'
    )]
    public function transmissionsList(
        Request $request,
        Response $response,
        ?string $option = null,
        string|int|null $value = null
    ): Response {
        return $this->propertiesList(
            request: $request,
            response: $response,
            obj: new Transmission($this->zdb),
            option: $option,
            value: $value
        );
    }

    /**
     * List properties
     *
     * @param AbstractObject  $obj    Property instance
     * @param string|null     $option One of 'page' or 'order'
     * @param string|int|null $value  Value of the option
     */
    protected function propertiesList(
        Request $request,
        Response $response,
        AbstractObject $obj,
        ?string $option = null,
        string|int|null $value = null
    ): Response {
        $get = $request->getQueryParams();

        $filters = $this->getFilters($obj);
        if (isset($get['nbshow']) && is_numeric($get['nbshow'])) {
            $filters->show = $get['nbshow'];
        }

        switch ($option) {
            case 'page':
                $filters->current_page = (int)$value;
                break;
            case 'order':
                $filters->orderby = $value;
                break;
        }

        $this->saveFilters($obj, $filters);

        $properties = $this->getRepository($obj::class, $filters);
        $params = [
            'page_title'    => $obj->getListTitle(),
            'list'          => $properties->getList(),
            'count_label'   => $obj->getCountLabel($properties->getCount()),
            'field_name'    => $obj->getFieldLabel(),
            'add_text'      => $obj->getAddText(),
            'obj'           => $obj,
            'require_dialog' => true
        ];

        //assign pagination variables to the template and add pagination links
        $filters->setViewPagination($this->routeparser, $this->view, restricted: false);

        // display page
        $this->view->render(
            $response,
            $this->getTemplate('object_list'),
            $params
        );
        return $response;
    }

    /**
     * Filtering
     *
     * @param string $property Property name
     */
    #[Route(
        name: 'propertyFilter',
        pattern: '/{property:brand|color|state|finition|body|transmission|type}/filter',
        methods: 'POST'
    )]
    public function filter(Request $request, Response $response, string $property): Response
    {
        $post = $request->getParsedBody();
        $class = AbstractObject::getClassForPropName($property);
        $filters = $this->getFilters($class);

        if (isset($post['clear_filter'])) {
            $filters->reinit();
        } else {
            if (isset($post['nbshow']) && is_numeric($post['nbshow'])) {
                $filters->show = $post['nbshow'];
            }
        }

        $this->saveFilters($class, $filters);

        return $response
            ->withStatus(301)
            ->withHeader(
                'Location',
                $class::getListRoute($this->routeparser)
            );
    }

    /**
     * Add property
     *
     * @param string $property Property name
     */
    #[Route(
        name: 'propertyAdd',
        pattern: '/{property:brand|color|state|finition|body|transmission|type}/add'
    )]
    public function propertyAdd(Request $request, Response $response, string $property): Response
    {
        return $this->propertyEdit(
            request: $request,
            response: $response,
            property: $property,
            id: null,
            action: 'add'
        );
    }

    /**
     * Add/edit property
     *
     * @param string $property Property name
     * @param ?int   $id       Property ID, if any
     * @param string $action   'add' or 'edit'
     */
    #[Route(
        name: 'propertyEdit',
        pattern: '/{property:brand|color|state|finition|body|transmission|type}/edit/{id:\d+}'
    )]
    public function propertyEdit(
        Request $request,
        Response $response,
        string $property,
        ?int $id = null,
        string $action = 'edit'
    ): Response {
        $is_new = ($action === 'add');

        $object = AbstractObject::fromPropertyName($this->zdb, $property);
        if ($is_new) {
            $title = _T("New", "auto");
        } else {
            $this->loadOrNotFound($request, $object, (int)$id);
            $title = str_replace(
                '%s',
                $object->getValue(),
                _T("Change '%s'", "auto")
            );
        }

        //values from a failed submission
        $values = $this->pullFormValues('auto_' . $property . '_' . ($object->getId() ?? 'new'));
        if ($values !== null) {
            $object->setValue((string)($values['value'] ?? ''));
            if ($object instanceof VehicleType) {
                $object->setFields((array)($values['fields'] ?? []));
            }
        }

        $params = [
            'page_title'    => $title,
            'mode'          => ($is_new ? 'new' : 'modif'),
            'obj'           => $object,
            'set'           => $property,
        ];

        if ($object instanceof VehicleType) {
            $auto = $this->factory->make(Auto::class);
            $labels = [];
            foreach (VehicleType::FIELDS as $field) {
                $labels[$field] = $auto->getPropName($field);
            }
            //dynamic fields are configured along, under their own name
            $params['fields_labels'] = $labels + $object->getDynamicFieldsNames();
            $params['fields_modes'] = VehicleType::getModes();
        }

        // display page
        $this->view->render(
            $response,
            $this->getTemplate('object'),
            $params
        );
        return $response;
    }

    /**
     * Do add property
     *
     * @param string $property Property name
     */
    #[Route(
        name: 'doPropertyAdd',
        pattern: '/{property:brand|color|state|finition|body|transmission|type}/add',
        methods: 'POST'
    )]
    public function doPropertyAdd(
        Request $request,
        Response $response,
        string $property
    ): Response {
        return $this->doPropertyEdit(
            request: $request,
            response: $response,
            property: $property,
            id: null,
            action: 'add'
        );
    }

    /**
     * Do add/edit property
     *
     * @param string $property Property name
     * @param ?int   $id       Property ID, if any
     * @param string $action   'add' or 'edit'
     */
    #[Route(
        name: 'doPropertyEdit',
        pattern: '/{property:brand|color|state|finition|body|transmission|type}/edit/{id:\d+}',
        methods: 'POST'
    )]
    public function doPropertyEdit(
        Request $request,
        Response $response,
        string $property,
        ?int $id = null,
        string $action = 'edit',
    ): Response {
        $object = AbstractObject::fromPropertyName($this->zdb, $property);

        $post = $request->getParsedBody();
        $is_new = ($action === 'add');

        $error_detected = [];

        if (!$is_new) {
            $this->loadOrNotFound($request, $object, (int)$id);
        }

        $value = $post[$object->getField()] ?? null;
        $posted = ['value' => (string)($value ?? '')];
        if ($value == null) {
            $error_detected[] = _T("- You must provide a value!", "auto");
        } else {
            $object->setValue($value);
        }
        if ($object instanceof VehicleType) {
            $posted['fields'] = (array)($post['fields'] ?? []);
            $object->setFields($posted['fields']);
        }

        if (count($error_detected) == 0) {
            try {
                $object->store($is_new);
                $msg = str_replace(
                    '%property',
                    $object->getFieldLabel(),
                    $is_new ? _T("New %property has been added!", "auto")
                    : _T("%property has been saved!", "auto")
                );
                $this->flash->addMessage(
                    'success_detected',
                    $msg
                );
            } catch (\Throwable) {
                $error_detected[]
                    = _T("- An error occurred while saving record. Please try again.", "auto");
            }
        }

        $route = $object::getListRoute($this->routeparser);

        if (count($error_detected) > 0) {
            $this->keepFormValues('auto_' . $property . '_' . ($is_new ? 'new' : (int)$id), $posted);
            $route = $is_new
                ? $this->routeparser->urlFor('propertyAdd', ['property' => $property])
                : $this->routeparser->urlFor('propertyEdit', ['property' => $property, 'id' => (string)$id]);

            foreach ($error_detected as $error) {
                $this->flash->addMessage(
                    'error_detected',
                    $error
                );
            }
        }

        return $response
            ->withStatus(301)
            ->withHeader('Location', $route);
    }

    /**
     * Show property
     *
     * @param string $property Property name
     * @param int    $id       Property ID, if any
     */
    #[Route(
        name: 'propertyShow',
        pattern: '/{property:brand}/show/{id:\d+}'
    )]
    public function propertyShow(Request $request, Response $response, string $property, int $id): Response
    {
        $object = AbstractObject::fromPropertyName($this->zdb, $property);
        $this->loadOrNotFound($request, $object, $id);
        $title = str_replace(
            '%s',
            $object->getValue(),
            _T("Show '%s' brand", "auto")
        );

        $params = [
            'page_title'    => $title,
            'obj'           => $object
        ];

        if ($object instanceof \GaletteAuto\Brand) {
            $models = new Models(
                zdb: $this->zdb,
                preferences: $this->preferences,
                login: $this->login,
                filters: new ModelsList($this->preferences)
            );
            $params['models'] = $models->getList($object->getId());
        }

        // display page
        $this->view->render(
            $response,
            $this->getTemplate('object_show'),
            $params
        );
        return $response;
    }

    /**
     * Remove property confirmation page
     *
     * @param string $property Property name
     * @param int    $id       Property id
     */
    #[Route(
        name: 'removeProperty',
        pattern: '/{property:brand|color|state|finition|body|transmission|type}/remove/{id:\d+}'
    )]
    public function removeProperty(Request $request, Response $response, string $property, int $id): Response
    {
        $object = AbstractObject::fromPropertyName($this->zdb, $property);
        $this->loadOrNotFound($request, $object, $id);

        $route = $object::getListRoute($this->routeparser);

        $data = [
            'id'            => $id,
            'property'      => $property,
            'redirect_uri'  => $route
        ];

        // display page
        $this->view->render(
            $response,
            'modals/confirm_removal.html.twig',
            [
                'type'          => $object->getFieldLabel(),
                'mode'          => $this->isAjax($request) ? 'ajax' : '',
                'page_title'    => sprintf(
                    _T('Remove %1$s %2$s', 'auto'),
                    $object->getFieldLabel(),
                    $object->getValue()
                ),
                'form_url'      => $this->routeparser->urlFor(
                    'doRemoveProperty',
                    ['property' => $property, 'id' => (string)$id]
                ),
                'cancel_uri'    => $route,
                'data'          => $data
            ]
        );
        return $response;
    }

    /**
     * Do remove property
     *
     * @param string $property Property name
     * @param ?int   $id       Property id
     */
    #[Route(
        name: 'doRemoveProperty',
        pattern: '/{property:brand|color|state|finition|body|transmission|type}/remove[/{id:\d+}]',
        methods: 'POST'
    )]
    public function doRemoveProperty(Request $request, Response $response, string $property, ?int $id = null): Response
    {
        $post = $request->getParsedBody();
        $ajax = isset($post['ajax']) && $post['ajax'] === 'true';
        $success = false;

        $uri = $post['redirect_uri']
            ?? $this->routeparser->urlFor('slash');

        if (!isset($post['confirm'])) {
            $this->flash->addMessage(
                'error_detected',
                _T("Removal has not been confirmed!")
            );
        } else {
            $ids = array_map(intval(...), (array)$post['id']);
            $object = AbstractObject::fromPropertyName($this->zdb, $property);

            try {
                $this->getRepository($object::class)->remove($ids);
                $this->flash->addMessage(
                    'success_detected',
                    $object->getRemovedMessage(count($ids))
                );
                $success = true;
            } catch (\Throwable $e) {
                $this->flash->addMessage(
                    'error_detected',
                    $this->zdb->isForeignKeyException($e)
                        ? $object->getInUseMessage()
                        : $object->getRemoveErrorMessage()
                );
            }
        }

        if (!$ajax) {
            return $response
                ->withStatus(301)
                ->withHeader('Location', $uri);
        } else {
            return $this->withJson(
                $response,
                [
                    'success'   => $success
                ]
            );
        }
    }

    /**
     * Load a property, or answer with a not found error
     *
     * @param AbstractObject $object Property instance
     * @param int            $id     Property ID
     *
     * @throws HttpNotFoundException
     */
    protected function loadOrNotFound(Request $request, AbstractObject $object, int $id): void
    {
        if (!$object->load($id)) {
            throw new HttpNotFoundException($request);
        }
    }

    /**
     * Get properties repository
     *
     * @param class-string<AbstractObject> $class   Property class name
     * @param ?PropertiesList              $filters Filters
     */
    protected function getRepository(string $class, ?PropertiesList $filters = null): Properties
    {
        return new Properties(
            zdb: $this->zdb,
            preferences: $this->preferences,
            login: $this->login,
            class: $class,
            filters: $filters
        );
    }

    /**
     * Get filters
     *
     * @param AbstractObject|class-string<AbstractObject> $class Class name or instance
     */
    protected function getFilters(AbstractObject|string $class): PropertiesList
    {
        $filter_name = 'filter_auto' . $class::FIELD;
        return $this->session->$filter_name ?? new PropertiesList($this->preferences);
    }

    /**
     * Save filters
     *
     * @param AbstractObject|class-string<AbstractObject> $class   Class name or instance
     * @param PropertiesList                              $filters Filters instance
     */
    protected function saveFilters(AbstractObject|string $class, PropertiesList $filters): void
    {
        $filter_name = 'filter_auto' . $class::FIELD;
        $this->session->$filter_name = $filters;
    }
}
