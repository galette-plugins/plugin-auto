<?php

/**
 * This file is part of Galette Auto plugin (https://galette.eu).
 * SPDX-FileCopyrightText: Copyright © 2009-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteAuto;

use Galette\Core\ObjectFactory;
use Galette\Core\Plugins\FixturesContext;
use Galette\Core\Plugins\FixturesProviderInterface;
use Galette\DynamicFields\DynamicField;
use Galette\Entity\Adherent;
use GaletteAuto\Repository\Vehicles;
use RuntimeException;
use Slim\Psr7\UploadedFile;

use function Safe\copy;
use function Safe\filesize;
use function Safe\tempnam;
use function Safe\unlink;

/**
 * Sample vehicles for fixture members, run by galette:seed-fixtures
 *
 * Reference values (bodies, colors, brands...) are looked up by name and
 * created if missing. Vehicles are found back by their registration; once
 * removed, reference values of fixtures nothing uses anymore are removed too,
 * even if they were there before.
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 * @phpstan-type Vehicle array{
 *     type?: string,
 *     name: string,
 *     registration: string,
 *     brand: string,
 *     model: string,
 *     fuel: int,
 *     color: string,
 *     body?: string,
 *     finition?: string,
 *     state: string,
 *     transmission?: string,
 *     years: int,
 *     mileage?: int,
 *     seats?: int,
 *     horsepower?: int,
 *     engine_size?: int,
 *     member: int,
 *     comment?: string,
 *     previous_member?: int,
 *     photo?: string
 * }
 */
class Fixtures implements FixturesProviderInterface
{
    /** @var array<class-string<AbstractObject>, list<string>> Reference values */
    private const array VALUES = [
        Body::class => ['Berline', 'Break', 'Citadine', 'SUV', 'Monospace', 'Utilitaire', 'Cabriolet', 'Coupé'],
        Color::class => ['Blanc', 'Noir', 'Gris métallisé', 'Bleu nuit', 'Rouge', 'Vert anglais', 'Jaune', 'Crème', 'Bleu ciel'],
        Finition::class => ['Standard', 'Confort', 'Sport', 'Luxe'],
        State::class => ['Neuf', 'Très bon état', 'Bon état', 'À restaurer'],
        Transmission::class => ['Manuelle', 'Automatique'],
        VehicleType::class => ['Voiture', 'Moto', 'Mobylette'],
    ];

    /**
     * Fields modes of vehicle types; fields not listed are optional
     *
     * @var array<string, array<string, int>>
     */
    private const array TYPES_FIELDS = [
        'Voiture' => [
            'name' => VehicleType::REQUIRED,
            'registration' => VehicleType::REQUIRED,
            'fuel' => VehicleType::REQUIRED,
            'first_registration_date' => VehicleType::REQUIRED,
            'first_circulation_date' => VehicleType::REQUIRED,
            'color' => VehicleType::REQUIRED,
            'state' => VehicleType::REQUIRED,
            'body' => VehicleType::REQUIRED,
            'transmission' => VehicleType::REQUIRED,
            'finition' => VehicleType::REQUIRED,
        ],
        'Moto' => [
            'name' => VehicleType::REQUIRED,
            'registration' => VehicleType::REQUIRED,
            'first_circulation_date' => VehicleType::REQUIRED,
            'body' => VehicleType::HIDDEN,
            'finition' => VehicleType::HIDDEN,
            'seats' => VehicleType::HIDDEN,
        ],
        'Mobylette' => [
            'name' => VehicleType::REQUIRED,
            'first_registration_date' => VehicleType::HIDDEN,
            'body' => VehicleType::HIDDEN,
            'transmission' => VehicleType::HIDDEN,
            'finition' => VehicleType::HIDDEN,
            'seats' => VehicleType::HIDDEN,
            'horsepower' => VehicleType::HIDDEN,
        ],
    ];

