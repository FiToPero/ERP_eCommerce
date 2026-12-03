<?php

// Comprueba la gestión de usuarios, verificación y perfiles Employee en Filament.

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Employee;
use App\Models\User;
use App\Support\UserEmailVerification;
use App\Support\UserRoleAssignments;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Notifications\VerifyEmail;
use Filament\Facades\Filament;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

// class UserManagementTest extends TestCase
// {
//     use RefreshDatabase;

//     private Role $adminRole;

//     /** Prepara el panel y un administrador con permisos explícitos de usuarios. */
//     protected function setUp(): void
//     {
//         parent::setUp();
//         Filament::setCurrentPanel(Filament::getPanel('admin'));
//         app(PermissionRegistrar::class)->forgetCachedPermissions();
//         $this->adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
//         Role::create(['name' => 'manager', 'guard_name' => 'web']);
//         Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
//         foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete', 'Restore', 'ForceDelete',
//             'RestoreAny', 'ForceDeleteAny'] as $action) {
//             $this->adminRole->givePermissionTo(Permission::create(['name' => $action.':User', 'guard_name' => 'web']));
//         }
//         $actor = User::factory()->create();
//         $actor->assignRole($this->adminRole);
//         $this->actingAs($actor);
//     }

//     /** Devuelve datos válidos para crear un usuario con su perfil de empleado. */
//     private function userData(array $overrides = []): array
//     {
//         return array_replace([
//             'user_name' => 'Empleado', 'email' => 'empleado@example.com',
//             'role_id' => $this->adminRole->id, 'password' => 'password123',
//             'passwordConfirmation' => 'password123',
//             'employee' => [
//                 'first_name' => 'Ana', 'last_name' => 'Prueba', 'type_identity' => 'DNI',
//                 'identity_number' => '12345678', 'CUIL' => '20123456789', 'phone' => '123456',
//                 'position' => 'Ventas', 'address' => 'Calle 1', 'city' => 'Ciudad',
//                 'state' => 'Estado', 'country' => 'País', 'postal_code' => '1000',
//                 'marital_status' => 'Single',
//             ],
//         ], $overrides);
//     }

//     /** Crea usuario y empleado, asigna el rol y envía un enlace de verificación. */
//     public function test_create_user_with_employee_and_verification(): void
//     {
//         Notification::fake();
//         Livewire::test(CreateUser::class)->set('data', $this->userData())
//             ->call('create')->assertHasNoFormErrors();
//         $user = User::where('email', 'empleado@example.com')->sole();
//         $this->assertTrue(Hash::check('password123', $user->password));
//         $this->assertTrue($user->hasRole('admin'));
//         $this->assertNull($user->email_verified_at);
//         $this->assertSame('Ana', $user->employee->first_name);
//         $this->assertTrue($user->employee->user->is($user));
//         Notification::assertSentToTimes($user, VerifyEmail::class, 1);
//     }

//     /** Evita altas con datos obligatorios o confirmación de contraseña incorrectos. */
//     public function test_create_validates_user_and_employee(): void
//     {
//         Notification::fake();
//         $data = $this->userData(['email' => 'incorrecto', 'passwordConfirmation' => 'incorrecta']);
//         $data['employee']['first_name'] = '';
//         Livewire::test(CreateUser::class)->set('data', $data)->call('create')
//             ->assertHasFormErrors(['email', 'password', 'employee.first_name']);
//         $this->assertDatabaseMissing('users', ['user_name' => 'Empleado']);
//         $this->assertDatabaseCount('employees', 1);
//         Notification::assertNothingSent();
//     }

//     /** Los identificadores duplicados se rechazan con errores y sin crear registros parciales. */
//     public function test_create_rejects_duplicate_user_and_employee_identifiers(): void
//     {
//         Notification::fake();
//         $existing = User::factory()->create(['email' => 'existente@example.com']);
//         $existing->employee->update([
//             'identity_number' => '12345678', 'CUIL' => '20123456789',
//         ]);
//         Livewire::test(CreateUser::class)
//             ->set('data', $this->userData(['email' => 'existente@example.com']))
//             ->call('create')
//             ->assertHasFormErrors(['email', 'employee.identity_number', 'employee.CUIL']);
//         $this->assertDatabaseMissing('users', ['user_name' => 'Empleado']);
//         $this->assertDatabaseCount('employees', 2);
//         Notification::assertNothingSent();
//     }

//     /** Un rol superior enviado manualmente se rechaza y no crea al usuario. */
//     public function test_create_rejects_forged_superior_role(): void
//     {
//         Notification::fake();
//         $role = Role::where('name', 'super_admin')->sole();
//         Livewire::test(CreateUser::class)->set('data', $this->userData(['role_id' => $role->id]))
//             ->call('create')->assertHasFormErrors(['role_id']);
//         $this->assertDatabaseMissing('users', ['email' => 'empleado@example.com']);
//         Notification::assertNothingSent();
//     }

//     /** Una falla al crear el perfil revierte el usuario y evita el envío de correo. */
//     public function test_creation_rolls_back_if_employee_creation_fails(): void
//     {
//         Notification::fake();
//         Event::listen('eloquent.creating: '.Employee::class, fn () => throw new RuntimeException('Fallo al crear empleado'));
//         try {
//             Livewire::test(CreateUser::class)->set('data', $this->userData())->call('create');
//             $this->fail('Se esperaba un fallo al crear el perfil.');
//         } catch (RuntimeException $exception) {
//             $this->assertSame('Fallo al crear empleado', $exception->getMessage());
//         }
//         $this->assertDatabaseMissing('users', ['email' => 'empleado@example.com']);
//         $this->assertDatabaseCount('employees', 1);
//         Notification::assertNothingSent();
//     }

//     /** Actualiza el usuario y el perfil sin modificar contraseña ni verificación. */
//     public function test_edit_user_and_employee_preserves_password_and_verification(): void
//     {
//         $user = User::factory()->create(['password' => 'password123']);
//         $user->assignRole($this->adminRole);
//         $employee = $user->employee;
//         $verifiedAt = $user->email_verified_at->toISOString();
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
//             ->set('data.user_name', 'Actualizado')->set('data.employee.first_name', 'María')
//             ->call('save')->assertHasNoFormErrors();
//         $this->assertSame('Actualizado', $user->fresh()->user_name);
//         $this->assertSame('María', $employee->fresh()->first_name);
//         $this->assertSame($verifiedAt, $user->fresh()->email_verified_at->toISOString());
//         $this->assertTrue(Hash::check('password123', $user->fresh()->password));
//         $this->assertDatabaseCount('employees', 2);
//     }

