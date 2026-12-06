<?php

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function clinicAdmin(): User
{
    return userWithRole('owner', ['email' => 'admin@clinica.pe']);
}

/**
 * @return array<string, string>
 */
function validClinicPayload(array $overrides = []): array
{
    return [
        'legal_name' => 'Clínica Dental Ejemplo S.A.C.',
        'trade_name' => 'Sonrisa Ejemplo',
        'ruc' => '20100047218',
        'fiscal_address' => 'Av. Ejemplo 123, Lima',
        'ubigeo' => '150101',
        'phone' => '01 234 5678',
        'email' => 'contacto@ejemplo.com',
        'website' => 'https://www.ejemplo.com',
        ...$overrides,
    ];
}

test('the clinic routes require authentication and a verified e-mail', function () {
    foreach (['clinic.edit', 'clinic.update'] as $name) {
        $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();

        expect($middleware)->toContain('auth', 'verified');
    }

    $this->get(route('clinic.edit'))->assertRedirect(route('login'));
});

test('staff members can view the clinic settings in read-only mode', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('clinic.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('clinic/edit')
            ->where('clinicData', null)
            ->where('clinic.configured', false)
            ->where('canUpdate', false)
            ->where('auth.can.manageClinic', false)
            ->where('regionalSettings.timezone', 'America/Lima')
            // The page must not replace the shared formatting settings.
            ->where('regional.locale', config('regional.display_locale'))
            ->where('regional.currencySymbol', config('regional.currency_symbol'))
        );
});

test('users who are not system administrators cannot change the clinic', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('clinic.update'), validClinicPayload())
        ->assertForbidden();

    expect(Clinic::count())->toBe(0);
});

test('an administrator can configure the clinic', function () {
    $admin = clinicAdmin();

    $this->actingAs($admin)
        ->put(route('clinic.update'), validClinicPayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('clinic.edit'));

    $clinic = Clinic::current();

    expect($clinic)->not->toBeNull()
        ->and($clinic->trade_name)->toBe('Sonrisa Ejemplo')
        ->and($clinic->ruc)->toBe('20100047218')
        ->and($clinic->updated_by)->toBe($admin->id);

    // The trade name replaces the provisional name across the interface.
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('name', 'Sonrisa Ejemplo')
            ->where('clinic.configured', true)
            ->where('auth.can.manageClinic', true)
        );
});

test('saving again updates the single clinic record', function () {
    $admin = clinicAdmin();

    $this->actingAs($admin)->put(route('clinic.update'), validClinicPayload());
    $this->actingAs($admin)->put(route('clinic.update'), validClinicPayload(['trade_name' => 'Nuevo Nombre']));

    expect(Clinic::count())->toBe(1)
        ->and(Clinic::current()->trade_name)->toBe('Nuevo Nombre');
});

test('the database allows only one clinic', function () {
    Clinic::factory()->create();

    expect(fn () => Clinic::factory()->create())->toThrow(QueryException::class);
});

test('the database rejects malformed RUC and ubigeo values', function (string $column, string $value) {
    $clinic = Clinic::factory()->create();

    expect(fn () => DB::table('clinics')->where('id', $clinic->id)->update([$column => $value]))
        ->toThrow(QueryException::class);
})->with([
    'ruc prefix' => ['ruc', '99100047218'],
    'ubigeo department' => ['ubigeo', '990101'],
]);

test('invalid data is rejected with Spanish messages', function (array $overrides, string $field, string $message) {
    $this->actingAs(clinicAdmin())
        ->put(route('clinic.update'), validClinicPayload($overrides))
        ->assertSessionHasErrors([$field => $message]);

    expect(Clinic::count())->toBe(0);
})->with([
    'ruc check digit' => [['ruc' => '20100047217'], 'ruc', 'El RUC no es válido: debe tener 11 dígitos, un prefijo permitido y un dígito verificador correcto.'],
    'ubigeo' => [['ubigeo' => '1501'], 'ubigeo', 'El ubigeo debe ser un código de ubigeo de 6 dígitos válido.'],
    'legal name' => [['legal_name' => '   '], 'legal_name', 'El campo razón social es obligatorio.'],
    'website' => [['website' => 'javascript:alert(1)'], 'website', 'El campo sitio web debe ser una URL válida.'],
    'phone' => [['phone' => 'llamar ya'], 'phone', 'El teléfono solo puede contener números, espacios y los símbolos + ( ) -.'],
]);

test('input is normalized before saving', function () {
    $this->actingAs(clinicAdmin())
        ->put(route('clinic.update'), validClinicPayload([
            'ruc' => '20-100047218',
            'email' => 'Contacto@Ejemplo.COM',
            'trade_name' => '  Sonrisa    Ejemplo  ',
        ]))
        ->assertSessionHasNoErrors();

    $clinic = Clinic::current();

    expect($clinic->ruc)->toBe('20100047218')
        ->and($clinic->email)->toBe('contacto@ejemplo.com')
        ->and($clinic->trade_name)->toBe('Sonrisa Ejemplo');
});

test('the logo is stored privately, served publicly, replaced and removed', function () {
    Storage::fake('local');
    $admin = clinicAdmin();

    $this->get(route('clinic.logo'))->assertNotFound();

    $this->actingAs($admin)->put(route('clinic.update'), validClinicPayload([
        'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
    ]))->assertSessionHasNoErrors();

    $firstLogo = Clinic::current()->logo_path;
    Storage::disk('local')->assertExists($firstLogo);

    $this->get(route('clinic.logo'))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $this->actingAs($admin)->put(route('clinic.update'), validClinicPayload([
        'logo' => UploadedFile::fake()->image('nuevo.jpg', 300, 300),
    ]))->assertSessionHasNoErrors();

    $secondLogo = Clinic::current()->logo_path;
    Storage::disk('local')->assertMissing($firstLogo);
    Storage::disk('local')->assertExists($secondLogo);

    $this->actingAs($admin)->put(route('clinic.update'), validClinicPayload([
        'remove_logo' => '1',
    ]))->assertSessionHasNoErrors();

    expect(Clinic::current()->logo_path)->toBeNull();
    Storage::disk('local')->assertMissing($secondLogo);
    $this->get(route('clinic.logo'))->assertNotFound();
});

test('SVG and oversized logos are rejected', function (UploadedFile $file) {
    Storage::fake('local');

    $this->actingAs(clinicAdmin())
        ->put(route('clinic.update'), validClinicPayload(['logo' => $file]))
        ->assertSessionHasErrors('logo');

    expect(Clinic::count())->toBe(0);
})->with([
    'svg' => fn () => UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'),
    'too large' => fn () => UploadedFile::fake()->image('logo.png', 300, 300)->size(2048),
    'too wide' => fn () => UploadedFile::fake()->image('logo.png', 3000, 300),
]);

test('the general administrator edits the clinic; the auditor only views it', function () {
    $this->actingAs(userWithRole('general_admin'))
        ->put(route('clinic.update'), validClinicPayload())
        ->assertSessionHasNoErrors();

    $auditor = userWithRole('auditor');

    $this->actingAs($auditor)->get(route('clinic.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false)->where('auth.can.manageClinic', false));

    $this->actingAs($auditor)->put(route('clinic.update'), validClinicPayload(['trade_name' => 'Otro']))->assertForbidden();

    expect(Clinic::current()->trade_name)->toBe('Sonrisa Ejemplo');
});