    /**
     * Dynamic fields of vehicles, and the modes types give them; optional when not listed
     *
     * @var array<string, array{type: int, values?: list<string>, repeat?: int, modes?: array<string, int>}>
     */
    private const array DYNAMIC_FIELDS = [
        'Utilisation' => [
            'type' => DynamicField::CHOICE,
            'values' => ['Quotidienne', 'Loisir', 'Collection', 'Compétition'],
        ],
        'Numéro de cadre' => [
            'type' => DynamicField::LINE,
            'modes' => [
                'Voiture' => VehicleType::HIDDEN,
                'Moto' => VehicleType::REQUIRED,
                'Mobylette' => VehicleType::REQUIRED,
            ],
        ],
        'Prochain contrôle technique' => [
            'type' => DynamicField::DATE,
            'modes' => ['Voiture' => VehicleType::REQUIRED, 'Mobylette' => VehicleType::HIDDEN],
        ],
        'Véhicule restauré' => ['type' => DynamicField::BOOLEAN],
        'Travaux effectués' => ['type' => DynamicField::LINE, 'repeat' => 0],
        'Carte grise' => [
            'type' => DynamicField::FILE,
            'modes' => ['Mobylette' => VehicleType::HIDDEN],
        ],
    ];

    /** @var array<string, list<string>> Models, by brand */
    private const array MODELS = [
        'Renault' => ['Clio', 'Mégane', 'Zoé', 'Kangoo', '4L'],
        'Peugeot' => ['208', '308', '3008', 'Partner', '404', '103'],
        'Citroën' => ['C3', 'Berlingo', '2CV'],
        'Volkswagen' => ['Golf', 'Polo', 'Combi', 'Coccinelle'],
        'Toyota' => ['Yaris', 'Prius'],
        'Tesla' => ['Model 3'],
        'Fiat' => ['500'],
        'Mini' => ['Cooper'],
        'Lancia' => ['Delta HF Integrale'],
        'Audi' => ['quattro'],
        'Subaru' => ['Impreza WRC'],
        'Honda' => ['CB 750 Four'],
        'Yamaha' => ['XT 500'],
        'Velosolex' => ['3800'],
        'Motobécane' => ['AV88'],
    ];