//     /** Confirma el cambio de correo, lo desverifica y envía un enlace al nuevo destino. */
//     public function test_email_change_requires_confirmation_and_sends_new_link(): void
//     {
//         Notification::fake();
//         $user = User::factory()->create();
//         $user->assignRole($this->adminRole);
//         $oldEmail = $user->email;
//         $form = Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
//             ->set('data.email', 'nuevo@example.com')->call('save')
//             ->assertActionMounted('confirmEmailChange');
//         $this->assertSame($oldEmail, $user->fresh()->email);
//         $form->callMountedAction()->assertHasNoFormErrors();
//         $user->refresh();
//         $this->assertSame('nuevo@example.com', $user->email);
//         $this->assertNull($user->email_verified_at);
//         Notification::assertSentToTimes($user, VerifyEmail::class, 1);
//         $url = Notification::sent($user, VerifyEmail::class)->first()->toMail($user)->actionUrl;
//         $this->get($url)->assertRedirect('/admin/login');
//         $this->assertTrue($user->fresh()->hasVerifiedEmail());
//     }

//     /** Rechaza una confirmación si otro proceso cambió el correo antes de guardarlo. */
//     public function test_email_change_rejects_stale_confirmation(): void
//     {
//         Notification::fake();
//         $user = User::factory()->create();
//         $user->assignRole($this->adminRole);
//         $form = Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
//             ->set('data.email', 'nuevo@example.com')->call('save')
//             ->assertActionMounted('confirmEmailChange');
//         $user->update(['email' => 'concurrente@example.com']);
//         $form->callMountedAction();
//         $this->assertSame('concurrente@example.com', $user->fresh()->email);
//         Notification::assertNothingSent();
//         FilamentNotification::assertNotified('No se pudo confirmar el cambio de correo');
//     }

//     /** Cancelar o confirmar un correo duplicado no modifica la identidad del usuario. */
//     public function test_email_change_cancellation_and_duplicate_email(): void
//     {
//         Notification::fake();
//         $user = User::factory()->create();
//         $user->assignRole($this->adminRole);
//         $other = User::factory()->create();
//         $original = $user->email;
//         $form = Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
//             ->set('data.email', $other->email)->call('save')->assertActionMounted('confirmEmailChange');
//         $form->call('unmountAction');
//         $this->assertSame($original, $user->fresh()->email);
//         $form->call('save')->callMountedAction()->assertHasErrors(['data.email' => 'unique']);
//         $this->assertSame($original, $user->fresh()->email);
//         $this->assertNotNull($user->fresh()->email_verified_at);
//         Notification::assertNothingSent();
//     }

//     /** Un enlace firmado anterior, vencido o modificado no verifica otro correo. */
//     public function test_user_verification_rejects_stale_expired_and_modified_links(): void
//     {
//         Notification::fake();
//         $user = User::factory()->unverified()->create();
//         app(UserEmailVerification::class)->send($user);
//         $url = Notification::sent($user, VerifyEmail::class)->first()->toMail($user)->actionUrl;
//         $this->get($url.'&changed=1')->assertForbidden();
//         $user->email = 'nuevo@example.com';
//         $user->save();
//         $this->get($url)->assertForbidden();
//         $expired = URL::temporarySignedRoute('admin-user.verify-email', now()->subMinute(), [
//             'id' => $user->id, 'hash' => sha1($user->email),
//         ]);
//         $this->get($expired)->assertForbidden();
//         $this->assertNull($user->fresh()->email_verified_at);
//     }

//     /** Verificar repetidamente conserva la fecha y aplica el límite de solicitudes. */
//     public function test_user_verification_is_idempotent_and_throttled(): void
//     {
//         Notification::fake();
//         $user = User::factory()->unverified()->create();
//         app(UserEmailVerification::class)->send($user);
//         $url = Notification::sent($user, VerifyEmail::class)->first()->toMail($user)->actionUrl;
//         $this->get($url)->assertRedirect('/admin/login');
//         $verifiedAt = $user->fresh()->email_verified_at->toISOString();
//         for ($attempt = 0; $attempt < 5; $attempt++) {
//             $this->get($url)->assertRedirect('/admin/login');
//         }
//         $this->get($url)->assertTooManyRequests();
//         $this->assertSame($verifiedAt, $user->fresh()->email_verified_at->toISOString());
//     }

//     /** El reenvío usa el correo guardado y la recuperación requiere acceso al panel. */
//     public function test_edit_actions_send_verification_and_password_reset(): void
//     {
//         Notification::fake();
//         $user = User::factory()->unverified()->create();
//         $user->assignRole($this->adminRole);
//         $form = Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
//             ->callAction('sendVerificationEmail');
//         Notification::assertSentToTimes($user, VerifyEmail::class, 1);
//         $form->callAction('sendPasswordReset');
//         Notification::assertSentToTimes($user, ResetPassword::class, 1);
//         $user->syncRoles([]);
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])->callAction('sendPasswordReset');
//         FilamentNotification::assertNotified('El usuario no tiene acceso al panel');
//         Notification::assertSentToTimes($user, ResetPassword::class, 1);
//     }

//     /** Informa fallos de transporte sin marcar el correo como verificado. */
//     public function test_verification_resend_reports_mail_failure(): void
//     {
//         $user = User::factory()->unverified()->create();
//         $user->assignRole($this->adminRole);
//         Event::listen(NotificationSending::class, function (NotificationSending $event): void {
//             if ($event->notification instanceof VerifyEmail) {
//                 throw new RuntimeException('Fallo de correo');
//             }
//         });
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])->callAction('sendVerificationEmail');
//         FilamentNotification::assertNotified('No se pudo enviar el correo de verificación');
//         $this->assertNull($user->fresh()->email_verified_at);
//     }

//     /** Bloquea la asignación de un rol superior o inválido por un administrador. */
//     public function test_role_assignment_rejects_privilege_escalation(): void
//     {
//         $actor = auth()->user();
//         $assignments = app(UserRoleAssignments::class);
//         $super = Role::where('name', 'super_admin')->sole();
//         $this->assertNotContains('super_admin', $assignments->allowedRoles($actor));
//         try {
//             $assignments->resolve($actor, $super->id);
//             $this->fail('El rol superior no debe poder asignarse.');
//         } catch (ValidationException $exception) {
//             $this->assertArrayHasKey('data.role_id', $exception->errors());
//         }
//         $this->expectException(ValidationException::class);
//         $assignments->resolve($actor, 'no-es-un-id');
//     }

