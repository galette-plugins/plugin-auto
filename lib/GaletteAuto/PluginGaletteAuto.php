<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2027 The Galette Team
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
use Galette\Core\Plugins\DashboardProviderInterface;
use Galette\Core\Plugins\InstallableInterface;
use Galette\Core\Plugins\MemberActionProviderInterface;
use Galette\Core\Plugins\MenuProviderInterface;
use Galette\Core\Plugins\PermissionsProviderInterface;
use Galette\Core\Plugins\PreferencesProviderInterface;
use Galette\Core\Plugins\PublicPagesProviderInterface;
use Galette\Entity\Adherent;
use Galette\Core\GalettePlugin;
use Laminas\Db\Metadata\Object\ConstraintObject;
use Laminas\Db\Metadata\Source\Factory;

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
    PublicPagesProviderInterface,
    PreferencesProviderInterface,
    PermissionsProviderInterface
{
    #[Inject]
    private readonly Db $zdb; //@phpstan-ignore property.uninitializedReadonly,property.onlyRead (injected from DI)
    #[Inject]
    private readonly Login $login; //@phpstan-ignore property.uninitializedReadonly,property.onlyRead (injected from DI)
    #[Inject]
    private readonly AccessControl $accessControl; //@phpstan-ignore property.uninitializedReadonly,property.onlyRead (injected from DI)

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
                label: _T('Manage brands, colors, states, finitions, bodies and transmissions, and remove models', 'auto'),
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
            if ($login->isAdmin()) {
                $settings[] = [
                    'label' => _T("Preferences", "auto"),
                    'route' => ['name' => 'autoPreferences']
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
     * Get the preferences the plugin declares
     *
     * @return array<string, array<string, mixed>>
     */
    public function getPreferences(): array
    {
        return AutoPreferences::getSchema();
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
                'image' => 'images/dashboard.svg'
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
     * Version of tables installed before plugins versions were recorded
     *
     * Since 1.1, vehicles of a removed member are removed along, and foreign
     * keys are named on MySQL; pictures table has been dropped in 1.2, when
     * pictures were stored on disk only.
     */
    public function getLegacyDbVersion(): ?float
    {
        if ($this->zdb->isPostgres()) {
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
        } elseif (!self::hasNamedForeignKeys($this->zdb)) {
            return 1.0;
        }
        if ($this->zdb->tableExists(AUTO_PREFIX . 'pictures')) {
            return 1.1;
        }
        return null;
    }

    /**
     * Do MySQL foreign keys have the names given since 1.1?
     *
     * Laminas metadata are not used: MariaDB 12 names keys "1", "2"... in every
     * table, and they mix up the ones of all tables.
     *
     * @param Db $zdb Database instance
     */
    public static function hasNamedForeignKeys(Db $zdb): bool
    {
        $table = PREFIX_DB . AUTO_PREFIX . Auto::TABLE;
        $keys = $zdb->queryRows(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS'
            . " WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
            . " AND TABLE_NAME = '$table' AND CONSTRAINT_NAME = '{$table}_id_adh_fkey'"
        );
        return $keys->count() > 0;
    }
}