    /** @var list<Vehicle> Vehicles; years since first registration, member by position */
    private const array VEHICLES = [
        ['name' => 'Titine', 'registration' => 'FX-001-AA', 'brand' => 'Renault', 'model' => 'Clio',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Rouge', 'body' => 'Citadine', 'finition' => 'Standard',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 9, 'mileage' => 142300, 'seats' => 5,
            'horsepower' => 5, 'member' => 0],
        ['name' => 'La familiale', 'registration' => 'FX-002-AB', 'brand' => 'Peugeot', 'model' => '3008',
            'fuel' => Auto::FUEL_DIESEL, 'color' => 'Gris métallisé', 'body' => 'SUV', 'finition' => 'Confort',
            'state' => 'Très bon état', 'transmission' => 'Automatique', 'years' => 4, 'mileage' => 61200,
            'seats' => 5, 'horsepower' => 7, 'member' => 1],
        ['name' => 'Deuche', 'registration' => 'FX-003-AC', 'brand' => 'Citroën', 'model' => '2CV',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Crème', 'body' => 'Berline', 'finition' => 'Standard',
            'state' => 'Très bon état', 'transmission' => 'Manuelle', 'years' => 48, 'mileage' => 231000, 'seats' => 4,
            'horsepower' => 2, 'member' => 2, 'comment' => 'Capote changée avant la sortie de printemps.',
            'previous_member' => 5, 'photo' => 'citroen-2cv.jpg'],
        ['name' => 'Électron', 'registration' => 'FX-004-AD', 'brand' => 'Renault', 'model' => 'Zoé',
            'fuel' => Auto::FUEL_ELECTRICITY, 'color' => 'Blanc', 'body' => 'Citadine', 'finition' => 'Confort',
            'state' => 'Très bon état', 'transmission' => 'Automatique', 'years' => 3, 'mileage' => 38900,
            'seats' => 5, 'horsepower' => 2, 'member' => 3],
        ['name' => 'Le combi', 'registration' => 'FX-005-AE', 'brand' => 'Volkswagen', 'model' => 'Combi',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Vert anglais', 'body' => 'Monospace', 'finition' => 'Standard',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 39, 'mileage' => 312400, 'seats' => 7,
            'horsepower' => 9, 'member' => 4, 'comment' => 'Indispensable pour les sorties du club.'],
        ['name' => 'Golfette', 'registration' => 'FX-006-AF', 'brand' => 'Volkswagen', 'model' => 'Golf',
            'fuel' => Auto::FUEL_DIESEL, 'color' => 'Bleu nuit', 'body' => 'Berline', 'finition' => 'Sport',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 7, 'mileage' => 118700, 'seats' => 5,
            'horsepower' => 6, 'member' => 6],
        ['name' => 'Discrète', 'registration' => 'FX-007-AG', 'brand' => 'Toyota', 'model' => 'Prius',
            'fuel' => Auto::FUEL_HYBRID, 'color' => 'Gris métallisé', 'body' => 'Berline', 'finition' => 'Luxe',
            'state' => 'Très bon état', 'transmission' => 'Automatique', 'years' => 5, 'mileage' => 87400,
            'seats' => 5, 'horsepower' => 5, 'member' => 7],
        ['name' => 'Fourgonnette', 'registration' => 'FX-008-AH', 'brand' => 'Renault', 'model' => 'Kangoo',
            'fuel' => Auto::FUEL_DIESEL, 'color' => 'Blanc', 'body' => 'Utilitaire', 'finition' => 'Standard',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 11, 'mileage' => 198200, 'seats' => 2,
            'horsepower' => 6, 'member' => 8, 'comment' => 'Prêtée pour les déménagements de matériel.'],
        ['name' => 'Quatrelle', 'registration' => 'FX-009-AJ', 'brand' => 'Renault', 'model' => '4L',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Jaune', 'body' => 'Citadine', 'finition' => 'Standard',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 41, 'mileage' => 154000, 'seats' => 4,
            'horsepower' => 4, 'member' => 10, 'previous_member' => 0, 'photo' => 'renault-4.jpg'],
        ['name' => 'Fusée', 'registration' => 'FX-010-AK', 'brand' => 'Tesla', 'model' => 'Model 3',
            'fuel' => Auto::FUEL_ELECTRICITY, 'color' => 'Noir', 'body' => 'Berline', 'finition' => 'Luxe',
            'state' => 'Neuf', 'transmission' => 'Automatique', 'years' => 1, 'mileage' => 8200, 'seats' => 5,
            'horsepower' => 4, 'member' => 11],
        ['name' => 'Petite citadine', 'registration' => 'FX-011-AL', 'brand' => 'Toyota', 'model' => 'Yaris',
            'fuel' => Auto::FUEL_HYBRID, 'color' => 'Rouge', 'body' => 'Citadine', 'finition' => 'Confort',
            'state' => 'Très bon état', 'transmission' => 'Automatique', 'years' => 2, 'mileage' => 21500,
            'seats' => 5, 'horsepower' => 4, 'member' => 12],
        ['name' => 'Le break', 'registration' => 'FX-012-AM', 'brand' => 'Peugeot', 'model' => '308',
            'fuel' => Auto::FUEL_DIESEL, 'color' => 'Noir', 'body' => 'Break', 'finition' => 'Confort',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 8, 'mileage' => 167300, 'seats' => 5,
            'horsepower' => 6, 'member' => 13],
        ['name' => 'Ludospace', 'registration' => 'FX-013-AN', 'brand' => 'Citroën', 'model' => 'Berlingo',
            'fuel' => Auto::FUEL_DIESEL, 'color' => 'Gris métallisé', 'body' => 'Monospace',
            'finition' => 'Standard', 'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 6,
            'mileage' => 104800, 'seats' => 5, 'horsepower' => 6, 'member' => 15],
        ['name' => 'Polochon', 'registration' => 'FX-014-AP', 'brand' => 'Volkswagen', 'model' => 'Polo',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Blanc', 'body' => 'Citadine', 'finition' => 'Sport',
            'state' => 'Très bon état', 'transmission' => 'Manuelle', 'years' => 3, 'mileage' => 29600, 'seats' => 5,
            'horsepower' => 5, 'member' => 16],
        ['name' => 'Cabriole', 'registration' => 'FX-015-AQ', 'brand' => 'Peugeot', 'model' => '208',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Jaune', 'body' => 'Cabriolet', 'finition' => 'Sport',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 6, 'mileage' => 73100, 'seats' => 4,
            'horsepower' => 5, 'member' => 18],
        ['name' => 'Grand Tourisme', 'registration' => 'FX-021-AW', 'brand' => 'Peugeot', 'model' => '404',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Bleu ciel', 'body' => 'Cabriolet', 'finition' => 'Luxe',
            'state' => 'Très bon état', 'transmission' => 'Manuelle', 'years' => 61, 'mileage' => 143500, 'seats' => 4,
            'horsepower' => 9, 'member' => 5, 'photo' => 'peugeot-404.jpg'],
        ['name' => 'La cox', 'registration' => 'FX-022-AX', 'brand' => 'Volkswagen', 'model' => 'Coccinelle',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Blanc', 'body' => 'Berline', 'finition' => 'Standard',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 60, 'mileage' => 156000, 'seats' => 4,
            'horsepower' => 7, 'member' => 9, 'photo' => 'volkswagen-beetle.jpg'],
        ['name' => 'Pot de yaourt', 'registration' => 'FX-023-AY', 'brand' => 'Fiat', 'model' => '500',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Rouge', 'body' => 'Citadine', 'finition' => 'Standard',
            'state' => 'Très bon état', 'transmission' => 'Manuelle', 'years' => 56, 'mileage' => 61300, 'seats' => 4,
            'horsepower' => 3, 'member' => 14, 'comment' => 'Restaurée par son ancien propriétaire.',
            'previous_member' => 3, 'photo' => 'fiat-500.jpg'],
        ['name' => 'La british', 'registration' => 'FX-024-AZ', 'brand' => 'Mini', 'model' => 'Cooper',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Vert anglais', 'body' => 'Citadine', 'finition' => 'Sport',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 59, 'mileage' => 97800, 'seats' => 4,
            'horsepower' => 6, 'member' => 17, 'photo' => 'mini-cooper.jpg'],
        ['name' => 'Sanremo', 'registration' => 'FX-025-BA', 'brand' => 'Lancia', 'model' => 'Delta HF Integrale',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Blanc', 'body' => 'Berline', 'finition' => 'Sport',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 38, 'mileage' => 48700, 'seats' => 2,
            'horsepower' => 11, 'member' => 19, 'comment' => 'Engagée en rallye historique.',
            'photo' => 'lancia-delta.jpg'],
        ['name' => 'Groupe B', 'registration' => 'FX-026-BB', 'brand' => 'Audi', 'model' => 'quattro',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Blanc', 'body' => 'Coupé', 'finition' => 'Sport',
            'state' => 'Très bon état', 'transmission' => 'Manuelle', 'years' => 43, 'mileage' => 39200, 'seats' => 2,
            'horsepower' => 12, 'member' => 20, 'photo' => 'audi-quattro.jpg'],
        ['name' => 'Safari', 'registration' => 'FX-027-BC', 'brand' => 'Subaru', 'model' => 'Impreza WRC',
            'fuel' => Auto::FUEL_PETROL, 'color' => 'Bleu nuit', 'body' => 'Coupé', 'finition' => 'Sport',
            'state' => 'Bon état', 'transmission' => 'Manuelle', 'years' => 27, 'mileage' => 27400, 'seats' => 2,
            'horsepower' => 11, 'member' => 21, 'photo' => 'subaru-impreza.jpg'],
        ['type' => 'Moto', 'name' => 'La japonaise', 'registration' => 'FX-016-AR', 'brand' => 'Honda',
            'model' => 'CB 750 Four', 'fuel' => Auto::FUEL_PETROL, 'color' => 'Rouge', 'state' => 'Bon état',
            'transmission' => 'Manuelle', 'years' => 50, 'mileage' => 64000, 'horsepower' => 7,
            'engine_size' => 736, 'member' => 9, 'comment' => 'Première moto de série à quatre cylindres.'],
        ['type' => 'Moto', 'name' => 'Trail', 'registration' => 'FX-017-AS', 'brand' => 'Yamaha',
            'model' => 'XT 500', 'fuel' => Auto::FUEL_PETROL, 'color' => 'Blanc', 'state' => 'À restaurer',
            'transmission' => 'Manuelle', 'years' => 44, 'mileage' => 38200, 'horsepower' => 4,
            'engine_size' => 499, 'member' => 14],
        ['type' => 'Mobylette', 'name' => 'Le Solex', 'registration' => 'FX-018-AT', 'brand' => 'Velosolex',
            'model' => '3800', 'fuel' => Auto::FUEL_TWO_STROKE, 'color' => 'Noir', 'state' => 'Très bon état',
            'years' => 52, 'engine_size' => 49, 'member' => 17],
        ['type' => 'Mobylette', 'name' => 'La bleue', 'registration' => 'FX-019-AU', 'brand' => 'Motobécane',
            'model' => 'AV88', 'fuel' => Auto::FUEL_TWO_STROKE, 'color' => 'Bleu nuit', 'state' => 'Bon état',
            'years' => 47, 'engine_size' => 49, 'member' => 3, 'comment' => 'Pédales d\'origine.'],
        ['type' => 'Mobylette', 'name' => 'Cent-trois', 'registration' => 'FX-020-AV', 'brand' => 'Peugeot',
            'model' => '103', 'fuel' => Auto::FUEL_TWO_STROKE, 'color' => 'Jaune', 'state' => 'À restaurer',
            'years' => 38, 'engine_size' => 49, 'member' => 2],
    ];

