<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto\Repository;

use Analog\Analog;
use ArrayObject;
use Galette\Access\AccessControl;
use Galette\Core\Db;
use Galette\Core\History as CoreHistory;
use Galette\Core\Login;
use Galette\Core\ObjectFactory;
use Galette\Core\Plugins;
use Galette\DynamicFields\File;
use Galette\Entity\Adherent;
use Galette\Entity\DynamicFieldsHandle;
use Galette\Entity\Group;
use Galette\Entity\Status;
use GaletteAuto\Auto;
use GaletteAuto\Body;
use GaletteAuto\Brand;
use GaletteAuto\Color;
use GaletteAuto\Filters\AutosList;
use GaletteAuto\Finition;
use GaletteAuto\History;
use GaletteAuto\Model;
use GaletteAuto\Picture;
use GaletteAuto\State;
use GaletteAuto\Transmission;
use GaletteAuto\VehicleType;
use Laminas\Db\Sql\Expression;
use Laminas\Db\Sql\Select;

/**
 * Vehicles repository
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Vehicles
{
    private int $count = 0;

    /**
     * Constructor
     *
     * @param Plugins       $plugins Plugins instance
     * @param Db            $zdb     Database instance
     * @param Login         $login   Login instance
     * @param CoreHistory   $history Galette history, logs changes
     * @param ObjectFactory $factory Object factory
     * @param AccessControl $access  Access control
     */
    public function __construct(
        private readonly Plugins $plugins,
        private readonly Db $zdb,
        private readonly Login $login,
        private readonly CoreHistory $history,
        private readonly ObjectFactory $factory,
        private readonly AccessControl $access
    ) {
    }

    /**
     * Get vehicles, with their properties and owner, in a few queries
     *
     * Without member nor public restriction, vehicles are the ones current
     * user manages: every one when granted to manage vehicles everywhere, the
     * ones of the members of the groups it is granted on, their own ones.
     *
     * @param ?AutosList $filters Filters
     * @param ?int       $id_adh  Only vehicles of this member
     * @param bool       $mine    Only current user vehicles
     * @param bool       $public  Public list: every vehicle
     *
     * @return array<int, Auto>
     */
    public function getList(
        ?AutosList $filters = null,
        ?int $id_adh = null,
        bool $mine = false,
        bool $public = false
    ): array {
        $select = $this->buildSelect();

        if ($mine) {
            $select->where(['a.' . Adherent::PK => $this->login->id]);
        } elseif ($id_adh !== null) {
            $select->where(['a.' . Adherent::PK => $id_adh]);
        } elseif (!$public) {
            $scope = $this->access->getGroupScope('auto:manage', $this->login);
            if ($scope !== null) {
                $members = [(int)$this->login->id];
                if ($scope !== []) {
                    $members = array_merge($members, $this->getGroupsMembers($scope));
                }
                $select->where->in('a.' . Adherent::PK, $members);
            }
        }

        $this->proceedCount($select, $filters);
        $this->setOrder($select, $filters, $public);
        $filters?->setLimits($select);

        $rows = $this->zdb->execute($select)->toArray();
        $owners = $this->loadOwners(array_column($rows, Adherent::PK));

        $vehicles = [];
        foreach ($rows as $row) {
            $vehicle = $this->factory->make(Auto::class, ['args' => new ArrayObject($row)]);
            $id_owner = (int)$row[Adherent::PK];
            if (isset($owners[$id_owner])) {
                $vehicle->setOwnerMember($owners[$id_owner]);
            }
            $vehicles[] = $vehicle;
        }
        return $vehicles;
    }

    /**
     * Get count for last list
     */
    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * Get vehicles owners
     *
     * @param array<int> $ids Vehicles IDs
     *
     * @return array<int, int> Owners IDs, per vehicle ID; missing vehicles are left out
     */
    public function getOwners(array $ids): array
    {
        if (count($ids) === 0) {
            return [];
        }

        $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE);
        $select->columns([Auto::PK, Adherent::PK])->where->in(Auto::PK, $ids);
        $owners = [];
        foreach ($this->zdb->execute($select) as $row) {
            $owners[(int)$row[Auto::PK]] = (int)$row[Adherent::PK];
        }
        return $owners;
    }

    /**
     * Store a vehicle, and its history when a tracked value changed
     *
     * @param Auto $vehicle Vehicle
     *
     * @throws \Throwable
     */
    public function store(Auto $vehicle): void
    {
        $new = $vehicle->getId() === null;
        $transaction = !$this->zdb->inTransaction();

        try {
            if ($transaction) {
                $this->zdb->beginTransaction();
            }

            if ($new) {
                $vehicle->setCreationDate(date('Y-m-d'));
                $insert = $this->zdb->insert(AUTO_PREFIX . Auto::TABLE);
                $insert->values($vehicle->getStorableValues());
                $this->zdb->execute($insert);
                /** @phpstan-ignore-next-line */
                $vehicle->setId((int)$this->zdb->driver->getLastGeneratedValue(
                    $this->zdb->isPostgres()
                        ? PREFIX_DB . AUTO_PREFIX . Auto::TABLE . '_id_seq'
                        : null
                ));
                $this->history->add(
                    _T("New car added", "auto"),
                    strtoupper((string)$vehicle->getName())
                );
            } else {
                $update = $this->zdb->update(AUTO_PREFIX . Auto::TABLE);
                $update->set($vehicle->getStorableValues())->where([Auto::PK => $vehicle->getId()]);
                //no affected rows does not mean an error, but nothing to change
                if ($this->zdb->execute($update)->count() > 0) {
                    $this->history->add(
                        _T("Car updated", "auto"),
                        strtoupper((string)$vehicle->getName())
                    );
                }
            }

            $history = $vehicle->getHistory();
            $current = $vehicle->getHistoryValues();
            $latest = $new ? false : $history->getLatest();
            $changed = $new;
            if ($latest !== false) {
                foreach ($current as $key => $value) {
                    if ($key !== 'history_date' && (string)$latest[$key] !== (string)$value) {
                        $changed = true;
                        break;
                    }
                }
            }
            if ($changed) {
                $history->register($current);
                $history->load((int)$vehicle->getId());
            }

            $vehicle->storeDynamicFields();

            if ($transaction) {
                $this->zdb->commit();
            }
        } catch (\Throwable $e) {
            if ($transaction) {
                $this->zdb->rollback();
            }
            Analog::log(
                '[' . static::class . '] Cannot ' . ($new ? 'add' : 'update') . ' vehicle #' . ($vehicle->getId() ?? '')
                . ' | ' . $e->getMessage(),
                Analog::ERROR
            );
            throw $e;
        }
    }

    /**
     * Remove vehicles, with their history and photos
     *
     * @param array<int> $ids Vehicles IDs
     *
     * @throws \Throwable
     */
    public function remove(array $ids): void
    {
        $transaction = !$this->zdb->inTransaction();

        try {
            if ($transaction) {
                $this->zdb->beginTransaction();
            }

            $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE, 'a');
            $select->columns([Auto::PK, 'car_name'])->join(
                ['m' => PREFIX_DB . AUTO_PREFIX . Model::TABLE],
                'a.' . Model::PK . ' = m.' . Model::PK,
                [Model::FIELD]
            )->join(
                ['b' => PREFIX_DB . AUTO_PREFIX . Brand::TABLE],
                'm.' . Brand::PK . ' = b.' . Brand::PK,
                [Brand::FIELD]
            )->where->in('a.' . Auto::PK, $ids);

            $infos = '';
            $pictures = [];
            foreach ($this->zdb->execute($select) as $vehicle) {
                $str_v = $vehicle[Auto::PK] . ' - ' . $vehicle['car_name']
                    . ' (' . $vehicle[Brand::FIELD] . ' ' . $vehicle[Model::FIELD] . ')';
                $infos .= $str_v . "\n";

                $picture = new Picture($this->plugins, (int)$vehicle[Auto::PK]);
                if ($picture->hasPicture()) {
                    $pictures[$str_v] = $picture;
                }
            }

            //a rolled back transaction cannot restore files: remove them once changes are committed,
            //unless the transaction belongs to the caller - such as a member removal
            if (!$transaction) {
                $this->removePictures($pictures);
            }

            $delete = $this->zdb->delete(AUTO_PREFIX . History::TABLE);
            $delete->where->in(Auto::PK, $ids);
            $this->zdb->execute($delete);

            //names of dynamic files are built from their values
            $files = File::getStoredFiles($this->zdb, Auto::DYNAMIC_FORM, $ids);
            $delete = $this->zdb->delete(DynamicFieldsHandle::TABLE);
            $delete->where(['field_form' => Auto::DYNAMIC_FORM]);
            $delete->where->in('item_id', $ids);
            $this->zdb->execute($delete);
            $this->zdb->afterCommit(fn() => File::removeFiles($files));

            $delete = $this->zdb->delete(AUTO_PREFIX . Auto::TABLE);
            $delete->where->in(Auto::PK, $ids);
            $this->zdb->execute($delete);

            $this->history->add(
                _T("Delete vehicles cards", "auto"),
                $infos
            );

            if ($transaction) {
                $this->zdb->commit();
                $this->removePictures($pictures);
            }
        } catch (\Throwable $e) {
            if ($transaction) {
                $this->zdb->rollback();
            }
            Analog::log(
                '[' . static::class . '] Cannot remove vehicles #' . implode(', #', $ids) . ' | ' . $e->getMessage(),
                Analog::ERROR
            );
            throw $e;
        }
    }

    /**
     * Remove vehicles pictures files
     *
     * @param array<string, Picture> $pictures Pictures, indexed by vehicle description
     */
    private function removePictures(array $pictures): void
    {
        foreach ($pictures as $str_v => $picture) {
            if (!$picture->delete()) {
                Analog::log('Unable to delete picture for vehicle ' . $str_v, Analog::ERROR);
                continue;
            }
            $this->history->add(
                _T("Vehicle picture deleted", "auto"),
                $str_v
            );
        }
    }

    /**
     * Remove a member's vehicles, with their history and photos
     *
     * Member is also dropped from the history of vehicles they formerly
     * owned: they are part of its primary key.
     *
     * @param int $id_adh Member ID
     *
     * @throws \Throwable
     */
    public function removeForMember(int $id_adh): void
    {
        $transaction = !$this->zdb->inTransaction();

        try {
            if ($transaction) {
                $this->zdb->beginTransaction();
            }

            $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE);
            $select->columns([Auto::PK])->where([Adherent::PK => $id_adh]);
            $ids = array_map(
                fn($row) => (int)$row[Auto::PK],
                $this->zdb->execute($select)->toArray()
            );

            if (count($ids) > 0) {
                $this->remove($ids);
            }

            $delete = $this->zdb->delete(AUTO_PREFIX . History::TABLE);
            $delete->where([Adherent::PK => $id_adh]);
            $this->zdb->execute($delete);

            if ($transaction) {
                $this->zdb->commit();
            }
        } catch (\Throwable $e) {
            if ($transaction) {
                $this->zdb->rollback();
            }
            Analog::log(
                '[' . static::class . '] Cannot remove vehicles of member #' . $id_adh . ' | ' . $e->getMessage(),
                Analog::ERROR
            );
            throw $e;
        }
    }

    /**
     * Build vehicles select, joining their properties
     */
    private function buildSelect(): Select
    {
        $select = $this->zdb->select(AUTO_PREFIX . Auto::TABLE, 'a');
        //only the model and the type are mandatory
        $joins = [
            'co' => [Color::TABLE, Color::PK, [Color::FIELD], Select::JOIN_LEFT],
            'bo' => [Body::TABLE, Body::PK, [Body::FIELD], Select::JOIN_LEFT],
            'st' => [State::TABLE, State::PK, [State::FIELD], Select::JOIN_LEFT],
            'tr' => [Transmission::TABLE, Transmission::PK, [Transmission::FIELD], Select::JOIN_LEFT],
            'fi' => [Finition::TABLE, Finition::PK, [Finition::FIELD], Select::JOIN_LEFT],
            'mo' => [Model::TABLE, Model::PK, [Model::FIELD, Brand::PK], Select::JOIN_INNER],
            'ty' => [VehicleType::TABLE, VehicleType::PK, [VehicleType::FIELD], Select::JOIN_INNER],
        ];
        foreach ($joins as $alias => [$table, $pk, $columns, $type]) {
            $select->join(
                name: [$alias => PREFIX_DB . AUTO_PREFIX . $table],
                on: 'a.' . $pk . ' = ' . $alias . '.' . $pk,
                columns: $columns,
                type: $type
            );
        }
        $select->join(
            ['br' => PREFIX_DB . AUTO_PREFIX . Brand::TABLE],
            'mo.' . Brand::PK . ' = br.' . Brand::PK,
            [Brand::FIELD]
        );
        return $select;
    }

    /**
     * Order the list, by vehicle name unless filters ask otherwise
     *
     * Owners names are hidden on the public list for members who do not
     * appear in the members list: sorting on them would give them away.
     *
     * @param Select     $select  Select to order
     * @param ?AutosList $filters Filters
     * @param bool       $public  Public list
     */
    private function setOrder(Select $select, ?AutosList $filters, bool $public): void
    {
        $orderby = $filters->orderby ?? AutosList::ORDERBY_NAME;
        $direction = $filters?->getDirection() ?? 'ASC';
        if ($public && $orderby === AutosList::ORDERBY_OWNER) {
            $orderby = AutosList::ORDERBY_NAME;
        }

        $order = [];
        switch ($orderby) {
            case AutosList::ORDERBY_OWNER:
                $select->join(
                    ['ad' => PREFIX_DB . Adherent::TABLE],
                    'a.' . Adherent::PK . ' = ad.' . Adherent::PK,
                    []
                );
                $order[] = 'ad.nom_adh ' . $direction;
                $order[] = 'ad.prenom_adh ' . $direction;
                break;
            case AutosList::ORDERBY_BRAND:
                $order[] = 'br.' . Brand::FIELD . ' ' . $direction;
                $order[] = 'mo.' . Model::FIELD . ' ' . $direction;
                break;
            case AutosList::ORDERBY_MODEL:
                $order[] = 'mo.' . Model::FIELD . ' ' . $direction;
                $order[] = 'br.' . Brand::FIELD . ' ' . $direction;
                break;
            case AutosList::ORDERBY_TYPE:
                $order[] = 'ty.' . VehicleType::FIELD . ' ' . $direction;
                break;
        }
        $order[] = 'a.car_name ' . ($orderby === AutosList::ORDERBY_NAME ? $direction : 'ASC');
        $order[] = 'a.' . Auto::PK . ' ASC';

        $select->order($order);
    }

    /**
     * Load owners, in one query
     *
     * @param array<int|string> $ids Members IDs
     *
     * @return array<int, Adherent>
     */
    private function loadOwners(array $ids): array
    {
        $ids = array_unique(array_map(intval(...), $ids));
        if (count($ids) === 0) {
            return [];
        }

        $select = $this->zdb->select(Adherent::TABLE, 'a');
        $select->join(
            ['s' => PREFIX_DB . Status::TABLE],
            'a.' . Status::PK . ' = s.' . Status::PK,
            ['priorite_statut']
        )->where->in('a.' . Adherent::PK, $ids);

        $owners = [];
        foreach ($this->zdb->execute($select) as $row) {
            $owners[(int)$row[Adherent::PK]] = $this->factory->make(Adherent::class, ['args' => $row, 'deps' => false]);
        }
        return $owners;
    }

    /**
     * Get members of some groups
     *
     * @param array<int> $groups Groups identifiers
     *
     * @return array<int>
     */
    private function getGroupsMembers(array $groups): array
    {
        $select = $this->zdb->select(Group::GROUPSUSERS_TABLE);
        $select->columns([Adherent::PK])->where->in(Group::PK, $groups);

        $members = [];
        foreach ($this->zdb->execute($select) as $row) {
            $members[] = (int)$row[Adherent::PK];
        }
        return $members;
    }

    /**
     * Count vehicles from the query
     *
     * @param Select     $select  Original select
     * @param ?AutosList $filters Filters
     */
    private function proceedCount(Select $select, ?AutosList $filters): void
    {
        $countSelect = clone $select;
        $countSelect->reset($countSelect::COLUMNS);
        $countSelect->reset($countSelect::JOINS);
        $countSelect->reset($countSelect::ORDER);
        $countSelect->columns(
            [
                'count' => new Expression('count(DISTINCT a.' . Auto::PK . ')')
            ]
        );

        $this->count = (int)$this->zdb->execute($countSelect)->current()['count'];
        if ($this->count > 0 && $filters !== null) {
            $filters->setCounter($this->count);
        }
    }
}