//     /** Un administrador no puede gestionar usuarios con roles superiores. */
//     public function test_role_hierarchy_blocks_management_of_superior_user(): void
//     {
//         $target = User::factory()->create();
//         $target->assignRole('super_admin');
//         $this->assertFalse(app(UserRoleAssignments::class)->canManageUser(auth()->user(), $target));
//         $this->assertTrue(app(UserRoleAssignments::class)->canManageUser(auth()->user(), auth()->user()));
//     }

//     /** La edición también rechaza cambios reales sobre un usuario de mayor jerarquía. */
//     public function test_edit_rejects_changes_to_superior_user(): void
//     {
//         $target = User::factory()->create(['user_name' => 'Original']);
//         $target->assignRole('super_admin');
//         $employee = $target->employee;
//         $employee->update(['first_name' => 'Original']);
//         Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
//             ->set('data.user_name', 'Modificado')->set('data.role_id', $this->adminRole->id)
//             ->set('data.employee.first_name', 'Modificado')
//             ->call('save')->assertForbidden();
//         $this->assertSame('Original', $target->fresh()->user_name);
//         $this->assertSame('Original', $employee->fresh()->first_name);
//     }

//     /** Deniega acceso al listado y a la creación cuando faltan permisos. */
//     public function test_user_resource_requires_permissions(): void
//     {
//         $actor = User::factory()->create();
//         $role = Role::create(['name' => 'sales', 'guard_name' => 'web']);
//         $actor->assignRole($role);
//         $this->actingAs($actor);
//         Livewire::test(ListUsers::class)->assertForbidden();
//         Livewire::test(CreateUser::class)->assertForbidden();
//     }

//     /** Sin permiso de edición o borrado no se pueden modificar registros existentes. */
//     public function test_user_update_and_delete_require_permissions(): void
//     {
//         $target = User::factory()->create();
//         $actor = User::factory()->create();
//         $role = Role::create(['name' => 'sales', 'guard_name' => 'web']);
//         $role->givePermissionTo(Permission::where('name', 'ViewAny:User')->sole());
//         $actor->assignRole($role);
//         $this->actingAs($actor);
//         Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])->assertForbidden();
//         Livewire::test(ListUsers::class)->assertTableActionHidden('delete', $target);
//         $this->assertNotSoftDeleted($target);
//     }

//     /** Permite crear el perfil faltante de un usuario existente mediante la edición. */
//     public function test_edit_creates_missing_employee_profile(): void
//     {
//         $user = User::factory()->create();
//         $user->assignRole($this->adminRole);
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
//             ->set('data.employee', $this->userData()['employee'])
//             ->call('save')->assertHasNoFormErrors();
//         $this->assertSame('Ana', $user->fresh()->employee->first_name);
//         $this->assertDatabaseCount('employees', 2);
//     }

//     /** Rechaza identificadores del perfil que pertenecen a otro empleado. */
//     public function test_edit_rejects_employee_identifiers_used_by_another_user(): void
//     {
//         $user = User::factory()->create();
//         $user->assignRole($this->adminRole);
//         $other = Employee::factory()->create();
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
//             ->set('data.employee.identity_number', $other->identity_number)
//             ->set('data.employee.CUIL', $other->CUIL)
//             ->call('save')->assertHasFormErrors(['employee.identity_number', 'employee.CUIL']);
//         $this->assertNotSame($other->identity_number, $user->employee->fresh()->identity_number);
//     }

//     /** La baja lógica conserva el perfil; la definitiva elimina el perfil en cascada. */
//     public function test_user_delete_restore_and_force_delete_preserve_relationship_rules(): void
//     {
//         $user = User::factory()->create();
//         $user->assignRole($this->adminRole);
//         $employee = $user->employee;
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])->callAction('delete');
//         $this->assertSoftDeleted($user);
//         $this->assertDatabaseHas('users', ['id' => $user->id, 'employee_id' => $employee->id]);
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])->callAction('restore');
//         $this->assertNotSoftDeleted($user);
//         $this->assertSame($employee->id, $user->fresh()->employee->id);
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])->callAction('delete');
//         Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])->callAction('forceDelete');
//         $this->assertDatabaseMissing('users', ['id' => $user->id]);
//         $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
//     }

//     /** Filtra bajas y ejecuta acciones masivas solo sobre los registros seleccionados. */
//     public function test_list_filters_and_bulk_actions(): void
//     {
//         $first = User::factory()->create();
//         $second = User::factory()->create();
//         $untouched = User::factory()->create();
//         $table = Livewire::test(ListUsers::class)
//             ->assertCanSeeTableRecords([$first, $second, $untouched])
//             ->callTableBulkAction('delete', [$first, $second]);
//         $this->assertSoftDeleted($first);
//         $this->assertSoftDeleted($second);
//         $this->assertNotSoftDeleted($untouched);
//         $table->filterTable('trashed', false)->assertCanSeeTableRecords([$first, $second])
//             ->assertCanNotSeeTableRecords([$untouched])
//             ->callTableBulkAction('restore', [$first]);
//         $this->assertNotSoftDeleted($first);
//         $table->callTableBulkAction('forceDelete', [$second]);
//         $this->assertDatabaseMissing('users', ['id' => $second->id]);
//         $this->assertDatabaseHas('users', ['id' => $untouched->id]);
//     }

//     /** La clave foránea y la unicidad impiden compartir perfiles o referenciar empleados inexistentes. */
//     public function test_employee_relations_are_unique_and_require_existing_employee(): void
//     {
//         $user = User::factory()->create();
//         $employee = $user->employee;
//         $this->assertTrue($employee->user->is($user));
//         $this->assertTrue($user->employee->is($employee));
//         try {
//             User::factory()->create(['employee_id' => $employee->id]);
//             $this->fail('No debe existir más de un usuario para un perfil.');
//         } catch (QueryException $exception) {
//             $this->assertDatabaseCount('users', 2);
//         }
//         $this->expectException(QueryException::class);
//         User::factory()->create(['employee_id' => 999999]);
//     }
// }


// Define la clase de pruebas para la gestión de usuarios.
class UserManagementTest extends TestCase
{
    // Reinicia la base de datos entre pruebas para que una prueba
    // no afecte los datos ni los resultados de otra.
    use RefreshDatabase;

    // Guarda el rol de administrador creado durante la preparación
    // de cada prueba. Se reutiliza en distintos métodos.
    private Role $adminRole;