    /** @var array<string, int> Dynamic fields identifiers, by name */
    private array $dynamic_fields = [];

    /** @var array<class-string<AbstractObject>, array<string, int>> Reference values identifiers */
    private array $values = [];
    /** @var array<string, int> Models identifiers, by "brand/model" */
    private array $models = [];

    /**
     * Constructor
     *
     * @param ObjectFactory $factory Object factory
     */
    public function __construct(private readonly ObjectFactory $factory)
    {
    }

    /**
     * Create reference values and vehicles of fixture members
     *
     * @param FixturesContext $context Fixtures context
     */
    public function seedFixtures(FixturesContext $context): string
    {
        if ($context->members === []) {
            return 'No member to give vehicles to';
        }

        $zdb = $context->zdb;
        foreach (self::VALUES as $class => $values) {
            foreach ($values as $value) {
                $this->values[$class][$value] = $this->getValueId($context, $class, $value);
            }
        }
        $this->createDynamicFields($context);
        foreach (self::TYPES_FIELDS as $name => $fields) {
            $type = new VehicleType($zdb, $this->values[VehicleType::class][$name]);
            $type->setFields($fields + $this->getDynamicFieldsModes($name));
            $type->store();
        }
        foreach (self::MODELS as $brand => $models) {
            $brand_id = $this->getValueId($context, Brand::class, $brand);
            foreach ($models as $model) {
                $this->models[$brand . '/' . $model] = $this->getModelId($context, $brand_id, $model);
            }
        }

        $access = $this->factory->make(
            VehicleAccess::class,
            ['login' => $context->login, 'preferences' => $context->preferences]
        );
        $vehicles = $this->getVehicles($context);
        $today = new \DateTimeImmutable('today');

        foreach (self::VEHICLES as $position => $data) {
            $registration = $today->modify(sprintf('-%d years', $data['years']))
                ->modify(sprintf('-%d days', ($position * 47) % 300));
            $vehicle = $this->factory->make(
                Auto::class,
                [
                    'plugins' => $context->plugins,
                    'zdb' => $zdb,
                    'login' => $context->login,
                    'preferences' => $context->preferences
                ]
            );
            $post = [
                'name' => $data['name'],
                'registration' => $data['registration'],
                'first_registration_date' => $registration->format('Y-m-d'),
                'first_circulation_date' => $registration->format('Y-m-d'),
                'mileage' => (string)($data['mileage'] ?? ''),
                'seats' => (string)($data['seats'] ?? ''),
                'horsepower' => (string)($data['horsepower'] ?? ''),
                'engine_size' => (string)($data['engine_size'] ?? ''),
                'fuel' => (string)$data['fuel'],
                'comment' => $data['comment'] ?? '',
                'type' => (string)$this->values[VehicleType::class][$data['type'] ?? 'Voiture'],
                'model' => (string)$this->models[$data['brand'] . '/' . $data['model']],
                'color' => (string)$this->values[Color::class][$data['color']],
                //two-wheelers have no body nor finition, mopeds no transmission
                'body' => $this->getSeededId(Body::class, $data['body'] ?? null),
                'finition' => $this->getSeededId(Finition::class, $data['finition'] ?? null),
                'state' => (string)$this->values[State::class][$data['state']],
                'transmission' => $this->getSeededId(Transmission::class, $data['transmission'] ?? null),
                'owner_id' => (string)$context->getMemberId($data['member']),
            ];
            $post += $this->getDynamicValues($data, $position);
            if (!$vehicle->check($post, $access)) {
                throw new RuntimeException(sprintf(
                    'Invalid fixture vehicle %s: %s',
                    $data['name'],
                    implode(', ', $vehicle->getErrors())
                ));
            }
            $vehicles->store($vehicle);
            $this->backdate(context: $context, vehicle: $vehicle, data: $data, position: $position);
            if (isset($data['photo'])) {
                $this->storePhoto(context: $context, vehicle: $vehicle, photo: $data['photo']);
            }
        }

        return sprintf('Created %d vehicles', count(self::VEHICLES));
    }

