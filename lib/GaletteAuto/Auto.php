<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto;

use ArrayObject;
use Analog\Analog;
use Galette\Core\Db;
use Galette\Core\Login;
use Galette\Core\ObjectFactory;
use Galette\Core\Plugins;
use Galette\Core\Preferences;
use Galette\DynamicFields\DynamicField;
use Galette\Entity\Adherent;
use Galette\Features\Dynamics;
use Galette\Interfaces\DynamicsInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Vehicle entity for galette Auto plugin
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class Auto implements DynamicsInterface
{
    use Dynamics;

    public const string TABLE = 'cars';
    public const string PK = 'id_car';
    /** Dynamic fields form name; never change it, stored values refer to it */
    public const string DYNAMIC_FORM = 'auto_vehicle';

    public const int FUEL_PETROL = 1;
    public const int FUEL_DIESEL = 2;
    public const int FUEL_GAS = 3;
    public const int FUEL_ELECTRICITY = 4;
    public const int FUEL_BIO = 5;
    public const int FUEL_HYBRID = 6;
    public const int FUEL_TWO_STROKE = 7;

    /**
     * Fields that can be posted, in the order they are checked
     *
     * @var array<string>
     */
    private const array POSTED_FIELDS = [
        'type',
        'registration',
        'name',
        'first_registration_date',
        'first_circulation_date',
        'mileage',
        'comment',
        'chassis_number',
        'seats',
        'horsepower',
        'engine_size',
        'fuel',
        'finition',
        'color',
        'model',
        'transmission',
        'body',
        'state',
        'owner_id'
    ];

    private ?int $id = null;
    private ?string $registration = null;
    private ?string $name = null;
    private ?string $first_registration_date = null;
    private ?string $first_circulation_date = null;
    private ?int $mileage = null;
    private ?string $comment = null;
    private ?string $chassis_number = null;
    private ?int $seats = null;
    private ?int $horsepower = null;
    private ?int $engine_size = null;
    private ?string $creation_date = null;
    private ?int $fuel = null;

    //External objects
    private ?Picture $picture = null;
    private VehicleType $type;
    private readonly Finition $finition;
    private readonly Color $color;
    private Model $model;
    private readonly Transmission $transmission;
    private readonly Body $body;
    private ?History $history = null;
    private readonly State $state;
    private ?int $owner_id = null;
    private ?Adherent $owner = null;

    /** @var array<string, string> */
    private array $propnames; //textual properties names

    /** @var array<int, string> */
    private array $errors = [];

    /**
     * Default constructor
     *
     * @param Plugins                     $plugins     Plugins
     * @param Db                          $zdb         Database instance
     * @param ObjectFactory               $factory     Object factory
     * @param Login                       $login       Login instance
     * @param Preferences                 $preferences Preferences instance
     * @param ?ArrayObject<string, mixed> $args        A resultset row to load
     */
    public function __construct(
        private readonly Plugins $plugins,
        private readonly Db $zdb,
        private readonly ObjectFactory $factory,
        private readonly Login $login,
        private readonly Preferences $preferences,
        ?ArrayObject $args = null
    ) {
        $this->propnames = [
            'type'                      => mb_strtolower(_T("Vehicle type", "auto")),
            'name'                      => mb_strtolower(_T("Name", "auto")),
            'model'                     => mb_strtolower(_T("Model", "auto")),
            'registration'              => mb_strtolower(_T("Registration number", "auto")),
            'first_registration_date'   => mb_strtolower(_T("First registration date", "auto")),
            'first_circulation_date'    => mb_strtolower(_T("First circulation date", "auto")),
            'mileage'                   => mb_strtolower(_T("Mileage", "auto")),
            'seats'                     => mb_strtolower(_T("Seats", "auto")),
            'horsepower'                => mb_strtolower(_T("Horsepower", "auto")),
            'engine_size'               => mb_strtolower(_T("Engine size", "auto")),
            'chassis_number'            => mb_strtolower(_T("Chassis number", "auto")),
            'comment'                   => mb_strtolower(_T("Comment", "auto")),
            'color'                     => mb_strtolower(_T("Color", "auto")),
            'state'                     => mb_strtolower(_T("State", "auto")),
            'finition'                  => mb_strtolower(_T("Finition", "auto")),
            'transmission'              => mb_strtolower(_T("Transmission", "auto")),
            'body'                      => mb_strtolower(_T("Body", "auto")),
            'fuel'                      => mb_strtolower(_T("Fuel", "auto")),
        ];

        $this->type = new VehicleType($this->zdb);
        $this->model = new Model($this->zdb);
        $this->color = new Color($this->zdb);
        $this->state = new State($this->zdb);
        $this->transmission = new Transmission($this->zdb);
        $this->finition = new Finition($this->zdb);
        $this->body = new Body($this->zdb);
        if ($args instanceof ArrayObject) {
            $this->loadFromRS($args);
        }
    }

    /**
     * Loads a car from its id
     *
     * @param int $id the identifiant for the car to load
     */
    public function load(int $id): bool
    {
        try {
            $select = $this->zdb->select(AUTO_PREFIX . self::TABLE);
            $select->where(
                [
                    self::PK => $id
                ]
            );

            $results = $this->zdb->execute($select);
            $result = $results->current();
            if (!$result instanceof ArrayObject) {
                throw new \RuntimeException('Vehicle not found');
            }
            $this->loadFromRS($result);
            return true;
        } catch (\Exception $e) {
            Analog::log(
                '[' . static::class . '] Cannot load vehicle #' . $id . ' | ' . $e->getMessage(),
                Analog::ERROR
            );
            return false;
        }
    }

    /**
     * Populate object from a resultset row
     *
     * @param ArrayObject<string, mixed> $r a resultset row
     */
    private function loadFromRS(ArrayObject $r): void
    {
        $this->id = (int)$r[self::PK];
        $this->registration = (string)$r['car_registration'];
        $this->name = (string)$r['car_name'];
        $this->first_registration_date = $r['car_first_registration_date'] !== null
            ? (string)$r['car_first_registration_date']
            : null;
        $this->first_circulation_date = $r['car_first_circulation_date'] !== null
            ? (string)$r['car_first_circulation_date']
            : null;
        $this->mileage = $r['car_mileage'] !== null ? (int)$r['car_mileage'] : null;
        $this->comment = $r['car_comment'] !== null ? (string)$r['car_comment'] : null;
        $this->chassis_number = $r['car_chassis_number'] !== null ? (string)$r['car_chassis_number'] : null;
        $this->seats = $r['car_seats'] !== null ? (int)$r['car_seats'] : null;
        $this->horsepower = $r['car_horsepower'] !== null ? (int)$r['car_horsepower'] : null;
        $this->engine_size = $r['car_engine_size'] !== null ? (int)$r['car_engine_size'] : null;
        $this->creation_date = (string)$r['car_creation_date'];
        $this->fuel = $r['car_fuel'] !== null ? (int)$r['car_fuel'] : null;
        $this->loadProperties($r);
        $this->setOwner((int)$r[Adherent::PK]);
    }

    /**
     * Load the type, the model and the other properties of the vehicle
     *
     * @param ArrayObject<string, mixed> $r a resultset row
     */
    private function loadProperties(ArrayObject $r): void
    {
        //External objects, from the row when they have been joined
        if (isset($r[VehicleType::FIELD])) {
            $this->type->loadFromRow($r);
        } else {
            $this->type->load((int)$r[VehicleType::PK]);
        }
        foreach (['finition', 'color', 'transmission', 'body', 'state'] as $property) {
            $class = $this->$property::class;
            if ($r[$class::PK] === null) {
                //property is optional
                $this->$property->reset();
            } elseif (isset($r[$class::FIELD])) {
                $this->$property->loadFromRow($r);
            } else {
                $this->$property->load((int)$r[$class::PK]);
            }
        }
        $this->model = isset($r[Model::FIELD])
            ? new Model($this->zdb, $r)
            : new Model($this->zdb, (int)$r[Model::PK]);
    }

    /**
     * Return the list of available fuels
     *
     * @return array<int, string> List of fuels
     */
    public function listFuels(): array
    {
        //TODO: make this list configurable?
        return [
            self::FUEL_PETROL       => _T("Petrol", "auto"),
            self::FUEL_DIESEL       => _T("Diesel", "auto"),
            self::FUEL_GAS          => _T("Gas", "auto"),
            self::FUEL_HYBRID       => _T("Hybrid", "auto"),
            self::FUEL_ELECTRICITY  => _T("Electricity", "auto"),
            self::FUEL_BIO          => _T("Bio", "auto"),
            //TRANS: petrol and oil mix of mopeds and two-stroke engines
            self::FUEL_TWO_STROKE   => _T("Two-stroke mix", "auto")
        ];
    }

    /**
     * Get values to store in database
     *
     * @return array<string, mixed>
     */
    public function getStorableValues(): array
    {
        return [
            //not nullable, even when the type does not use them
            'car_name'                      => $this->name ?? '',
            'car_registration'              => $this->registration ?? '',
            'car_first_registration_date'   => $this->first_registration_date,
            'car_first_circulation_date'    => $this->first_circulation_date,
            'car_mileage'                   => $this->mileage,
            'car_comment'                   => $this->comment,
            'car_creation_date'             => $this->creation_date,
            'car_chassis_number'            => $this->chassis_number,
            'car_seats'                     => $this->seats,
            'car_horsepower'                => $this->horsepower,
            'car_engine_size'               => $this->engine_size,
            'car_fuel'                      => $this->fuel,
            Color::PK                       => $this->color->getId(),
            Body::PK                        => $this->body->getId(),
            State::PK                       => $this->state->getId(),
            Transmission::PK                => $this->transmission->getId(),
            Finition::PK                    => $this->finition->getId(),
            Model::PK                       => $this->model->getId(),
            VehicleType::PK                 => $this->type->getId(),
            Adherent::PK                    => $this->owner_id
        ];
    }

    /**
     * Get values tracked in history, as they are now
     *
     * @return array<string, mixed>
     */
    public function getHistoryValues(): array
    {
        return [
            self::PK            => $this->id,
            Adherent::PK        => $this->owner_id,
            'history_date'      => date('Y-m-d H:i:s'),
            'car_registration'  => $this->registration ?? '',
            Color::PK           => $this->color->getId(),
            State::PK           => $this->state->getId()
        ];
    }

    /**
     * Does the current car has a picture?
     */
    public function hasPicture(): bool
    {
        return $this->getPicture()->hasPicture();
    }

    /**
     * Set car's owner to current logged user
     *
     * @param Login $login Login instance
     */
    public function appropriateCar(Login $login): void
    {
        $this->setOwner((int)$login->id);
    }

    /**
     * Returns plain text property name, generally used for translations
     *
     * @param string $name property name
     *
     * @return string property
     */
    public function getPropName(string $name): string
    {
        if (isset($this->propnames[$name])) {
            return $this->propnames[$name];
        } else {
            throw new \UnexpectedValueException('Unknown propname ' . $name);
        }
    }

    /**
     * Check posted values validity
     *
     * @param array<string,mixed>                   $post   All values to check, basically the $_POST array
     *                                                      after sending the form
     * @param VehicleAccess                         $access Access rules for current user
     * @param ?array<string, UploadedFileInterface> $files  Uploaded files; required dynamic files are not checked when null
     */
    public function check(array $post, VehicleAccess $access, ?array $files = null): bool
    {
        $this->errors = [];

        //check for required fields, and correct values; the type comes
        //first, its fields modes apply to the following ones
        foreach (self::POSTED_FIELDS as $prop) {
            $value = $post[$prop] ?? null;

            if ($prop !== 'owner_id' && $this->type->isHidden($prop)) {
                //the type does not use this field: posted value is ignored,
                //stored one is kept should the vehicle change type again
                continue;
            }

            if (($value == '' || $value == null) && $prop !== 'owner_id' && $this->type->isRequired($prop)) {
                $this->errors[] = str_replace(
                    '%field',
                    '<a href="#' . $prop . '">' . $this->getPropName($prop) . '</a>',
                    _T("- Mandatory field %field empty.")
                );
                continue;
            }

            switch ($prop) {
                //string values with special check
                case 'registration':
                    if (mb_strlen((string)$value) <= 10) {
                        $this->registration = (string)$value;
                    } else {
                        $this->errors[] = str_replace(
                            [
                                '%maxsize',
                                '%field',
                                '%cursize'
                            ],
                            [
                                '10',
                                $this->getPropName($prop),
                                (string)mb_strlen((string)$value)
                            ],
                            _T("- Maximum size for %field is %maxsize (current %cursize)!", "auto")
                        );
                    }
                    break;
                    //string values, no check
                case 'name':
                    $this->name = (string)$value;
                    break;
                case 'comment':
                    $this->comment = $value !== null && $value !== '' ? (string)$value : null;
                    break;
                case 'chassis_number':
                    $this->chassis_number = $value !== null && $value !== '' ? (string)$value : null;
                    break;
                    //dates
                case 'first_registration_date':
                case 'first_circulation_date':
                    $this->checkDate($prop, (string)$value);
                    break;
                    //numeric values
                case 'mileage':
                case 'seats':
                case 'horsepower':
                case 'engine_size':
                    $this->checkNumber($prop, (string)$value);
                    break;
                    //constants
                case 'fuel':
                    if ($value === null || $value === '') {
                        $this->fuel = null;
                    } elseif (in_array((int)$value, array_keys($this->listFuels()), strict: true)) {
                        $this->fuel = (int)$value;
                    } else {
                        $this->errors[] = _T("- You must choose a fuel in the list", "auto");
                    }
                    break;
                    //external objects
                case 'finition':
                case 'color':
                case 'transmission':
                case 'body':
                case 'state':
                    if ((int)$value <= 0) {
                        //optional property, unset
                        $this->clearField($prop);
                        break;
                    }
                    //a chosen value is checked like the model and the type
                    // no break
                case 'type':
                case 'model':
                    if ((int)$value <= 0 || !$this->$prop->load((int)$value)) {
                        $this->errors[] = str_replace(
                            '%s',
                            '<a href="#' . $prop . '">' . $this->getPropName($prop) . '</a>',
                            _T("- You must choose a %s in the list", "auto")
                        );
                    }
                    break;
                case 'owner_id':
                    if (isset($post['change_owner']) || $this->id === null) {
                        $value = (int)$value;
                        if (!$access->isManager()) {
                            //simple members only own their vehicles
                            $value = $access->getMemberId();
                        }
                        if ($value <= 0) {
                            $this->errors[] = _T("- you must attach an owner to this car", "auto");
                        } elseif (!$access->canManageMember($value)) {
                            Analog::log(
                                'Trying to attach vehicle to member #' . $value
                                . ' (user #' . $access->getMemberId() . ')',
                                Analog::WARNING
                            );
                            $this->errors[] = _T("- you cannot attach this car to this member", "auto");
                        } else {
                            $this->setOwner($value);
                        }
                    }
                    break;
            }//switch
        }//foreach

        //delete photo
        if (isset($post['del_photo']) && !$this->getPicture()->delete()) {
            $this->errors[] = _T("An error occurred while trying to delete car's photo", "auto");
        }

        //fields the type hides or requires are asked for with isDynamicField*()
        //their errors are added to the list
        $valid = $this->dynamicsCheck(post: $post, required: [], disabled: [], files: $files);

        return $valid && $this->errors === [];
    }

    /**
     * Check a posted date, and set it if it is valid
     *
     * @param string $prop  Field name
     * @param string $value Posted value
     */
    private function checkDate(string $prop, string $value): void
    {
        if ($value === '') {
            $this->clearField($prop);
            return;
        }

        $date = \DateTime::createFromFormat(__("Y-m-d"), $value);
        if ($date === false) {
            //try with non localized date
            $date = \DateTime::createFromFormat("Y-m-d", $value);
        }
        if ($date === false) {
            $this->errors[] = sprintf(
                //TRANS: %1$s is the date format, %2$s is the field name
                _T('- Wrong date format (%1$s) for %2$s!'),
                __("Y-m-d"),
                $this->getPropName($prop)
            );
        } elseif ($prop === 'first_registration_date') {
            $this->first_registration_date = $date->format('Y-m-d');
        } else {
            $this->first_circulation_date = $date->format('Y-m-d');
        }
    }

    /**
     * Check a posted number, and set it if it is valid
     *
     * @param string $prop  Field name
     * @param string $value Posted value
     */
    private function checkNumber(string $prop, string $value): void
    {
        $number = str_replace(' ', '', $value);
        if ($number === '') {
            $this->clearField($prop);
        } elseif (is_numeric($number)) {
            $this->$prop = (int)$number;
        } else {
            $this->errors[] = str_replace(
                '%s',
                '<a href="#' . $prop . '">' . $this->getPropName($prop) . '</a>',
                _T("- You must enter a positive integer for %s", "auto")
            );
        }
    }

    /**
     * Clear an optional field left empty
     *
     * @param string $prop Field name
     */
    private function clearField(string $prop): void
    {
        switch ($prop) {
            case 'name':
            case 'registration':
                //not nullable
                $this->$prop = '';
                break;
            case 'finition':
            case 'color':
            case 'transmission':
            case 'body':
            case 'state':
                $this->$prop->reset();
                break;
            case 'first_registration_date':
            case 'first_circulation_date':
            case 'mileage':
            case 'comment':
            case 'chassis_number':
            case 'seats':
            case 'horsepower':
            case 'engine_size':
            case 'fuel':
                $this->$prop = null;
                break;
        }
    }

    /**
     * Get errors
     *
     * @return array<string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Handle car picture upload
     *
     * @param array<UploadedFileInterface> $files Files sent
     */
    public function handleFiles(array $files): bool
    {
        $this->errors = [];
        $this->picture = new Picture($this->plugins, (int)$this->id);
        if (!$this->picture->upload(request_files: $files, key: 'photo', preferences: $this->preferences)) {
            $this->errors = array_merge($this->errors, $this->picture->uploadErrors());
        }
        //files of dynamic fields; errors are added to the list
        $this->dynamicsFiles($files);

        return !count($this->errors);
    }

    /**
     * Get login dynamic fields are checked against
     */
    private function getDynamicsLogin(): Login
    {
        return $this->login;
    }

    /**
     * Get preferences uploaded files are checked against
     */
    private function getDynamicsPreferences(): Preferences
    {
        return $this->preferences;
    }

    /**
     * Is a dynamic field hidden for the vehicle type?
     *
     * @param DynamicField $field Dynamic field
     */
    public function isDynamicFieldHidden(DynamicField $field): bool
    {
        return $this->type->isHidden(VehicleType::DYNAMIC_PREFIX . $field->getId());
    }

    /**
     * Is a dynamic field required for the vehicle type?
     *
     * @param DynamicField $field Dynamic field
     */
    public function isDynamicFieldRequired(DynamicField $field): bool
    {
        return $this->type->isRequired(VehicleType::DYNAMIC_PREFIX . $field->getId());
    }

    /**
     * Store dynamic fields values, once the vehicle is stored, in the same transaction
     *
     * @throws \RuntimeException
     */
    public function storeDynamicFields(): void
    {
        if (!$this->dynamicsStore(transaction: true)) {
            throw new \RuntimeException('Unable to store dynamic fields of vehicle #' . $this->id);
        }
    }

    /**
     * Get vehicle ID
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get vehicle name
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Get registration
     */
    public function getRegistration(): ?string
    {
        return $this->registration;
    }

    /**
     * Get first registration date, as Y-m-d
     */
    public function getFirstRegistrationDate(): ?string
    {
        return $this->first_registration_date;
    }

    /**
     * Get first circulation date, as Y-m-d
     */
    public function getFirstCirculationDate(): ?string
    {
        return $this->first_circulation_date;
    }

    /**
     * Get year of first circulation
     */
    public function getFirstCirculationYear(): ?int
    {
        if (empty($this->first_circulation_date)) {
            return null;
        }
        return (int)substr($this->first_circulation_date, 0, 4);
    }

    /**
     * Get creation date, as Y-m-d
     */
    public function getCreationDate(): ?string
    {
        return $this->creation_date;
    }

    /**
     * Get mileage
     */
    public function getMileage(): ?int
    {
        return $this->mileage;
    }

    /**
     * Get comment
     */
    public function getComment(): ?string
    {
        return $this->comment;
    }

    /**
     * Get chassis number
     */
    public function getChassisNumber(): ?string
    {
        return $this->chassis_number;
    }

    /**
     * Get number of seats
     */
    public function getSeats(): ?int
    {
        return $this->seats;
    }

    /**
     * Get horsepower
     */
    public function getHorsepower(): ?int
    {
        return $this->horsepower;
    }

    /**
     * Get engine size
     */
    public function getEngineSize(): ?int
    {
        return $this->engine_size;
    }

    /**
     * Get fuel, one of the FUEL_* constants
     */
    public function getFuel(): ?int
    {
        return $this->fuel;
    }

    /**
     * Get fuel label
     */
    public function getFuelLabel(): ?string
    {
        if ($this->fuel === null) {
            return null;
        }
        return $this->listFuels()[$this->fuel] ?? null;
    }

    /**
     * Set vehicle type
     *
     * @param VehicleType $type Vehicle type
     */
    public function setType(VehicleType $type): self
    {
        $this->type = $type;
        return $this;
    }

    /**
     * Get vehicle type
     */
    public function getType(): VehicleType
    {
        return $this->type;
    }

    /**
     * Get model
     */
    public function getModel(): Model
    {
        return $this->model;
    }

    /**
     * Get color
     */
    public function getColor(): Color
    {
        return $this->color;
    }

    /**
     * Get state
     */
    public function getState(): State
    {
        return $this->state;
    }

    /**
     * Get transmission
     */
    public function getTransmission(): Transmission
    {
        return $this->transmission;
    }

    /**
     * Get finition
     */
    public function getFinition(): Finition
    {
        return $this->finition;
    }

    /**
     * Get body
     */
    public function getBody(): Body
    {
        return $this->body;
    }

    /**
     * Get owner ID
     */
    public function getOwnerId(): ?int
    {
        return $this->owner_id;
    }

    /**
     * Get owner, loaded on first call
     */
    public function getOwner(): Adherent
    {
        if ($this->owner === null) {
            $this->owner = $this->factory->make(Adherent::class, ['deps' => false]);
            if ($this->owner_id !== null && $this->owner_id > 0) {
                $this->owner->load($this->owner_id);
            }
        }
        return $this->owner;
    }

    /**
     * Set owner
     *
     * @param int $id_adh Member ID
     */
    public function setOwner(int $id_adh): self
    {
        $this->owner_id = $id_adh;
        $this->owner = null;
        return $this;
    }

    /**
     * Set owner from an already loaded member
     *
     * @param Adherent $owner Owner
     */
    public function setOwnerMember(Adherent $owner): self
    {
        $this->owner_id = (int)$owner->id;
        $this->owner = $owner;
        return $this;
    }

    /**
     * Set ID, once stored
     *
     * @param int $id Vehicle ID
     */
    public function setId(int $id): self
    {
        $this->id = $id;
        $this->history = null;
        $this->picture = null;
        return $this;
    }

    /**
     * Set creation date
     *
     * @param string $date Date, as Y-m-d
     */
    public function setCreationDate(string $date): self
    {
        $this->creation_date = $date;
        return $this;
    }

    /**
     * Get picture
     */
    public function getPicture(): Picture
    {
        $this->picture ??= new Picture($this->plugins, $this->id);
        return $this->picture;
    }

    /**
     * Get history
     */
    public function getHistory(): History
    {
        $this->history ??= $this->factory->make(History::class, ['id' => $this->id]);
        return $this->history;
    }
}