    /**
     * Prepara el panel y un administrador con permisos explícitos de usuarios.
     */
    protected function setUp(): void
    {
        // Ejecuta primero la preparación de la clase padre TestCase.
        parent::setUp();

        // Selecciona el panel "admin" de Filament para que las pruebas
        // de páginas y componentes se ejecuten en el contexto correcto.
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Limpia la caché de permisos de Spatie para que las pruebas
        // reconozcan los roles y permisos recién creados.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Crea el rol admin y lo guarda en una propiedad de la prueba.
        // El guard "web" indica qué sistema de autenticación lo utiliza.
        $this->adminRole = Role::create([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        // Crea también estos roles, necesarios para probar la jerarquía
        // y el rechazo de asignaciones de privilegios superiores.
        Role::create(['name' => 'manager', 'guard_name' => 'web']);
        Role::create(['name' => 'super_admin', 'guard_name' => 'web']);

        // Recorre las acciones que el administrador podrá realizar
        // sobre el recurso User.
        foreach ([
            'ViewAny',
            'View',
            'Create',
            'Update',
            'Delete',
            'Restore',
            'ForceDelete',
            'RestoreAny',
            'ForceDeleteAny',
        ] as $action) {
            // Crea un permiso con formato "Accion:User" y se lo asigna
            // al rol admin. Por ejemplo: "Create:User".
            $this->adminRole->givePermissionTo(
                Permission::create([
                    'name' => $action . ':User',
                    'guard_name' => 'web',
                ])
            );
        }

        // Genera un usuario que actuará como administrador durante la prueba.
        $actor = User::factory()->create();

        // Asigna al usuario el rol admin creado arriba.
        $actor->assignRole($this->adminRole);

        // Autentica ese usuario para las solicitudes y componentes Livewire
        // que se ejecuten en esta prueba.
        $this->actingAs($actor);
    }

    /**
     * Devuelve datos válidos para crear un usuario con su perfil de empleado.
     */
    private function userData(array $overrides = []): array
    {
        // Construye un conjunto base de datos válidos.
        // array_replace permite reemplazar cualquier valor base mediante
        // el argumento $overrides, incluso claves anidadas si se reemplaza
        // el arreglo employee completo.
        return array_replace([
            // Datos principales de la cuenta de usuario.
            'user_name' => 'Empleado',
            'email' => 'empleado@example.com',

            // Asigna inicialmente al usuario el rol admin de esta prueba.
            'role_id' => $this->adminRole->id,

            // Contraseña y confirmación: deben coincidir.
            'password' => 'password123',
            'passwordConfirmation' => 'password123',

            // Datos asociados al perfil de empleado.
            'employee' => [
                'first_name' => 'Ana',
                'last_name' => 'Prueba',
                'type_identity' => 'DNI',
                'identity_number' => '12345678',
                'CUIL' => '20123456789',
                'phone' => '123456',
                'position' => 'Ventas',
                'address' => 'Calle 1',
                'city' => 'Ciudad',
                'state' => 'Estado',
                'country' => 'País',
                'postal_code' => '1000',
                'marital_status' => 'Single',
            ],
        ], $overrides);
    }

    /**
     * Crea usuario y empleado, asigna el rol y envía un enlace de verificación.
     */
    public function test_create_user_with_employee_and_verification(): void
    {
        // Intercepta las notificaciones para que no se envíen realmente.
        Notification::fake();

        // Abre el formulario Livewire de creación, llena sus datos
        // y llama al método create.
        Livewire::test(CreateUser::class)
            ->set('data', $this->userData())
            ->call('create')
            // Comprueba que el formulario no terminó con errores de validación.
            ->assertHasNoFormErrors();

        // Busca el usuario creado por su correo. sole() exige que exista
        // exactamente un resultado; falla si no hay ninguno o hay más de uno.
        $user = User::where('email', 'empleado@example.com')->sole();

        // Comprueba que la contraseña almacenada corresponde a la original.
        // Hash::check verifica el hash sin exigir que la base guarde el texto plano.
        $this->assertTrue(Hash::check('password123', $user->password));

        // Comprueba que el rol admin se asignó correctamente.
        $this->assertTrue($user->hasRole('admin'));

        // Comprueba que la cuenta todavía no está verificada.
        $this->assertNull($user->email_verified_at);

        // Comprueba que se creó el perfil de empleado con el nombre esperado.
        $this->assertSame('Ana', $user->employee->first_name);

        // Comprueba que la relación inversa del perfil apunta al mismo usuario.
        $this->assertTrue($user->employee->user->is($user));

        // Comprueba que se programó exactamente una notificación
        // de verificación para ese usuario.
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    /**
     * Evita altas con datos obligatorios o confirmación de contraseña incorrectos.
     */
    public function test_create_validates_user_and_employee(): void
    {
        // Evita que se envíen notificaciones reales durante esta prueba.
        Notification::fake();

        // Prepara datos inválidos: correo mal formado y confirmación incorrecta.
        $data = $this->userData([
            'email' => 'incorrecto',
            'passwordConfirmation' => 'incorrecta',
        ]);

        // Además, deja vacío un dato obligatorio del perfil del empleado.
        $data['employee']['first_name'] = '';

        // Intenta enviar el formulario de creación con los datos inválidos.
        Livewire::test(CreateUser::class)
            ->set('data', $data)
            ->call('create')
            // Comprueba que hay errores en esos tres campos.
            ->assertHasFormErrors([
                'email',
                'password',
                'employee.first_name',
            ]);

        // Comprueba que no se insertó el usuario con ese nombre.
        $this->assertDatabaseMissing('users', ['user_name' => 'Empleado']);

        // El contador debe seguir en 1: el usuario inicial creado en setUp
        // también tiene un perfil de empleado.
        $this->assertDatabaseCount('employees', 1);

        // Comprueba que el intento fallido no envió notificaciones.
        Notification::assertNothingSent();
    }

    /**
     * Los identificadores duplicados se rechazan con errores y sin crear registros parciales.
     */
    public function test_create_rejects_duplicate_user_and_employee_identifiers(): void
    {
        // Intercepta las notificaciones para verificar que no se envíen.
        Notification::fake();

        // Crea un usuario existente con el correo que se intentará reutilizar.
        $existing = User::factory()->create([
            'email' => 'existente@example.com',
        ]);

        // Actualiza su perfil para que también tenga los identificadores
        // que se intentarán duplicar.
        $existing->employee->update([
            'identity_number' => '12345678',
            'CUIL' => '20123456789',
        ]);

        // Envía el formulario con el correo y los identificadores duplicados.
        Livewire::test(CreateUser::class)
            ->set('data', $this->userData([
                'email' => 'existente@example.com',
            ]))
            ->call('create')
            // Comprueba que se detecten los tres duplicados.
            ->assertHasFormErrors([
                'email',
                'employee.identity_number',
                'employee.CUIL',
            ]);

        // No debe haberse creado el usuario nuevo.
        $this->assertDatabaseMissing('users', ['user_name' => 'Empleado']);

        // Debe haber dos perfiles: el del usuario creado en setUp
        // y el del usuario existente de esta prueba.
        $this->assertDatabaseCount('employees', 2);

        // El formulario inválido no debe enviar notificaciones.
        Notification::assertNothingSent();
    }

    /**
     * Un rol superior enviado manualmente se rechaza y no crea al usuario.
     */
    public function test_create_rejects_forged_superior_role(): void
    {
        // Intercepta las notificaciones para que no salgan realmente.
        Notification::fake();

        // Recupera exactamente el rol super_admin creado en setUp.
        $role = Role::where('name', 'super_admin')->sole();

        // Intenta crear un usuario enviando manualmente el ID de ese rol.
        Livewire::test(CreateUser::class)
            ->set('data', $this->userData([
                'role_id' => $role->id,
            ]))
            ->call('create')
            // Comprueba que el formulario rechaza el campo role_id.
            ->assertHasFormErrors(['role_id']);

        // Comprueba que el usuario no fue insertado.
        $this->assertDatabaseMissing('users', [
            'email' => 'empleado@example.com',
        ]);

        // No debe enviarse ninguna notificación.
        Notification::assertNothingSent();
    }

    /**
     * Una falla al crear el perfil revierte el usuario y evita el envío de correo.
     */
    public function test_creation_rolls_back_if_employee_creation_fails(): void
    {
        // Intercepta las notificaciones para poder comprobar que no se envíen.
        Notification::fake();

        // Registra un listener para el evento de creación de Employee.
        // Cuando Eloquent intente crear el modelo, el listener lanza una excepción.
        Event::listen(
            'eloquent.creating: ' . Employee::class,
            fn () => throw new RuntimeException('Fallo al crear empleado')
        );

        try {
            // Intenta crear usuario y perfil. La excepción debería producirse
            // al comenzar la creación del perfil.
            Livewire::test(CreateUser::class)
                ->set('data', $this->userData())
                ->call('create');

            // Si no hubo excepción, la prueba debe fallar porque la simulación
            // de la falla no se activó.
            $this->fail('Se esperaba un fallo al crear el perfil.');
        } catch (RuntimeException $exception) {
            // Comprueba que se recibió precisamente la excepción esperada.
            $this->assertSame(
                'Fallo al crear empleado',
                $exception->getMessage()
            );
        }

        // Comprueba que la transacción revirtió también la creación del usuario.
        $this->assertDatabaseMissing('users', [
            'email' => 'empleado@example.com',
        ]);

        // Solo debe seguir existiendo el perfil creado en setUp.
        $this->assertDatabaseCount('employees', 1);

        // La operación incompleta no debe haber enviado notificaciones.
        Notification::assertNothingSent();
    }

    /**
     * Actualiza el usuario y el perfil sin modificar contraseña ni verificación.
     */
    public function test_edit_user_and_employee_preserves_password_and_verification(): void
    {
        // Crea otro usuario con una contraseña conocida para poder comprobar
        // después que la edición no la cambió.
        $user = User::factory()->create([
            'password' => 'password123',
        ]);

        // Le asigna el rol necesario para que el formulario permita editarlo.
        $user->assignRole($this->adminRole);

        // Guarda una referencia al perfil asociado al usuario.
        $employee = $user->employee;

        // Guarda la fecha de verificación original en formato ISO 8601.
        $verifiedAt = $user->email_verified_at->toISOString();

        // Abre el formulario de edición usando la clave de ruta del usuario.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            // Cambia el nombre de usuario y el nombre del empleado.
            ->set('data.user_name', 'Actualizado')
            ->set('data.employee.first_name', 'María')
            ->call('save')
            // Comprueba que los cambios pasan la validación.
            ->assertHasNoFormErrors();

        // Recarga el usuario desde la base y verifica el nombre actualizado.
        $this->assertSame('Actualizado', $user->fresh()->user_name);

        // Recarga el perfil y verifica su nuevo nombre.
        $this->assertSame('María', $employee->fresh()->first_name);

        // Comprueba que editar otros campos no alteró la fecha de verificación.
        $this->assertSame(
            $verifiedAt,
            $user->fresh()->email_verified_at->toISOString()
        );

        // Comprueba que la contraseña anterior todavía es válida.
        $this->assertTrue(
            Hash::check('password123', $user->fresh()->password)
        );

        // Hay dos perfiles: el del usuario de setUp y el de este usuario.
        // La edición no debe crear un tercer perfil.
        $this->assertDatabaseCount('employees', 2);
    }

    /**
     * Confirma el cambio de correo, lo desverifica y envía un enlace al nuevo destino.
     */
    public function test_email_change_requires_confirmation_and_sends_new_link(): void
    {
        // Intercepta las notificaciones para inspeccionarlas sin enviarlas realmente.
        Notification::fake();

        // Crea un usuario y le asigna un rol que permite usar el panel.
        $user = User::factory()->create();
        $user->assignRole($this->adminRole);

        // Conserva el correo actual para comprobar que no cambia antes
        // de confirmar la acción.
        $oldEmail = $user->email;

        // Abre la edición, propone otro correo y guarda.
        $form = Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->set('data.email', 'nuevo@example.com')
            ->call('save')
            // El guardado debe abrir la acción de confirmación.
            ->assertActionMounted('confirmEmailChange');

        // Antes de confirmar, el correo guardado debe seguir siendo el anterior.
        $this->assertSame($oldEmail, $user->fresh()->email);

        // Ejecuta la acción de confirmación y comprueba que no haya errores.
        $form->callMountedAction()->assertHasNoFormErrors();

        // Recarga el usuario para leer los valores persistidos.
        $user->refresh();

        // El correo debe ser ahora el nuevo.
        $this->assertSame('nuevo@example.com', $user->email);

        // El cambio de dirección invalida la verificación anterior.
        $this->assertNull($user->email_verified_at);

        // Comprueba que se envió una notificación de verificación.
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);

        // Obtiene la URL de acción del correo simulado de verificación.
        $url = Notification::sent($user, VerifyEmail::class)
            ->first()
            ->toMail($user)
            ->actionUrl;

        // Visita el enlace firmado y comprueba que el flujo redirige al login.
        $this->get($url)->assertRedirect('/admin/login');

        // Después de visitar el enlace, el usuario debe quedar verificado.
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    /**
     * Rechaza una confirmación si otro proceso cambió el correo antes de guardarlo.
     */
    public function test_email_change_rejects_stale_confirmation(): void
    {
        // Intercepta las notificaciones para confirmar que no se envíe ninguna.
        Notification::fake();

        // Crea un usuario autorizado para acceder al panel.
        $user = User::factory()->create();
        $user->assignRole($this->adminRole);

        // Propone un correo nuevo y deja abierta la acción de confirmación.
        $form = Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->set('data.email', 'nuevo@example.com')
            ->call('save')
            ->assertActionMounted('confirmEmailChange');

        // Simula una actualización concurrente realizada por otro proceso.
        $user->update(['email' => 'concurrente@example.com']);

        // Intenta confirmar la propuesta original, que ya está desactualizada.
        $form->callMountedAction();

        // El correo concurrente debe conservarse; la confirmación vieja
        // no debe sobrescribirlo.
        $this->assertSame(
            'concurrente@example.com',
            $user->fresh()->email
        );

        // No debe haberse enviado un enlace para el cambio rechazado.
        Notification::assertNothingSent();

        // Comprueba que Filament notificó que la confirmación no pudo aplicarse.
        FilamentNotification::assertNotified(
            'The email change could not be confirmed'
        );
    }

    /**
     * Cancelar o confirmar un correo duplicado no modifica la identidad del usuario.
     */
    public function test_email_change_cancellation_and_duplicate_email(): void
    {
        // Intercepta las notificaciones para no enviar correos reales.
        Notification::fake();

        // Crea el usuario que se intentará editar y le asigna acceso al panel.
        $user = User::factory()->create();
        $user->assignRole($this->adminRole);

        // Crea otro usuario cuyo correo se usará para probar el duplicado.
        $other = User::factory()->create();

        // Guarda el correo original del usuario editado.
        $original = $user->email;

        // Propone el correo que ya pertenece a $other y abre la confirmación.
        $form = Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->set('data.email', $other->email)
            ->call('save')
            ->assertActionMounted('confirmEmailChange');

        // Desmonta (cancela) la acción de confirmación.
        $form->call('unmountAction');

        // Cancelar debe dejar intacto el correo original.
        $this->assertSame($original, $user->fresh()->email);

        // Vuelve a iniciar el guardado y confirma la acción.
        // La validación de unicidad debe rechazar el correo duplicado.
        $form->call('save')
            ->callMountedAction()
            ->assertHasErrors(['data.email' => 'unique']);

        // El correo tampoco debe cambiar después del intento rechazado.
        $this->assertSame($original, $user->fresh()->email);

        // Como el correo no cambió, la verificación original sigue vigente.
        $this->assertNotNull($user->fresh()->email_verified_at);

        // No debe enviarse ningún correo para una operación cancelada o inválida.
        Notification::assertNothingSent();
    }

    /**
     * Un enlace firmado anterior, vencido o modificado no verifica otro correo.
     */
    public function test_user_verification_rejects_stale_expired_and_modified_links(): void
    {
        // Intercepta las notificaciones para obtener el enlace firmado.
        Notification::fake();

        // Crea un usuario que todavía no tiene correo verificado.
        $user = User::factory()->unverified()->create();

        // Solicita el envío de su enlace de verificación.
        app(UserEmailVerification::class)->send($user);

        // Extrae la URL de acción de la notificación simulada.
        $url = Notification::sent($user, VerifyEmail::class)
            ->first()
            ->toMail($user)
            ->actionUrl;

        // Modifica la URL agregando un parámetro.
        // La firma debería dejar de ser válida y la respuesta ser 403 Forbidden.
        $this->get($url . '&changed=1')->assertForbidden();

        // Cambia el correo del usuario después de generar el enlace original.
        $user->email = 'nuevo@example.com';
        $user->save();

        // El enlace que se generó para el correo anterior ya no debe servir.
        $this->get($url)->assertForbidden();

        // Genera un enlace firmado cuya fecha de vencimiento ya pasó:
        // now()->subMinute() representa un minuto atrás.
        $expired = URL::temporarySignedRoute(
            'admin-user.verify-email',
            now()->subMinute(),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        // Un enlace vencido también debe rechazarse con 403.
        $this->get($expired)->assertForbidden();

        // Ninguno de esos intentos debe verificar el correo.
        $this->assertNull($user->fresh()->email_verified_at);
    }

    /**
     * Verificar repetidamente conserva la fecha y aplica el límite de solicitudes.
     */
    public function test_user_verification_is_idempotent_and_throttled(): void
    {
        // Simula las notificaciones para poder extraer el enlace.
        Notification::fake();

        // Crea una cuenta todavía no verificada.
        $user = User::factory()->unverified()->create();

        // Envía la notificación que contiene el enlace firmado.
        app(UserEmailVerification::class)->send($user);

        // Recupera la URL de verificación creada por la notificación.
        $url = Notification::sent($user, VerifyEmail::class)
            ->first()
            ->toMail($user)
            ->actionUrl;

        // La primera visita verifica el correo y redirige al login.
        $this->get($url)->assertRedirect('/admin/login');

        // Guarda la fecha de verificación para comprobar que no se modifique
        // en las visitas posteriores.
        $verifiedAt = $user->fresh()->email_verified_at->toISOString();

        // Repite la solicitud cinco veces. Cada una debe seguir redirigiendo
        // al login porque el enlace corresponde a una cuenta ya verificada.
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->get($url)->assertRedirect('/admin/login');
        }

        // La solicitud siguiente debe superar el límite configurado
        // y responder con HTTP 429 Too Many Requests.
        $this->get($url)->assertTooManyRequests();

        // La repetición del enlace no debe cambiar la fecha original.
        $this->assertSame(
            $verifiedAt,
            $user->fresh()->email_verified_at->toISOString()
        );
    }

    /**
     * El reenvío usa el correo guardado y la recuperación requiere acceso al panel.
     */
    public function test_edit_actions_send_verification_and_password_reset(): void
    {
        // Intercepta las notificaciones para contarlas.
        Notification::fake();

        // Crea una cuenta sin verificar y le asigna acceso al panel.
        $user = User::factory()->unverified()->create();
        $user->assignRole($this->adminRole);

        // Abre el formulario de edición y ejecuta la acción de reenvío
        // del correo de verificación.
        $form = Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])->callAction('sendVerificationEmail');

        // Comprueba que se envió una notificación de verificación.
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);

        // Ejecuta la acción para enviar el enlace de restablecimiento
        // de contraseña.
        $form->callAction('sendPasswordReset');

        // Comprueba que se envió exactamente una notificación de recuperación.
        Notification::assertSentToTimes($user, ResetPassword::class, 1);

        // Retira todos los roles del usuario: ya no debería tener acceso al panel.
        $user->syncRoles([]);

        // Intenta enviar otra recuperación después de quitarle el rol.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])->callAction('sendPasswordReset');

        // Comprueba que la aplicación informó que el usuario ya no tiene acceso.
        FilamentNotification::assertNotified(
            'The user does not have access to the panel'
        );

        // No debe haberse enviado una segunda notificación de recuperación.
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    /**
     * Informa fallos de transporte sin marcar el correo como verificado.
     */
    public function test_verification_resend_reports_mail_failure(): void
    {
        // Crea un usuario no verificado y con permisos para acceder al panel.
        $user = User::factory()->unverified()->create();
        $user->assignRole($this->adminRole);

        // Escucha el evento que se dispara al enviar una notificación.
        Event::listen(
            NotificationSending::class,
            function (NotificationSending $event): void {
                // Solo provoca el fallo para las notificaciones VerifyEmail.
                if ($event->notification instanceof VerifyEmail) {
                    throw new RuntimeException('Fallo de correo');
                }
            }
        );

        // Intenta volver a enviar el correo de verificación.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])->callAction('sendVerificationEmail');

        // Comprueba que la interfaz mostró el mensaje de error esperado.
        FilamentNotification::assertNotified(
            'The email verification email could not be sent'
        );

        // Un fallo al enviar el correo no debe verificar la cuenta.
        $this->assertNull($user->fresh()->email_verified_at);
    }

    /**
     * Bloquea la asignación de un rol superior o inválido por un administrador.
     */
    public function test_role_assignment_rejects_privilege_escalation(): void
    {
        // Obtiene el usuario autenticado, que actúa como administrador.
        $actor = auth()->user();

        // Resuelve el servicio que determina qué roles se pueden asignar.
        $assignments = app(UserRoleAssignments::class);

        // Recupera el rol superior que no debe poder asignar el administrador.
        $super = Role::where('name', 'super_admin')->sole();

        // Comprueba que super_admin no aparezca entre los roles permitidos.
        $this->assertNotContains(
            'super_admin',
            $assignments->allowedRoles($actor)
        );

        try {
            // Intenta resolver el rol superior mediante su ID.
            $assignments->resolve($actor, $super->id);

            // Si no hay excepción, la prueba falla: el rol debía rechazarse.
            $this->fail('El rol superior no debe poder asignarse.');
        } catch (ValidationException $exception) {
            // Comprueba que el error de validación se asocie al campo role_id.
            $this->assertArrayHasKey(
                'data.role_id',
                $exception->errors()
            );
        }

        // A partir de aquí se espera una excepción para el ID inválido.
        $this->expectException(ValidationException::class);

        // Intenta resolver un valor que no corresponde a un ID válido.
        $assignments->resolve($actor, 'no-es-un-id');
    }

    /**
     * Un administrador no puede gestionar usuarios con roles superiores.
     */
    public function test_role_hierarchy_blocks_management_of_superior_user(): void
    {
        // Crea un usuario objetivo y le asigna el rol superior.
        $target = User::factory()->create();
        $target->assignRole('super_admin');

        // El administrador actual no debe poder gestionar a ese usuario.
        $this->assertFalse(
            app(UserRoleAssignments::class)
                ->canManageUser(auth()->user(), $target)
        );

        // En cambio, sí debe poder gestionarse a sí mismo.
        $this->assertTrue(
            app(UserRoleAssignments::class)
                ->canManageUser(auth()->user(), auth()->user())
        );
    }

    /**
     * La edición también rechaza cambios reales sobre un usuario de mayor jerarquía.
     */
    public function test_edit_rejects_changes_to_superior_user(): void
    {
        // Crea un usuario objetivo con un nombre conocido.
        $target = User::factory()->create([
            'user_name' => 'Original',
        ]);

        // Asigna al objetivo el rol super_admin.
        $target->assignRole('super_admin');

        // Guarda el perfil del usuario y establece un nombre conocido.
        $employee = $target->employee;
        $employee->update(['first_name' => 'Original']);

        // Intenta cambiar campos del usuario superior desde el formulario.
        Livewire::test(EditUser::class, [
            'record' => $target->getRouteKey(),
        ])
            ->set('data.user_name', 'Modificado')
            ->set('data.role_id', $this->adminRole->id)
            ->set('data.employee.first_name', 'Modificado')
            ->call('save')
            // La solicitud debe terminar prohibida.
            ->assertForbidden();

        // Comprueba que el nombre del usuario no haya cambiado.
        $this->assertSame('Original', $target->fresh()->user_name);

        // Comprueba que tampoco haya cambiado el nombre del perfil.
        $this->assertSame('Original', $employee->fresh()->first_name);
    }

    /**
     * Deniega acceso al listado y a la creación cuando faltan permisos.
     */
    public function test_user_resource_requires_permissions(): void
    {
        // Crea un usuario que no recibirá permisos de gestión de usuarios.
        $actor = User::factory()->create();

        // Crea un rol de ventas sin permisos específicos.
        $role = Role::create([
            'name' => 'sales',
            'guard_name' => 'web',
        ]);

        // Asigna ese rol sin permisos al usuario.
        $actor->assignRole($role);

        // Cambia la autenticación al usuario sin permisos.
        $this->actingAs($actor);

        // El usuario sin permisos no debe abrir el listado.
        Livewire::test(ListUsers::class)->assertForbidden();

        // Tampoco debe abrir el formulario de creación.
        Livewire::test(CreateUser::class)->assertForbidden();
    }

    /**
     * Sin permiso de edición o borrado no se pueden modificar registros existentes.
     */
    public function test_user_update_and_delete_require_permissions(): void
    {
        // Crea un usuario objetivo que el actor intentará modificar o borrar.
        $target = User::factory()->create();

        // Crea el actor que tendrá permiso de lectura, pero no de edición o borrado.
        $actor = User::factory()->create();

        // Crea un rol limitado para esta prueba.
        $role = Role::create([
            'name' => 'sales',
            'guard_name' => 'web',
        ]);

        // Concede únicamente el permiso para ver el listado de usuarios.
        $role->givePermissionTo(
            Permission::where('name', 'ViewAny:User')->sole()
        );

        // Asigna el rol limitado al actor y lo autentica.
        $actor->assignRole($role);
        $this->actingAs($actor);

        // No debe poder abrir la edición del usuario objetivo.
        Livewire::test(EditUser::class, [
            'record' => $target->getRouteKey(),
        ])->assertForbidden();

        // En el listado, la acción individual de borrado debe estar oculta.
        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('delete', $target);

        // El registro debe seguir activo: no se borró.
        $this->assertNotSoftDeleted($target);
    }

    /**
     * Permite crear el perfil faltante de un usuario existente mediante la edición.
     */
    public function test_edit_creates_missing_employee_profile(): void
    {
        // Crea un usuario y le asigna el rol de administrador.
        $user = User::factory()->create();
        $user->assignRole($this->adminRole);

        // Abre la edición y completa los datos del perfil de empleado.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->set('data.employee', $this->userData()['employee'])
            ->call('save')
            // El formulario debe aceptar los datos.
            ->assertHasNoFormErrors();

        // Comprueba que se creó el perfil asociado con el nombre indicado.
        $this->assertSame('Ana', $user->fresh()->employee->first_name);

        // Debe haber dos perfiles: el del usuario de setUp y el recién creado.
        $this->assertDatabaseCount('employees', 2);
    }

    /**
     * Rechaza identificadores del perfil que pertenecen a otro empleado.
     */
    public function test_edit_rejects_employee_identifiers_used_by_another_user(): void
    {
        // Crea el usuario cuyo perfil se va a editar.
        $user = User::factory()->create();
        $user->assignRole($this->adminRole);

        // Crea otro perfil de empleado cuyos identificadores se intentarán copiar.
        $other = Employee::factory()->create();

        // Intenta asignarle al perfil del usuario los identificadores del otro.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])
            ->set(
                'data.employee.identity_number',
                $other->identity_number
            )
            ->set('data.employee.CUIL', $other->CUIL)
            ->call('save')
            // Ambos campos deben fallar la validación de unicidad.
            ->assertHasFormErrors([
                'employee.identity_number',
                'employee.CUIL',
            ]);

        // Comprueba que el número de identidad del usuario no se haya cambiado
        // al valor que ya pertenece al otro perfil.
        $this->assertNotSame(
            $other->identity_number,
            $user->employee->fresh()->identity_number
        );
    }

    /**
     * La baja lógica conserva el perfil; la definitiva elimina el perfil en cascada.
     */
    public function test_user_delete_restore_and_force_delete_preserve_relationship_rules(): void
    {
        // Crea un usuario administrable y guarda su perfil relacionado.
        $user = User::factory()->create();
        $user->assignRole($this->adminRole);
        $employee = $user->employee;

        // Ejecuta el borrado lógico desde la acción de Filament.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])->callAction('delete');

        // Comprueba que el usuario tiene soft delete.
        $this->assertSoftDeleted($user);

        // El registro sigue en la tabla y conserva la referencia al perfil.
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'employee_id' => $employee->id,
        ]);