    /**
     * Create missing dynamic fields
     *
     * @param FixturesContext $context Fixtures context
     */
    private function createDynamicFields(FixturesContext $context): void
    {
        $this->dynamic_fields = $this->findDynamicFields($context);
        foreach (self::DYNAMIC_FIELDS as $name => $definition) {
            if (isset($this->dynamic_fields[$name])) {
                continue;
            }
            $field = DynamicField::getFieldType($context->zdb, $definition['type']);
            $stored = $field->store([
                'field_name' => $name,
                'field_perm' => DynamicField::USER_WRITE,
                'form_name' => Auto::DYNAMIC_FORM,
                'field_repeat' => $definition['repeat'] ?? 1,
                'fixed_values' => implode("\n", $definition['values'] ?? []),
            ]);
            if (!$stored) {
                throw new RuntimeException(sprintf(
                    'Unable to store fixture dynamic field %s: %s',
                    $name,
                    implode(', ', $field->getErrors())
                ));
            }
            $this->dynamic_fields[$name] = (int)$field->getId();
        }
    }

    /**
     * Find dynamic fields of fixtures
     *
     * @param FixturesContext $context Fixtures context
     *
     * @return array<string, int> Identifiers, by name
     */
    private function findDynamicFields(FixturesContext $context): array
    {
        $select = $context->zdb->select(DynamicField::TABLE)->where([
            'field_form' => Auto::DYNAMIC_FORM,
            'field_name' => array_keys(self::DYNAMIC_FIELDS),
        ]);
        $fields = [];
        foreach ($context->zdb->execute($select) as $row) {
            $fields[(string)$row['field_name']] = (int)$row[DynamicField::PK];
        }
        return $fields;
    }

