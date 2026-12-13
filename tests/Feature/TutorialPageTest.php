<?php

namespace Tests\Feature;

use App\Enums\PlanStatus;
use App\Models\BusinessProfile;
use App\Models\User;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TutorialPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RinciinCoreSeeder::class);
    }

    public function test_public_tutorial_page_landing_header_button_and_sitemap(): void
    {
        $landing = $this->get('/')->assertOk();
        $landing->assertSee(route('tutorial'), false)
            ->assertSee('Tutorial')
            ->assertSee('Login')
            ->assertDontSee('Pengelolaan Produk dan HPP');

        $publicTutorial = $this->get('/tutorial')->assertOk();
        $html = $publicTutorial->getContent();

        if (preg_match('/<title>(.*?)<\/title>/si', $html, $matches)) {
            $this->assertStringNotContainsString(' - ', $matches[1]);
        }

        $publicTutorial->assertSee('Tutorial Lengkap Rinciin')
            ->assertSee('Akses Website Rinciin')
            ->assertSee('Pengaturan Profil Usaha')
            ->assertSee('Pengelolaan Produk dan HPP')
            ->assertSee('Perhitungan Harga Jual Online')
            ->assertSee('Pencatatan Penjualan dan Refund')
            ->assertSee('Pengelolaan Arus Kas')
            ->assertSee('images/tutorial/image17.png', false)
            ->assertSee('images/tutorial/image7.jpg', false)
            ->assertSee('chat.whatsapp.com/J1Fqrc3JsdR7O1TzcUm1FV', false)
            ->assertSee('web.facebook.com/groups/1118736307859277', false)
            ->assertDontSee('Threads')
            ->assertDontSee('placeholder="', false)
            ->assertDontSee('fixed inset-0', false);

        for ($i = 1; $i <= 39; $i++) {
            $this->assertMatchesRegularExpression('/images\/tutorial\/image'.$i.'\.(png|jpg)/', $html);
        }

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/tutorial', false);
    }

    public function test_in_app_tutorial_page_and_header_sidebar_profile_buttons(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6281234567001',
            'full_name_optional' => 'Owner Yola Food',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $store = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Yola Food',
            'is_default' => true,
        ]);
        $user->update(['active_business_profile_id' => $store->id]);

        // Desktop/Mobile App Header & Sidebar include Tutorial button
        $calculator = $this->actingAs($user)->get(route('app.calculator.index'))->assertOk();
        $calculator->assertSee(route('app.tutorial'), false)
            ->assertSee('rinciin-header-tutorial', false)
            ->assertSee('Tutorial');

        // Profile / Setting page includes dedicated Tutorial card & button
        $profile = $this->actingAs($user)->get(route('app.profile.edit'))->assertOk();
        $profile->assertSee('Tutorial Pemakaian Rinciin')
            ->assertSee('Buka Tutorial')
            ->assertSee(route('app.tutorial'), false);

        // In-App Tutorial route renders cleanly with real doc screenshots and zero forbidden classes
        $appTutorial = $this->actingAs($user)->get(route('app.tutorial'))->assertOk();
        $appTutorial->assertSee('Tutorial Rinciin')
            ->assertSee('images/tutorial/image17.png', false)
            ->assertSee('images/tutorial/image38.jpg', false)
            ->assertSee(route('app.calculator.index'), false)
            ->assertSee(route('app.products.index'), false)
            ->assertSee(route('app.sales.index'), false)
            ->assertSee(route('app.cashflow.index'), false)
            ->assertSee(route('app.profile.edit'), false)
            ->assertDontSee('font-bold')
            ->assertDontSee('font-extrabold')
            ->assertDontSee('font-semibold')
            ->assertDontSee('placeholder="', false)
            ->assertDontSee('fixed inset-0', false)
            ->assertDontSee('Threads');
    }
}