        // Restaura al usuario desde la acción correspondiente.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])->callAction('restore');

        // Comprueba que ya no está marcado como eliminado.
        $this->assertNotSoftDeleted($user);

        // La restauración debe conservar la relación con el mismo perfil.
        $this->assertSame(
            $employee->id,
            $user->fresh()->employee->id
        );

        // Vuelve a aplicar el borrado lógico antes del borrado definitivo.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])->callAction('delete');

        // Elimina definitivamente al usuario.
        Livewire::test(EditUser::class, [
            'record' => $user->getRouteKey(),
        ])->callAction('forceDelete');

        // El usuario ya no debe existir en la base de datos.
        $this->assertDatabaseMissing('users', ['id' => $user->id]);

        // El perfil asociado también debe haberse eliminado en cascada.
        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    }

    /**
     * Filtra bajas y ejecuta acciones masivas solo sobre los registros seleccionados.
     */
    public function test_list_filters_and_bulk_actions(): void
    {
        // Crea tres usuarios para distinguir los seleccionados del intacto.
        $first = User::factory()->create();
        $second = User::factory()->create();
        $untouched = User::factory()->create();

        // Abre el listado, comprueba que se ven los tres usuarios
        // y aplica borrado lógico solo a los dos seleccionados.
        $table = Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$first, $second, $untouched])
            ->callTableBulkAction('delete', [$first, $second]);

        // Los dos seleccionados deben quedar eliminados lógicamente.
        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);

        // El tercero no debe verse afectado.
        $this->assertNotSoftDeleted($untouched);

        // Ajusta el filtro "trashed" y comprueba los registros visibles.
        // Después restaura solo al primer usuario.
        $table->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$first, $second])
            ->assertCanNotSeeTableRecords([$untouched])
            ->callTableBulkAction('restore', [$first]);

        // El primero ya debe estar restaurado.
        $this->assertNotSoftDeleted($first);

        // Elimina definitivamente al segundo usuario seleccionado.
        $table->callTableBulkAction('forceDelete', [$second]);

        // Comprueba que el segundo ya no existe.
        $this->assertDatabaseMissing('users', ['id' => $second->id]);

        // El tercero sigue existiendo.
        $this->assertDatabaseHas('users', ['id' => $untouched->id]);
    }

    /**
     * La clave foránea y la unicidad impiden compartir perfiles o referenciar empleados inexistentes.
     */
    public function test_employee_relations_are_unique_and_require_existing_employee(): void
    {
        // Crea un usuario con su perfil de empleado.
        $user = User::factory()->create();
        $employee = $user->employee;

        // Comprueba que el perfil apunta de vuelta al usuario correcto.
        $this->assertTrue($employee->user->is($user));

        // Comprueba también la relación desde el usuario al perfil.
        $this->assertTrue($user->employee->is($employee));

        try {
            // Intenta crear otro usuario usando el mismo employee_id.
            // La restricción de unicidad de la base debe impedirlo.
            User::factory()->create([
                'employee_id' => $employee->id,
            ]);

            // Si no se produce una excepción, la prueba debe fallar.
            $this->fail('No debe existir más de un usuario para un perfil.');
        } catch (QueryException $exception) {
            // La inserción fallida no debe aumentar el total de usuarios.
            // El contador 2 incluye el usuario inicial de setUp y $user.
            $this->assertDatabaseCount('users', 2);
        }

        // La próxima operación debe producir una excepción de base de datos.
        $this->expectException(QueryException::class);

        // Intenta asociar un usuario con un empleado inexistente.
        // La clave foránea debe rechazar el employee_id 999999.
        User::factory()->create([
            'employee_id' => 999999,
        ]);
    }
}