    /**
     * Get the modes a vehicle type gives to dynamic fields
     *
     * @param string $type Type name
     *
     * @return array<string, int>
     */
    private function getDynamicFieldsModes(string $type): array
    {
        $modes = [];
        foreach (self::DYNAMIC_FIELDS as $name => $definition) {
            $modes[VehicleType::DYNAMIC_PREFIX . $this->dynamic_fields[$name]]
                = $definition['modes'][$type] ?? VehicleType::OPTIONAL;
        }
        return $modes;
    }

    /**
     * Get dynamic fields values of a vehicle, as posted; the ones its type hides are ignored
     *
     * @param Vehicle $data     Vehicle data
     * @param int     $position Vehicle position
     *
     * @return array<string, string>
     */
    private function getDynamicValues(array $data, int $position): array
    {
        $inspection = (new \Safe\DateTimeImmutable('today'))->modify(sprintf('+%d days', ($position * 37) % 700));
        $values = [
            'Utilisation' => [(string)($data['years'] > 30 ? 2 : $position % 2)],
            'Numéro de cadre' => [sprintf('VG%06d', 104729 * ($position + 1) % 1000000)],
            'Prochain contrôle technique' => [$inspection->format('Y-m-d')],
            'Travaux effectués' => $data['years'] > 30 ? ['Réfection du moteur', 'Peinture', 'Pneus neufs'] : ['Révision'],
        ];
        if ($data['years'] > 30) {
            $values['Véhicule restauré'] = ['1'];
        }

        $post = [];
        foreach ($values as $name => $occurrences) {
            foreach ($occurrences as $index => $value) {
                $post[sprintf('info_field_%d_%d', $this->dynamic_fields[$name], $index + 1)] = $value;
            }
        }
        return $post;
    }

