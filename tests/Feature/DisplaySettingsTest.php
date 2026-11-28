<?php

namespace Tests\Feature;

use App\Helpers\CurrencyHelper;
use App\Models\Admin;
use App\Models\Currency;
use App\Models\Language;
use App\Models\User;
use App\Services\Admin\CurrencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DisplaySettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Language::create([
            'code' => 'ar',
            'native_name' => 'العربية',
            'direction' => 'rtl',
            'is_active' => true,
            'is_default' => true,
            'order' => 1,
        ]);
        Language::create([
            'code' => 'en',
            'native_name' => 'English',
            'direction' => 'ltr',
            'is_active' => true,
            'is_default' => false,
            'order' => 2,
        ]);
        Language::create([
            'code' => 'fr',
            'native_name' => 'Français',
            'direction' => 'ltr',
            'is_active' => false,
            'is_default' => false,
            'order' => 3,
        ]);

        $this->createCurrency('USD');
        $this->createCurrency('SYP');
        $this->createCurrency('EUR', false);
    }

    public function test_dashboard_defaults_reach_the_website_and_keep_an_explicit_currency(): void
    {
        $arabic = Language::where('code', 'ar')->firstOrFail();
        $english = Language::where('code', 'en')->firstOrFail();
        $usd = Currency::where('code', 'USD')->firstOrFail();
        $syp = Currency::where('code', 'SYP')->firstOrFail();

        $this->getJson('/api/user/display-settings')
            ->assertOk()
            ->assertJsonPath('data.language.code', 'ar')
            ->assertJsonPath('data.currency.code', 'USD')
            ->assertJsonPath('message', 'تمت العملية بنجاح.');

        $this->actingAs($this->settingsAdmin(), 'admin')
            ->putJson('/api/admin/display-settings', [
                'language_id' => $english->id,
                'currency_id' => $syp->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.language_id', $english->id)
            ->assertJsonPath('data.currency_id', $syp->id)
            ->assertJsonPath('message', 'تم تحديث لغة العرض وعملة العرض الافتراضيتين.');

        $this->assertTrue($english->fresh()->is_default);
        $this->assertFalse($arabic->fresh()->is_default);
        $this->assertSame(1, Language::where('is_default', true)->count());
        $this->assertTrue($syp->fresh()->is_default);
        $this->assertSame(1, Currency::active()->default()->count());

        auth()->forgetGuards();

        $this->getJson('/api/user/display-settings')
            ->assertOk()
            ->assertJsonPath('data.language.code', 'en')
            ->assertJsonPath('data.language.direction', 'ltr')
            ->assertJsonPath('data.currency.code', 'SYP')
            ->assertJsonPath('message', 'Operation completed successfully.');

        $this->getJson('/api/user/display-settings', ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonPath('data.language.code', 'en')
            ->assertJsonPath('message', 'تمت العملية بنجاح.');

        $this->assertSame('SYP', CurrencyHelper::convertFromBase(10)['currency']);

        $user = User::factory()->create();
        $user->forceFill([
            'currency_id' => $usd->id,
            'currency_preference_source' => 'user',
        ])->save();
        $this->actingAs($user, 'user');
        $this->assertSame('USD', CurrencyHelper::convertFromBase(10)['currency']);
    }

    public function test_inactive_language_or_currency_cannot_become_the_display_default(): void
    {
        $french = Language::where('code', 'fr')->firstOrFail();
        $euro = Currency::where('code', 'EUR')->firstOrFail();
        $english = Language::where('code', 'en')->firstOrFail();
        $syp = Currency::where('code', 'SYP')->firstOrFail();

        $this->actingAs($this->settingsAdmin(), 'admin')
            ->putJson('/api/admin/display-settings', [
                'language_id' => $french->id,
                'currency_id' => $syp->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['language_id']);

        $this->actingAs($this->settingsAdmin(), 'admin')
            ->putJson('/api/admin/display-settings', [
                'language_id' => $english->id,
                'currency_id' => $euro->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['currency_id']);

        $this->assertTrue(Language::where('code', 'ar')->firstOrFail()->is_default);
        $this->assertTrue(Currency::where('code', 'USD')->firstOrFail()->is_default);
    }

    private function settingsAdmin(): Admin
    {
        $existing = Admin::where('email', 'display-settings@example.test')->first();
        if ($existing) {
            return $existing;
        }

        $admin = Admin::create([
            'name' => 'Settings admin',
            'email' => 'display-settings@example.test',
            'password' => 'password',
            'is_active' => true,
        ]);

        $admin->givePermissionTo([
            Permission::findOrCreate('systemsetting.view', 'admin'),
            Permission::findOrCreate('systemsetting.update', 'admin'),
        ]);

        return $admin;
    }

    private function createCurrency(string $code, bool $active = true): Currency
    {
        return app(CurrencyService::class)->store([
            'code' => $code,
            'name' => ['en' => $code, 'ar' => $code],
            'symbol' => $code,
            'exchange_rate' => $code === 'SYP' ? 13000 : 1,
            'is_active' => $active,
        ]);
    }
}
