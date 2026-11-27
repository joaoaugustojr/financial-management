<?php

use App\Models\Account;
use App\Models\Concerns\BelongsToAccount;
use App\Models\User;
use App\Support\Tenancy\CurrentAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TenantProbe extends Model
{
    use BelongsToAccount;

    protected $table = 'tenant_probes';

    protected $guarded = [];
}

beforeEach(function () {
    Schema::create('tenant_probes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('account_id')->constrained();
        $table->string('label');
        $table->timestamps();
    });

    $this->mine = User::factory()->create();
    $this->other = User::factory()->create();

    TenantProbe::withoutGlobalScopes()->insert([
        ['account_id' => $this->mine->account_id, 'label' => 'mine'],
        ['account_id' => $this->other->account_id, 'label' => 'theirs'],
    ]);
});

test('queries only see rows of the signed-in user account', function () {
    $this->actingAs($this->mine);

    expect(TenantProbe::pluck('label')->all())->toBe(['mine']);
});

test('a row of another account is not found by id', function () {
    $this->actingAs($this->mine);

    $theirs = TenantProbe::withoutGlobalScopes()->where('label', 'theirs')->value('id');

    expect(TenantProbe::find($theirs))->toBeNull();
});

test('new rows get the current account automatically', function () {
    $this->actingAs($this->mine);

    $probe = TenantProbe::create(['label' => 'new']);

    expect($probe->account_id)->toBe($this->mine->account_id);
});

test('without a current account nothing is visible and nothing can be created', function () {
    expect(TenantProbe::count())->toBe(0);

    expect(fn () => TenantProbe::create(['label' => 'orphan']))->toThrow(LogicException::class);
});

test('console code can set the current account explicitly', function () {
    $labels = app(CurrentAccount::class)->runAs($this->other->account_id, fn () => TenantProbe::pluck('label')->all());

    expect($labels)->toBe(['theirs']);
    expect(TenantProbe::count())->toBe(0);
});

test('deleting an account removes its users', function () {
    $account = Account::find($this->other->account_id);

    TenantProbe::withoutGlobalScopes()->where('account_id', $account->id)->delete();
    $account->delete();

    expect(User::find($this->other->id))->toBeNull();
});