    /**
     * Get the id of a seeded reference value, as posted
     *
     * @param class-string<AbstractObject> $class Property class
     * @param ?string                      $value Value, if any
     */
    private function getSeededId(string $class, ?string $value): string
    {
        return $value === null ? '' : (string)$this->values[$class][$value];
    }

    /**
     * Vehicles are added today: pretend they have been added a while ago,
     * some of them by a former owner
     *
     * @param FixturesContext $context  Fixtures context
     * @param Auto            $vehicle  Stored vehicle
     * @param Vehicle         $data     Vehicle data
     * @param int             $position Vehicle position
     */
    private function backdate(FixturesContext $context, Auto $vehicle, array $data, int $position): void
    {
        $zdb = $context->zdb;
        $added = (new \DateTimeImmutable('today'))->modify(sprintf('-%d days', 30 + ($position * 61) % 900));

        $update = $zdb->update(AUTO_PREFIX . Auto::TABLE)
            ->set(['car_creation_date' => $added->format('Y-m-d')])
            ->where([Auto::PK => $vehicle->getId()]);
        $zdb->execute($update);

        $update = $zdb->update(AUTO_PREFIX . History::TABLE)
            ->set(['history_date' => $added->format('Y-m-d H:i:s')])
            ->where([Auto::PK => $vehicle->getId()]);
        $zdb->execute($update);

        $previous = isset($data['previous_member']) ? $context->getMemberId($data['previous_member']) : null;
        if ($previous !== null && $previous !== $context->getMemberId($data['member'])) {
            $insert = $zdb->insert(AUTO_PREFIX . History::TABLE)->values([
                Auto::PK => $vehicle->getId(),
                Adherent::PK => $previous,
                'history_date' => $added->modify('-3 years')->format('Y-m-d H:i:s'),
                'car_registration' => $data['registration'],
                Color::PK => $this->values[Color::class][$data['color']],
                State::PK => $this->values[State::class]['Très bon état'],
            ]);
            $zdb->execute($insert);
        }
    }

