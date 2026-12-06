<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\ContactType;
use App\Models\Persons;
use App\Models\User;
use App\Models\PersonTypes;
use App\Models\PersonContact;
use App\Models\Countries;
use App\Models\Cities;
use App\Models\States;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class PersonContactsTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAsAdmin()
    {
        // users.person_id es NOT NULL, por eso se crea el usuario a mano.
        // No se usa PersonsFactory porque crea person_types con ids aleatorios
        // y choca con el id=2 (Cliente) que exigen los formularios.
        $person = Persons::create([
            'person_fname' => 'Admin',
            'person_lastname' => 'Test',
            'person_idnumber' => '88776655',
            'person_birtdate' => '1990-01-01',
            'person_address' => 'Calle 1',
            'p_type_id' => 2,
            'country_id' => Countries::first()->id,
            'city_id' => $this->cityId,
        ]);
        $user = User::create([
            'name' => 'Test Admin',
            'email' => 'test-admin@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'person_id' => $person->id,
        ]);
        $role = Role::create(['name' => 'test-admin', 'guard_name' => 'web']);
        $permissions = ['clients.create', 'clients.update', 'clients.show', 'clients.index'];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $role->givePermissionTo($permissions);
        $user->assignRole($role);

        return $this->actingAs($user);
    }

    /**
     * Los formularios de personas exigen person_types / countries / cities existentes.
     */
    private function ensureReferenceData(): int
    {
        // p_type_id = 2 (Cliente) es referenciado por los formularios, id fijo
        if (!PersonTypes::where('id', 2)->exists()) {
            DB::table('person_types')->insert([
                'id' => 2,
                'p_type_desc' => 'Cliente',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $country = Countries::first();
        if (!$country) {
            $country = Countries::create(['country_name' => 'Ecuador', 'country_code' => 'EC']);
        }

        $state = States::first();
        if (!$state) {
            $state = States::create(['state_name' => 'Pichincha', 'country_id' => $country->id]);
        }

        $city = Cities::first();
        if (!$city) {
            $city = Cities::create(['city_name' => 'Quito', 'city_code' => 'GYE', 'state_id' => $state->id]);
        }

        return $city->id;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Las páginas Svelte se resuelven por alias de Vite, que no existe en el contexto de test
        config(['inertia.testing.ensure_pages_exist' => false]);

        $this->cityId = $this->ensureReferenceData();
    }

    private int $cityId;

    private function personPayload(array $contacts = [])
    {
        return [
            'person_fname' => 'Juan',
            'person_lastname' => 'Perez',
            'person_idnumber' => '99887766',
            'person_birtdate' => '1990-01-01',
            'person_address' => 'Calle 1',
            'p_type_id' => 2,
            'country_id' => Countries::first()->id,
            'city_id' => $this->cityId,
            'contacts' => $contacts,
        ];
    }

    /**
     * La base de datos de tests ya viene sembrada, así que se reutiliza el
     * tipo de contacto si existe en lugar de duplicarlo.
     */
    private function contactType(string $desc): ContactType
    {
        return ContactType::firstOrCreate(['cont_type_desc' => $desc]);
    }

    public function test_store_creates_contacts_for_person()
    {
        $contactType = $this->contactType('Celular');

        $this->actingAsAdmin();

        $response = $this->postJson('/persons/clients', $this->personPayload([
            ['contact_type_id' => $contactType->id, 'contact_value' => '0999999999'],
        ]));

        $response->assertStatus(200);

        $person = Persons::where('person_idnumber', '99887766')->firstOrFail();

        $this->assertDatabaseHas('person_contacts', [
            'person_id' => $person->id,
            'contact_type_id' => $contactType->id,
            'contact_value' => '0999999999',
        ]);
    }

    public function test_update_replaces_existing_contacts()
    {
        $contactType = $this->contactType('Celular');
        $otherType = $this->contactType('Correo');

        $this->actingAsAdmin();

        $this->postJson('/persons/clients', $this->personPayload([
            ['contact_type_id' => $contactType->id, 'contact_value' => '0999999999'],
        ]))->assertStatus(200);

        $person = Persons::where('person_idnumber', '99887766')->firstOrFail();

        $this->putJson('/persons/clients/' . $person->id, $this->personPayload([
            ['contact_type_id' => $otherType->id, 'contact_value' => 'juan@correo.com'],
        ]))->assertStatus(200);

        $this->assertSoftDeleted('person_contacts', [
            'person_id' => $person->id,
            'contact_value' => '0999999999',
        ]);

        $this->assertDatabaseHas('person_contacts', [
            'person_id' => $person->id,
            'contact_type_id' => $otherType->id,
            'contact_value' => 'juan@correo.com',
            'deleted_at' => null,
        ]);
    }

    public function test_store_rejects_invalid_contact_type()
    {
        $this->actingAsAdmin();

        $response = $this->postJson('/persons/clients', $this->personPayload([
            ['contact_type_id' => 9999, 'contact_value' => '0999999999'],
        ]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('contacts.0.contact_type_id');
    }

    public function test_person_contacts_relation_is_loaded()
    {
        $contactType = $this->contactType('Celular');

        $this->actingAsAdmin();

        $this->postJson('/persons/clients', $this->personPayload([
            ['contact_type_id' => $contactType->id, 'contact_value' => '0999999999'],
        ]))->assertStatus(200);

        $person = Persons::where('person_idnumber', '99887766')->firstOrFail();

        $this->assertCount(1, $person->contacts);
        $this->assertSame('Celular', $person->contacts->first()->contactType->cont_type_desc);
    }

    public function test_update_keeps_unchanged_contacts_without_duplicating_them()
    {
        $contactType = ContactType::create(['cont_type_desc' => 'Celular']);

        $this->actingAsAdmin();

        $this->postJson('/persons/clients', $this->personPayload([
            ['contact_type_id' => $contactType->id, 'contact_value' => '0999999999'],
        ]))->assertStatus(200);

        $person = Persons::where('person_idnumber', '99887766')->firstOrFail();

        // Se reenvía el mismo contacto: no debe duplicarse
        $this->putJson('/persons/clients/' . $person->id, $this->personPayload([
            ['contact_type_id' => $contactType->id, 'contact_value' => '0999999999'],
        ]))->assertStatus(200);

        $this->assertSame(1, PersonContact::where('person_id', $person->id)->count());
    }

    public function test_clients_index_provides_contact_types_to_the_form()
    {
        $this->actingAsAdmin();

        $response = $this->get('/persons/clients');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Clients/index')
            ->has('staticData.contactTypes', 3)
            ->where('staticData.contactTypes.0.cont_type_desc', 'Celular')
        );
    }

    public function test_clients_show_lists_the_contacts_of_the_person()
    {
        $contactType = ContactType::create(['cont_type_desc' => 'Celular']);

        $this->actingAsAdmin();

        $this->postJson('/persons/clients', $this->personPayload([
            ['contact_type_id' => $contactType->id, 'contact_value' => '0999999999'],
        ]))->assertStatus(200);

        $person = Persons::where('person_idnumber', '99887766')->firstOrFail();

        $response = $this->get('/persons/clients/' . $person->id);

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Clients/show')
            ->has('contacts', 1)
            ->where('contacts.0.contact_value', '0999999999')
            ->where('contacts.0.contact_type.cont_type_desc', 'Celular')
        );
    }
}
