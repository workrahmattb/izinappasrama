<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PermitDesk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PermitDeskTest extends TestCase
{
    use RefreshDatabase;

    private int $member;

    private int $permission;

    private int $gate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setTime(10, 0));
        $dorm = DB::table('dorms')->insertGetId(['name' => 'Asrama Merapi']);
        $this->member = DB::table('members')->insertGetId(['name' => 'Budi', 'member_code' => '123', 'dorm_id' => $dorm]);
        DB::table('cards')->insert(['member_id' => $this->member, 'uid' => '00001234']);
        $this->permission = DB::table('stations')->insertGetId(['name' => 'Meja izin', 'type' => 'permission']);
        $this->gate = DB::table('stations')->insertGetId(['name' => 'Gerbang utama', 'type' => 'gate']);
    }

    public function test_student_exit_requires_confirmation_and_return_is_automatic(): void
    {
        $due = now('Asia/Jakarta')->toDateString();
        $this->actingAs(User::factory()->create(['role' => 'permission_admin']));
        $this->get(route('permits.create'))->assertOk();
        Livewire::test('pages::permits.scan')
            ->assertSet('stationId', $this->permission)
            ->assertSee('Tempelkan kartu')->assertDontSee('Masukkan UID')->assertDontSee('Pilih stasiun')
            ->call('scan', '00001234')
            ->assertSet('result', 'pending')
            ->assertSee('Asrama Merapi')
            ->set('type', 1)
            ->set('due', $due)
            ->call('issue')
            ->assertHasNoErrors()
            ->assertSet('result', 'issued');

        $this->assertDatabaseHas('leave_permits', ['member_id' => $this->member, 'status' => 'ready']);
        $this->actingAs(User::factory()->create(['role' => 'guard']));
        $this->get(route('permits.ready'))->assertOk()->assertSee('Budi')->assertSee('Asrama Merapi');
        $this->get(route('permits.gate'))->assertOk()->assertSee('Scan Gerbang')->assertDontSee('Pilih stasiun');
        $gate = Livewire::test('pages::permits.scan', ['desk' => 'gate'])->assertSet('stationId', $this->gate)
            ->call('scan', '00001234')->assertSet('result', 'pending')->assertSee('Konfirmasi keluar')->assertSee('Catat keluar')->assertDontSee('Masukkan UID');
        $this->assertDatabaseHas('leave_permits', ['status' => 'ready', 'exited_at' => null]);

        $gate->call('decide', false)->assertHasErrors('reason')
            ->set('reason', 'Foto perlu diperiksa')->call('decide', false)->assertSet('result', 'guard_rejected');
        $this->assertDatabaseHas('leave_permits', ['status' => 'ready']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'guard_rejected']);
        $gate->call('scan', '00001234')->assertSet('result', 'duplicate');
        $this->travel(6)->seconds();
        $gate->call('scan', '00001234')->call('decide', true)->assertSet('result', 'accepted');
        $this->assertDatabaseHas('leave_permits', ['status' => 'out']);
        $this->travel(1)->days();
        app(PermitDesk::class)->refreshStatuses();
        $this->assertDatabaseHas('leave_permits', ['status' => 'overdue']);
        $this->get(route('permits.outside'))->assertOk()->assertSee('Terlambat');

        $gate->call('scan', '00001234')->assertSet('result', 'accepted')
            ->assertSee('Siswa sudah kembali')->assertDontSee('Catat kembali');
        $this->assertDatabaseHas('leave_permits', [
            'status' => 'returned',
            'returned_at' => now()->toDateTimeString(),
            'return_by' => auth()->id(),
            'return_station_id' => $this->gate,
        ]);
        $this->assertDatabaseHas('scan_logs', ['context' => 'gate_in', 'result' => 'accepted', 'decided_at' => now()->toDateTimeString()]);
        $this->get(route('permits.outside'))->assertOk()->assertDontSee('Budi');
        $gate->call('scan', '00001234')->assertSet('result', 'duplicate');
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'returned')->count());
    }

    public function test_guard_cannot_issue_or_manage_data_and_no_permit_is_logged(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'guard']));
        $this->get(route('permits.create'))->assertForbidden();
        $this->get(route('permits.history'))->assertForbidden();
        $this->post(route('master.save', 'dorms'), ['name' => 'Asrama baru'])->assertForbidden();
        $result = app(PermitDesk::class)->scan('gate', $this->gate, '00001234');
        $this->assertSame('no_permit', $result['result']);
        $this->assertDatabaseHas('scan_logs', ['id' => $result['id'], 'result' => 'no_permit']);
    }

    public function test_active_permit_blocks_another_and_can_be_cancelled_or_expired(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'permission_admin']));
        $desk = app(PermitDesk::class);
        $due = now('Asia/Jakarta')->toDateString();
        $scan = $desk->scan('permission', $this->permission, '00001234');
        $desk->issue($scan['id'], 1, $due, '');
        $this->travel(6)->seconds();
        $this->assertSame('active_permit', $desk->scan('permission', $this->permission, '00001234')['result']);
        $desk->close(DB::table('leave_permits')->value('id'), 'Berubah rencana', true);
        $this->assertDatabaseHas('leave_permits', ['status' => 'cancelled']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cancelled']);
        $this->travel(6)->seconds();
        $scan = $desk->scan('permission', $this->permission, '00001234');
        $desk->issue($scan['id'], 1, $due, '');
        $this->travel(1)->days();
        $desk->refreshStatuses();
        $this->assertDatabaseHas('leave_permits', ['status' => 'expired']);
    }

    public function test_student_only_sees_their_own_permits(): void
    {
        $desk = app(PermitDesk::class);
        $due = now('Asia/Jakarta')->toDateString();
        $this->actingAs(User::factory()->create(['role' => 'permission_admin']));
        $desk->issue($desk->scan('permission', $this->permission, '00001234')['id'], 1, $due, '');

        $other = DB::table('members')->insertGetId([
            'name' => 'Siswa lain',
            'member_code' => '124',
            'dorm_id' => DB::table('members')->where('id', $this->member)->value('dorm_id'),
        ]);
        DB::table('cards')->insert(['member_id' => $other, 'uid' => '00001235']);
        $desk->issue($desk->scan('permission', $this->permission, '00001235')['id'], 2, $due, '');

        $this->actingAs(User::factory()->create(['role' => 'member', 'member_id' => $this->member]));
        $this->get(route('permits.mine', ['member_id' => $other]))
            ->assertOk()->assertSee('Budi')->assertDontSee('Siswa lain');
        $this->get(route('members.photo', $other))->assertForbidden();
    }

    public function test_super_admin_can_manage_students_and_dorms(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->artisan('permissions:admin', ['email' => $user->email, '--super' => true])->assertSuccessful();
        $this->artisan('permissions:admin', ['email' => $user->email])->assertSuccessful();
        $user->refresh();
        $this->assertSame('super_admin', $user->role);

        $this->actingAs($user);
        $this->get(route('dashboard'))->assertOk()->assertSee('Super Admin')->assertSee('Status gerbang');
        $this->post(route('master.save', 'dorms'), ['name' => 'Asrama Rinjani'])->assertRedirect(route('master.index', 'dorms'))->assertSessionHasNoErrors();
        $dorm = DB::table('dorms')->where('name', 'Asrama Rinjani')->value('id');
        $this->post(route('master.save', 'members'), [
            'name' => 'Siswa Rinjani', 'member_code' => '987', 'dorm_id' => $dorm, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('members', ['member_code' => '987', 'dorm_id' => $dorm]);
        $this->get(route('master.index', ['users', 'edit' => $user->id]))->assertOk()->assertSee('Super Admin');
    }

    public function test_regular_admin_cannot_create_or_edit_a_super_admin(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('master.index', 'users'))->assertOk()->assertDontSee($superAdmin->email);
        $this->post(route('master.save', ['users', $superAdmin->id]), [
            'name' => 'Changed', 'email' => $superAdmin->email, 'role' => 'admin',
        ])->assertNotFound();
        $this->post(route('master.save', 'users'), [
            'name' => 'New Admin', 'email' => 'new@example.test', 'role' => 'super_admin',
            'password' => 'Local-example-1234', 'password_confirmation' => 'Local-example-1234',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }

    public function test_admin_forms_preserve_search_and_keep_validation_feedback(): void
    {
        $user = User::factory()->create(['role' => 'super_admin', 'email' => 'superadmin@example.test']);
        $this->actingAs($user);

        $list = route('master.index', ['users', 'q' => $user->email]);
        $form = route('master.index', ['users', 'q' => $user->email, 'create' => 1]);
        $this->get($list)->assertOk()->assertSee('1 hasil pencarian');
        $this->get($form)->assertOk()->assertSee('Tambah pengguna');
        $this->from($form)->post(route('master.save', ['users', 'q' => $user->email]), [
            'name' => 'Akun uji', 'email' => 'invalid', 'role' => 'guard',
        ])->assertRedirect($form)->assertSessionHasErrors('email');

        $dorms = route('master.index', ['dorms', 'q' => 'Merapi']);
        $this->post(route('master.save', ['dorms', 'q' => 'Merapi']), [
            'name' => 'Merapi Barat',
        ])->assertRedirect($dorms)->assertSessionHasNoErrors();
        $this->get($dorms)->assertOk()->assertSee('Merapi Barat');
    }

    public function test_admin_can_register_student_card_via_scan_flow(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $list = route('master.index', 'cards');
        $scan = route('master.index', ['cards', 'scan' => 1]);

        $this->get($list)->assertOk()->assertSee('Scan Kartu');
        $this->get($scan)->assertOk()->assertSee('Tempelkan kartu')->assertSee('Nama siswa');

        $this->from($scan)->post(route('master.save', 'cards'), [
            'uid' => '0000abcd', 'member_id' => $this->member, 'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect($list);
        $this->assertDatabaseHas('cards', ['uid' => '0000ABCD', 'member_id' => $this->member, 'status' => 'active']);

        $this->from($scan)->post(route('master.save', 'cards'), [
            'uid' => '00001234', 'member_id' => $this->member, 'status' => 'active',
        ])->assertRedirect($scan)->assertSessionHasErrors('uid');
    }

    public function test_admin_can_manage_master_data_and_public_registration_is_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('master.index', 'members'))->assertOk()->assertSee('Budi');
        $this->post(route('master.save', 'cards'), [
            'uid' => ' 00ab ', 'member_id' => $this->member, 'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect(route('master.index', 'cards'));
        $this->assertDatabaseHas('cards', ['uid' => '00AB']);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'cards', 'action' => 'created']);
    }

    public function test_admin_can_remove_unused_master_data_but_cannot_remove_referenced_data(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $unused = DB::table('dorms')->insertGetId(['name' => 'Asrama kosong']);
        $used = DB::table('members')->where('id', $this->member)->value('dorm_id');
        $list = route('master.index', ['dorms', 'q' => 'Asrama']);

        $this->get($list)->assertOk()->assertSee('Hapus Asrama kosong');
        $this->delete(route('master.remove', ['dorms', $unused, 'q' => 'Asrama']))
            ->assertRedirect($list)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('dorms', ['id' => $unused]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'dorms', 'auditable_id' => $unused, 'action' => 'deleted']);

        $this->from($list)->delete(route('master.remove', ['dorms', $used]))
            ->assertRedirect($list)->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('dorms', ['id' => $used]);
    }

    public function test_delete_actions_protect_the_signed_in_account_super_admin_and_audit_log(): void
    {
        $user = User::factory()->create(['role' => 'super_admin']);
        $other = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);

        $this->delete(route('master.remove', ['users', $other->id]))->assertForbidden();
        $this->delete(route('master.remove', ['audit_logs', 1]))->assertForbidden();
        $this->actingAs($admin)->delete(route('master.remove', ['users', $admin->id]))->assertForbidden();
        $this->assertModelExists($other);
        $this->assertModelExists($admin);
    }

    public function test_student_removal_from_the_table_archives_instead_of_deleting(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('master.index', 'members'))->assertOk()->assertSee('Arsipkan Budi');
        $this->delete(route('master.remove', ['members', $this->member]))
            ->assertRedirect(route('master.index', 'members'));
        $this->assertNotNull(DB::table('members')->where('id', $this->member)->value('deleted_at'));
    }

    public function test_admin_can_manage_teacher_master_data(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $list = route('master.index', 'teachers');
        $data = ['name' => 'Guru Uji', 'employee_code' => 'G-001', 'email' => 'guru@example.test', 'is_active' => 1];

        $this->get($list)->assertOk()->assertSee('Tambah guru');
        $this->post(route('master.save', 'teachers'), $data)->assertRedirect($list)->assertSessionHasNoErrors();
        $id = DB::table('teachers')->where('employee_code', 'G-001')->value('id');
        $this->get(route('master.index', ['teachers', 'q' => 'G-001']))->assertOk()->assertSee('Guru Uji');
        $this->post(route('master.save', ['teachers', $id]), [...$data, 'is_active' => 0])
            ->assertRedirect($list)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teachers', ['id' => $id, 'is_active' => false]);
        $this->delete(route('master.remove', ['teachers', $id]))->assertRedirect($list);
        $this->assertDatabaseMissing('teachers', ['id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'teachers', 'auditable_id' => $id, 'action' => 'deleted']);
        $this->actingAs(User::factory()->create(['role' => 'guard']))->get($list)->assertForbidden();
    }

    public function test_teacher_card_alternates_exit_and_entry_without_a_student_permit(): void
    {
        config(['permissions.cooldown' => 5]);
        $teacher = DB::table('teachers')->insertGetId(['name' => 'Guru Tap']);
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $data = ['uid' => '00005678', 'teacher_id' => $teacher, 'status' => 'active'];

        $this->post(route('master.save', 'cards'), [...$data, 'member_id' => $this->member])
            ->assertSessionHasErrors('member_id');
        $this->post(route('master.save', 'cards'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cards', ['uid' => '00005678', 'teacher_id' => $teacher, 'member_id' => null]);

        $this->actingAs(User::factory()->create(['role' => 'permission_admin']));
        Livewire::test('pages::permits.scan')->set('stationId', $this->permission)
            ->call('scan', '00005678')->assertSet('result', 'teacher_gate_only');

        $this->actingAs(User::factory()->create(['role' => 'guard']));
        $gate = Livewire::test('pages::permits.scan', ['desk' => 'gate'])->set('stationId', $this->gate);
        $gate->call('scan', '00005678')->assertSet('result', 'teacher_out')->assertSee('Guru Tap')->assertSee('Keluar tercatat');
        $gate->call('scan', '00005678')->assertSet('result', 'duplicate');
        $this->travel(6)->seconds();
        $gate->call('scan', '00005678')->assertSet('result', 'teacher_in')->assertSee('Masuk tercatat');

        $this->assertDatabaseHas('scan_logs', ['teacher_id' => $teacher, 'context' => 'teacher_gate', 'result' => 'teacher_out', 'station_id' => $this->gate]);
        $this->assertDatabaseHas('scan_logs', ['teacher_id' => $teacher, 'context' => 'teacher_gate', 'result' => 'teacher_in']);
        $this->assertDatabaseCount('leave_permits', 0);
    }
}
