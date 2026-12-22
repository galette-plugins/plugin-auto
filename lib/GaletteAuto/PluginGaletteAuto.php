<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto;

use DI\Attribute\Inject;
use Galette\Access\AccessControl;
use Galette\Access\Permission;
use Galette\Core\Authentication;
use Galette\Core\Db;
use Galette\Core\Login;
use Galette\Core\ObjectFactory;
use Galette\Core\Plugins\DashboardProviderInterface;
use Galette\Core\Plugins\DynamicFormsProviderInterface;
use Galette\Core\Plugins\InstallableInterface;
use Galette\Core\Plugins\InstallInitInterface;
use Galette\Core\Plugins\MemberActionProviderInterface;
use Galette\Core\Plugins\MenuProviderInterface;
use Galette\Core\Plugins\PermissionsProviderInterface;
use Galette\Core\Plugins\PublicPagesProviderInterface;
use Galette\Entity\Adherent;
use Galette\Core\GalettePlugin;
use Galette\Interfaces\DynamicsInterface;
use Laminas\Db\Metadata\Object\ConstraintObject;
use Laminas\Db\Metadata\Source\Factory;
use Slim\Routing\RouteParser;

/**
 * Galette Auto plugin main class
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */

class PluginGaletteAuto extends GalettePlugin implements
    MenuProviderInterface,
    DashboardProviderInterface,
    MemberActionProviderInterface,
    InstallableInterface,
    InstallInitInterface,
    PublicPagesProviderInterface,
    DynamicFormsProviderInterface,
    PermissionsProviderInterface
{
    #[Inject]
    private readonly Db $zdb; //@phpstan-ignore property.uninitializedReadonly,property.onlyRead (injected from DI)
    #[Inject]
    private readonly Login $login; //@phpstan-ignore property.uninitializedReadonly,property.onlyRead (injected from DI)
    #[Inject]
    private readonly AccessControl $accessControl; //@phpstan-ignore property.uninitializedReadonly,property.onlyRead (injected from DI)
    #[Inject]
    private readonly ObjectFactory $factory; //@phpstan-ignore property.uninitializedReadonly,property.onlyRead (injected from DI)

    /**
     * Get the permissions the plugin declares
     *
     * Members always manage their own vehicles. Group managers manage the
     * vehicles of the members of their groups, and models.
     *
     * @return array<Permission>
     */
    public function getPermissions(): array
    {
        return [
            new Permission(
                name: 'auto:manage',
                label: _T('Manage vehicles of other members, and change their owner', 'auto'),
                level: Authentication::ACCESS_STAFF,
                managers: true
            ),
            new Permission(
                name: 'auto:models',
                label: _T('Create and edit vehicles models', 'auto'),
                level: Authentication::ACCESS_STAFF,
                managers: true
            ),
            new Permission(
                name: 'auto:configure',
                label: _T('Manage vehicle types, brands, colors, states, finitions, bodies and transmissions, and remove models', 'auto'),
                level: Authentication::ACCESS_STAFF,
                group: false
            )
        ];
    }

    /**
     * Get plugins menus
     *
     * @return array<string, string|array<string,mixed>>
     */
    public function getMenus(): array
    {
        $login = $this->login;
        $menus = [];

        if ($login->isLogged()) {
            //reference lists go to the configuration menu, in a section of their own
            $settings = [];
            if ($this->accessControl->can('auto:configure')) {
                $settings = [
                    [
                        'label' => _T("Vehicle types list", "auto"),
                        'route' => ['name' => 'typesList']
                    ],
                    [
                        'label' => _T("Colors list", "auto"),
                        'route' => ['name' => 'colorsList']
                    ],
                    [
                        'label' => _T("States list", "auto"),
                        'route' => ['name' => 'statesList']
                    ],
                    [
                        'label' => _T("Finitions list", "auto"),
                        'route' => ['name' => 'finitionsList']
                    ],
                    [
                        'label' => _T("Bodies list", "auto"),
                        'route' => ['name' => 'bodiesList']
                    ],
                    [
                        'label' => _T("Transmissions list", "auto"),
                        'route' => ['name' => 'transmissionsList']
                    ],
                    [
                        'label' => _T("Brands list", "auto"),
                        'route' => ['name' => 'brandsList']
                    ],
                ];
            }
            if ($settings !== []) {
                $menus['configuration'] = [
                    'items' => [
                        [
                            'label' => _T("Cars", "auto"),
                            'children' => $settings
                        ]
                    ]
                ];
            }

            $items = [];
            if ($this->accessControl->can('auto:models')) {
                $items[] = [
                    'label' => _T("Models list", "auto"),
                    'route' => [
                        'name' => 'modelsList',
                        'aliases' => ['modelAdd', 'modelEdit']
                    ]
                ];
            }
            if ($this->accessControl->can('auto:manage')) {
                $items[] = [
                    'label' => _T("Cars list", "auto"),
                    'route' => [
                        'name' => 'vehiclesList',
                        'aliases' => ['vehicleAdd', 'vehicleEdit']
                    ]
                ];
            }
            if ($items !== []) {
                $menus['plugin_auto'] = [
                    'title' => _T("Cars", "auto"),
                    'icon' => 'car',
                    'items' => $items
                ];
            }

            // Super Admin is not a regular user
            if (!$login->isSuperAdmin()) {
                $menus['myaccount'] = [
                    'items' => [
                        [
                            'label' => _T("My cars", "auto"),
                            'route' => ['name' => 'myVehiclesList']
                        ]
                    ]
                ];
            }
        }

        return $menus;
    }

    /**
     * Get plugins public menus
     *
     * @return array<int, string|array<string,mixed>>
     */
    public function getPublicMenus(): array
    {
        return [
            [
                'label' => _T("Vehicles", "auto"),
                'route' => [
                    'name' => 'publicVehiclesList'
                ],
                'icon' => 'car'
            ]
        ];
    }

    /**
     * Get the public pages the plugin declares
     *
     * @return array<string, array{routes: list<string>, default?: int}>
     */
    public function getPublicPages(): array
    {
        return [
            'vehicles' => ['routes' => ['publicVehiclesList']],
        ];
    }

    /**
     * Get the label of a declared public page
     *
     * @param string $id Page identifier
     */
    public function getPublicPageLabel(string $id): string
    {
        return _T("Vehicles", "auto");
    }

    /**
     * Get the dynamic fields forms the plugin declares
     *
     * @return array<string, class-string>
     */
    public function getDynamicForms(): array
    {
        return [Auto::DYNAMIC_FORM => Auto::class];
    }

    /**
     * Get the label of a declared dynamic fields form
     *
     * @param string $form Form name
     */
    public function getDynamicFormLabel(string $form): string
    {
        return _T("Vehicles", "auto");
    }

    /**
     * Get a vehicle, if the user can manage its owner
     *
     * @param string $form  Form name
     * @param int    $id    Vehicle identifier
     * @param Login  $login Current user
     */
    public function getDynamicFormObject(string $form, int $id, Login $login): ?DynamicsInterface
    {
        $vehicle = $this->factory->make(Auto::class, ['login' => $login]);
        if (!$vehicle->load($id)) {
            return null;
        }

        $access = $this->factory->make(VehicleAccess::class, ['login' => $login]);
        return $access->canManageMember((int)$vehicle->getOwnerId()) ? $vehicle : null;
    }

    /**
     * Get the vehicles list, to go back to when a file cannot be sent
     *
     * @param string      $form        Form name
     * @param int         $id          Vehicle identifier
     * @param RouteParser $routeparser Route parser
     */
    public function getDynamicFormReturnUrl(string $form, int $id, RouteParser $routeparser): string
    {
        $access = $this->factory->make(VehicleAccess::class);
        return $routeparser->urlFor($access->isManager() ? 'vehiclesList' : 'myVehiclesList');
    }

    /**
     * Get current logged-in user plugins dashboards
     *
     * @return array<int, string|array<string,mixed>>
     */
    public function getMyDashboards(): array
    {
        $login = $this->login;

        if ($login->isSuperAdmin()) {
            return [];
        }

        return [
            [
                'label' => _T("My cars", "auto"),
                'route' => [
                    'name' => 'myVehiclesList'
                ],
                'icon' => 'oncoming_automobile'
            ]
        ];
    }

    /**
     * Get plugins dashboards
     *
     * @return array<int, string|array<string,mixed>>
     */
    public function getDashboards(): array
    {
        return [];
    }

    /**
     * Get actions contents
     *
     * @param Adherent $member Member instance
     *
     * @return array<int, string|array<string,mixed>>
     */
    public function getListActions(Adherent $member): array
    {
        return [
            [
                'label' => _T("Member's cars", "auto"),
                'route' => [
                    'name' => 'memberVehiclesList',
                    'args' => ['id' => $member->id]
                ],
                'icon' => 'truck pickup grey'
            ],
        ];
    }

    /**
     * Get detailed actions contents
     *
     * @param Adherent $member Member instance
     *
     * @return array<int, string|array<string,mixed>>
     */
    public function getDetailedActions(Adherent $member): array
    {
        return $this->getListActions($member);
    }

    /**
     * Get batch actions contents
     *
     * @return array<int, string|array<string,mixed>>
     */
    public function getBatchActions(): array
    {
        return [];
    }

    /**
     * Is the plugin fully installed (including database, extra configuration, etc.)?
     */
    public function isInstalled(): bool
    {
        return
            $this->zdb->tableExists(AUTO_PREFIX . Auto::TABLE)
            && $this->zdb->tableExists(AUTO_PREFIX . Body::TABLE)
            && $this->zdb->tableExists(AUTO_PREFIX . Brand::TABLE)
            && $this->zdb->tableExists(AUTO_PREFIX . Color::TABLE)
            && $this->zdb->tableExists(AUTO_PREFIX . Finition::TABLE)
            && $this->zdb->tableExists(AUTO_PREFIX . Model::TABLE)
            && $this->zdb->tableExists(AUTO_PREFIX . State::TABLE)
            && $this->zdb->tableExists(AUTO_PREFIX . Transmission::TABLE)
        ;
    }

    /**
     * Create default vehicle types, in the language of the user installing the plugin
     *
     * @param Db $zdb Database instance
     */
    public function installInit(Db $zdb): void
    {
        $types = [
            _T('Car', 'auto') => [
                'name' => VehicleType::REQUIRED,
                'registration' => VehicleType::REQUIRED,
            ],
            _T('Motorbike', 'auto') => [
                'name' => VehicleType::REQUIRED,
                'registration' => VehicleType::REQUIRED,
                'body' => VehicleType::HIDDEN,
                'finition' => VehicleType::HIDDEN,
                'seats' => VehicleType::HIDDEN,
            ],
        ];

        foreach ($types as $name => $fields) {
            $type = new VehicleType($zdb);
            $type->setValue((string)$name);
            $type->setFields($fields);
            $type->store(new: true);
        }
    }

    /**
     * Version of tables installed before plugins versions were recorded
     *
     * Vehicles of a removed member are removed along since 1.1; pictures
     * table has been dropped in 1.2, when pictures were stored on disk only;
     * vehicles have a type since 1.3.
     */
    public function getLegacyDbVersion(): ?float
    {
        $metadata = Factory::createSourceFromAdapter($this->zdb->db);
        /** @var ConstraintObject $constraint */
        foreach ($metadata->getConstraints(PREFIX_DB . AUTO_PREFIX . Auto::TABLE) as $constraint) {
            if (
                $constraint->isForeignKey()
                && $constraint->getColumns() === [Adherent::PK]
                && $constraint->getDeleteRule() !== 'CASCADE'
            ) {
                return 1.0;
            }
        }
        if ($this->zdb->tableExists(AUTO_PREFIX . VehicleType::TABLE)) {
            return null;
        }
        return $this->zdb->tableExists(AUTO_PREFIX . 'pictures') ? 1.1 : 1.2;
    }
}