    /**
     * Store the photo of a vehicle
     *
     * @param FixturesContext $context Fixtures context
     * @param Auto            $vehicle Stored vehicle
     * @param string          $photo   File name, see fixtures/photos/README.md
     */
    private function storePhoto(FixturesContext $context, Auto $vehicle, string $photo): void
    {
        //storing moves the file: work on a copy
        $file = tempnam(sys_get_temp_dir(), 'galette_auto');
        try {
            copy(__DIR__ . '/../../fixtures/photos/' . $photo, $file);
            $picture = new Picture($context->plugins, (int)$vehicle->getId());
            $result = $picture->storeFile(
                new UploadedFile(
                    fileNameOrStream: $file,
                    name: $photo,
                    type: 'image/jpeg',
                    size: filesize($file),
                    error: UPLOAD_ERR_OK
                )
            );
            if ($result !== true) {
                throw new RuntimeException(sprintf(
                    'Unable to store fixture photo %s: %s',
                    $photo,
                    $picture->getErrorMessage((int)$result)
                ));
            }
        } finally {
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }

    /**
     * Get reference value identifier, create it if missing
     *
     * @param FixturesContext              $context Fixtures context
     * @param class-string<AbstractObject> $class   Value class
     * @param string                       $value   Value
     */
    private function getValueId(FixturesContext $context, string $class, string $value): int
    {
        $select = $context->zdb->select(AUTO_PREFIX . $class::TABLE)
            ->columns([$class::PK])
            ->where([$class::FIELD => $value])
            ->limit(1);
        $row = $context->zdb->execute($select)->current();
        if ($row) {
            return (int)$row[$class::PK];
        }

        $object = new $class($context->zdb);
        $object->setValue($value);
        $object->store(new: true);
        return (int)$object->getId();
    }

    /**
     * Get model identifier, create it if missing
     *
     * @param FixturesContext $context  Fixtures context
     * @param int             $brand_id Brand identifier
     * @param string          $name     Model name
     */
    private function getModelId(FixturesContext $context, int $brand_id, string $name): int
    {
        $select = $context->zdb->select(AUTO_PREFIX . Model::TABLE)
            ->columns([Model::PK])
            ->where([Model::FIELD => $name, Brand::PK => $brand_id])
            ->limit(1);
        $row = $context->zdb->execute($select)->current();
        if ($row) {
            return (int)$row[Model::PK];
        }

        $model = new Model($context->zdb);
        if (!$model->check(['brand' => $brand_id, 'model' => $name])) {
            throw new RuntimeException(sprintf('Invalid fixture model %s', $name));
        }
        $model->store(new: true);
        return (int)$model->getId();
    }

    /**
     * Get vehicles repository, acting as the fixtures context user
     *
     * @param FixturesContext $context Fixtures context
     */
    private function getVehicles(FixturesContext $context): Vehicles
    {
        return $this->factory->make(
            Vehicles::class,
            [
                'plugins' => $context->plugins,
                'zdb' => $context->zdb,
                'login' => $context->login,
                'history' => $context->history
            ]
        );
    }

    /**
     * Remove fixture vehicles, then reference values nothing uses anymore
     *
     * @param FixturesContext $context Fixtures context
     */
    public function cleanFixtures(FixturesContext $context): void
    {
        $zdb = $context->zdb;

        $select = $zdb->select(AUTO_PREFIX . Auto::TABLE)->columns([Auto::PK]);
        $select->where->in('car_registration', array_column(self::VEHICLES, 'registration'));
        $ids = [];
        foreach ($zdb->execute($select) as $row) {
            $ids[] = (int)$row[Auto::PK];
        }
        if ($ids !== []) {
            $this->getVehicles($context)->remove($ids);
        }
        foreach ($this->findDynamicFields($context) as $name => $id) {
            DynamicField::getFieldType($zdb, self::DYNAMIC_FIELDS[$name]['type'], $id)->remove();
        }

        foreach (self::MODELS as $brand => $models) {
            $select = $zdb->select(AUTO_PREFIX . Brand::TABLE)->columns([Brand::PK])->where([Brand::FIELD => $brand]);
            foreach ($zdb->execute($select) as $row) {
                $this->removeUnused(
                    context: $context,
                    table: Model::TABLE,
                    pk: Model::PK,
                    where: [Model::FIELD => $models, Brand::PK => (int)$row[Brand::PK]],
                    referencers: [Auto::TABLE]
                );
            }
        }
        $this->removeUnused(
            context: $context,
            table: Brand::TABLE,
            pk: Brand::PK,
            where: [Brand::FIELD => array_keys(self::MODELS)],
            referencers: [Model::TABLE]
        );

        foreach (self::VALUES as $class => $values) {
            //history keeps colors and states too
            $referencers = in_array($class, [Color::class, State::class], strict: true)
                ? [Auto::TABLE, History::TABLE]
                : [Auto::TABLE];
            $this->removeUnused(
                context: $context,
                table: $class::TABLE,
                pk: $class::PK,
                where: [$class::FIELD => $values],
                referencers: $referencers
            );
        }
    }

    /**
     * Remove rows nothing references anymore
     *
     * @param FixturesContext                 $context     Fixtures context
     * @param string                          $table       Table name, without prefixes
     * @param string                          $pk          Primary key, also the referencing column
     * @param array<string, list<string>|int> $where       Rows to remove; lists are IN conditions
     * @param list<string>                    $referencers Referencing tables names, without prefixes
     */
    private function removeUnused(
        FixturesContext $context,
        string $table,
        string $pk,
        array $where,
        array $referencers
    ): void {
        $zdb = $context->zdb;
        $used = [];
        foreach ($referencers as $referencer) {
            $select = $zdb->select(AUTO_PREFIX . $referencer)->columns([$pk])->quantifier('DISTINCT');
            foreach ($zdb->execute($select) as $row) {
                $used[] = (int)$row[$pk];
            }
        }

        $delete = $zdb->delete(AUTO_PREFIX . $table);
        foreach ($where as $column => $value) {
            if (is_array($value)) {
                $delete->where->in($column, $value);
            } else {
                $delete->where->equalTo($column, $value);
            }
        }
        if ($used !== []) {
            $delete->where->notIn($pk, $used);
        }
        $zdb->execute($delete);
    }
}
