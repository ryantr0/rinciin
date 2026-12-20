<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\AppSetting;
use App\Models\BusinessProfile;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\Mayar\MayarPaymentChannels;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MayarAdditionalChannelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RinciinCoreSeeder::class);
        $this->configureMayarGateway();
    }

    private function configureMayarGateway(): void
    {
        config([
            'services.qris.default_gateway' => 'mayar',
            'services.qris.mayar.api_key' => 'test_mayar_jwt_key',
            'services.qris.mayar.merchant_slug' => 'rinciin',
            'services.qris.mayar.base_url' => 'https://api.mayar.id/hl/v1',
            'services.qris.mayar.v2_base_url' => 'https://api.mayar.id/hl/v2',
        ]);
        AppSetting::setValue('active_qris_gateway', 'mayar');
    }

    private function createFreeUser(string $wa, string $name = 'Pemilik Test'): User
    {
        $user = User::query()->create([
            'whatsapp_number' => $wa,
            'full_name_optional' => $name,
            'plan_status' => 'free',
        ]);

        BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Kedai '.$name,
            'is_default' => true,
        ]);

        return $user;
    }

    public function test_paywall_displays_all_12_channels_and_logos_without_bold_or_placeholders(): void
    {
        $user = $this->createFreeUser('6281299880001', 'Paywall Lengkap');

        $expectedCodes = [
            'qris',
            'ewallet/gopay',
            'ewallet/dana',
            'ewallet/shopeepay',
            'ewallet/ovo',
            'va/mandiri',
            'va/bni',
            'va/bsi',
            'va/bri',
            'retail/alfamart',
            'retail/indomaret',
            'retail/bri',
        ];
        $this->assertSame($expectedCodes, MayarPaymentChannels::activeCodes());

        $response = $this->actingAs($user)->get('/app/langganan');
        $response->assertOk();

        foreach ([
            'QRIS', 'GoPay', 'DANA', 'ShopeePay', 'OVO',
            'Mandiri', 'BNI', 'BSI', 'BRI',
            'Alfamart', 'Indomaret', 'BRILink',
        ] as $label) {
            $response->assertSee($label);
        }

        foreach ([
            '/images/platforms/qris_logo.png',
            '/images/banks/gopay.png',
            '/images/banks/dana.png',
            '/images/banks/shopeepay.png',
            '/images/banks/ovo.png',
            '/images/banks/mandiri.png',
            '/images/banks/bni.png',
            '/images/banks/bsi.png',
            '/images/banks/bri.png',
            '/images/banks/alfamart.png',
            '/images/banks/indomaret.png',
            '/images/banks/brilink.svg',
        ] as $logoPath) {
            $response->assertSee($logoPath, false);
        }

        $html = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/\bfont-(bold|extrabold|semibold)\b/', $html);
        $this->assertStringNotContainsString('placeholder="', $html);

        // Parameter ?channel= disanitasi ke katalog aktif (Js::from/json_encode men-escape "/" menjadi "\/")
        $this->actingAs($user)->get('/app/langganan?channel=va/bsi')
            ->assertOk()
            ->assertSee("selectedChannel: 'va\\/bsi'", false);

        $this->actingAs($user)->get('/app/langganan?channel=outlet/unknown')
            ->assertOk()
            ->assertSee("selectedChannel: 'qris'", false);
    }

    public function test_mayar_v2_native_bsi_va_checkout(): void
    {
        Http::fake([
            'https://api.mayar.id/hl/v2/invoices/create' => Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'inv-bsi-001',
                    'transactionId' => 'trx-bsi-001',
                    'link' => 'https://vexahostcloud.myr.id/invoices/bsi001',
                    'paymentDetail' => [
                        'id' => 'pm-bsi-001',
                        'type' => 'VIRTUAL_ACCOUNT',
                        'status' => 'ACTIVE',
                        'virtual_account' => [
                            'channel_code' => 'BSI',
                            'channel_properties' => [
                                'virtual_account_number' => '9001122334455667',
                                'customer_name' => 'Pemilik BSI',
                            ],
                        ],
                    ],
                ],
            ], 200),
            'https://api.mayar.id/hl/v2/transactions/trx-bsi-001' => Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => ['id' => 'trx-bsi-001', 'status' => 'created'],
            ], 200),
        ]);

        $user = $this->createFreeUser('6281299880002', 'BSI Native');
        $this->actingAs($user)->post('/app/langganan/qris', [
            'payment_method' => 'va/bsi',
        ])->assertRedirect();

        $sub = Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame('va/bsi', $sub->payment_method);
        $this->assertSame('https://rinciin.myr.id/invoices/bsi001', $sub->qris_payload);

        $page = $this->actingAs($user)->get("/app/langganan/qris/{$sub->id}");
        $page->assertOk()
            ->assertSee('9001122334455667')
            ->assertSee('Salin VA')
            ->assertSee('/images/banks/bsi.png', false)
            ->assertDontSee('Lanjutkan Pembayaran BSI');

        Http::assertSent(fn ($req) => str_contains($req->url(), '/invoices/create') && ($req['paymentMethod'] ?? null) === 'va/bsi');
    }

    public function test_mayar_v2_native_dana_deduplicates_identical_web_and_mobile_urls(): void
    {
        $sharedDanaUrl = 'https://link.dana.id/m/checkout-unique-999';

        Http::fake([
            'https://api.mayar.id/hl/v2/invoices/create' => Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'inv-dana-001',
                    'transactionId' => 'trx-dana-001',
                    'link' => 'https://vexahostcloud.myr.id/invoices/dana001',
                    'paymentDetail' => [
                        'id' => 'pm-dana-001',
                        'type' => 'EWALLET',
                        'status' => 'REQUIRES_ACTION',
                        'ewallet' => [
                            'channel_code' => 'DANA',
                        ],
                        'actions' => [
                            [
                                'action' => 'AUTH',
                                'url_type' => 'WEB',
                                'url' => $sharedDanaUrl,
                            ],
                            [
                                'action' => 'AUTH',
                                'url_type' => 'MOBILE',
                                'url' => $sharedDanaUrl,
                            ],
                        ],
                    ],
                ],
            ], 200),
            'https://api.mayar.id/hl/v2/transactions/trx-dana-001' => Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => ['id' => 'trx-dana-001', 'status' => 'created'],
            ], 200),
        ]);

        $user = $this->createFreeUser('6281299880003', 'DANA Native');
        $this->actingAs($user)->post('/app/langganan/qris', [
            'payment_method' => 'ewallet/dana',
        ])->assertRedirect();

        $sub = Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $page = $this->actingAs($user)->get("/app/langganan/qris/{$sub->id}");
        $page->assertOk()
            ->assertSee($sharedDanaUrl, false)
            ->assertSee('Buka Aplikasi DANA')
            ->assertSee('/images/banks/dana.png', false);

        $this->assertSame(1, substr_count($page->getContent(), $sharedDanaUrl));
    }

    public function test_mayar_v2_native_gopay_and_shopeepay_checkout(): void
    {
        Http::fake(function (\Illuminate\Http\Client\Request $request) {
            $url = $request->url();

            if (str_contains($url, '/invoices/create')) {
                $method = $request['paymentMethod'] ?? '';

                if ($method === 'ewallet/gopay') {
                    return Http::response([
                        'statusCode' => 200,
                        'messages' => 'success',
                        'data' => [
                            'id' => 'inv-gopay-001',
                            'transactionId' => 'trx-gopay-001',
                            'link' => 'https://vexahostcloud.myr.id/invoices/gopay001',
                            'paymentDetail' => [
                                'id' => 'pm-gopay-001',
                                'type' => 'EWALLET',
                                'status' => 'REQUIRES_ACTION',
                                'ewallet' => ['channel_code' => 'GOPAY'],
                                'actions' => [
                                    [
                                        'action' => 'AUTH',
                                        'url_type' => 'DEEPLINK',
                                        'url' => 'gojek://gopay/merchanttransfer?id=gp-123',
                                    ],
                                ],
                            ],
                        ],
                    ], 200);
                }

                if ($method === 'ewallet/shopeepay') {
                    return Http::response([
                        'statusCode' => 200,
                        'messages' => 'success',
                        'data' => [
                            'id' => 'inv-sp-001',
                            'transactionId' => 'trx-sp-001',
                            'link' => 'https://vexahostcloud.myr.id/invoices/sp001',
                            'paymentDetail' => [
                                'id' => 'pm-sp-001',
                                'type' => 'EWALLET',
                                'status' => 'REQUIRES_ACTION',
                                'ewallet' => ['channel_code' => 'SHOPEEPAY'],
                                'actions' => [
                                    [
                                        'action' => 'PRESENT_TO_CUSTOMER',
                                        'url_type' => 'PAYLOAD',
                                        'qr_code' => '00020101021226590016ID.CO.SHOPEE.WWW',
                                    ],
                                    [
                                        'action' => 'AUTH',
                                        'url_type' => 'DEEPLINK',
                                        'url' => 'shopeeid://pay?token=sp-777',
                                    ],
                                ],
                            ],
                        ],
                    ], 200);
                }
            }

            if (str_contains($url, '/transactions/trx-gopay-001')) {
                return Http::response([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => ['id' => 'trx-gopay-001', 'status' => 'created'],
                ], 200);
            }

            if (str_contains($url, '/transactions/trx-sp-001')) {
                return Http::response([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => ['id' => 'trx-sp-001', 'status' => 'created'],
                ], 200);
            }

            return Http::response(['statusCode' => 404, 'messages' => 'not found'], 404);
        });

        $gopayUser = $this->createFreeUser('6281299880004', 'GoPay Native');
        $this->actingAs($gopayUser)->post('/app/langganan/qris', [
            'payment_method' => 'ewallet/gopay',
        ])->assertRedirect();

        $gopaySub = Subscription::query()->where('user_id', $gopayUser->id)->latest('id')->firstOrFail();
        $this->actingAs($gopayUser)->get("/app/langganan/qris/{$gopaySub->id}")
            ->assertOk()
            ->assertSee('Buka Aplikasi GoPay')
            ->assertSee('gojek://gopay/merchanttransfer?id=gp-123', false)
            ->assertSee('/images/banks/gopay.png', false);

        $spUser = $this->createFreeUser('6281299880005', 'ShopeePay Native');
        $this->actingAs($spUser)->post('/app/langganan/qris', [
            'payment_method' => 'ewallet/shopeepay',
        ])->assertRedirect();

        $spSub = Subscription::query()->where('user_id', $spUser->id)->latest('id')->firstOrFail();
        $this->actingAs($spUser)->get("/app/langganan/qris/{$spSub->id}")
            ->assertOk()
            ->assertSee('qris-canvas', false)
            ->assertSee('Buka Aplikasi ShopeePay')
            ->assertSee('shopeeid://pay?token=sp-777', false)
            ->assertSee('/images/banks/shopeepay.png', false);
    }

    public function test_mayar_v2_ovo_and_retail_upstream_validation_error_falls_back_gracefully_to_hosted_rinciin_link(): void
    {
        $cases = [
            'ewallet/ovo' => [
                'idx' => 0,
                'method' => 'ewallet/ovo',
                'label' => 'OVO',
                'logo' => '/images/banks/ovo.png',
                'slug' => 'ovo999',
                'errorCode' => 'API_VALIDATION_ERROR',
                'errorMsg' => 'channel_properties.account_mobile_number is mandatory',
                'wa' => '6281299880006',
            ],
            'retail/alfamart' => [
                'idx' => 1,
                'method' => 'retail/alfamart',
                'label' => 'Alfamart',
                'logo' => '/images/banks/alfamart.png',
                'slug' => 'alfa999',
                'errorCode' => 'API_VALIDATION_ERROR',
                'errorMsg' => "field 'payment_method.over_the_counter' is required",
                'wa' => '6281299880007',
            ],
            'retail/indomaret' => [
                'idx' => 2,
                'method' => 'retail/indomaret',
                'label' => 'Indomaret',
                'logo' => '/images/banks/indomaret.png',
                'slug' => 'indo999',
                'errorCode' => 'API_VALIDATION_ERROR',
                'errorMsg' => "field 'payment_method.over_the_counter' is required",
                'wa' => '6281299880008',
            ],
            'retail/bri' => [
                'idx' => 3,
                'method' => 'retail/bri',
                'label' => 'BRILink',
                'logo' => '/images/banks/brilink.svg',
                'slug' => 'brilink999',
                'errorCode' => 'API_VALIDATION_ERROR',
                'errorMsg' => "field 'payment_method.over_the_counter' is required",
                'wa' => '6281299880009',
            ],
        ];

        Http::fake(function (\Illuminate\Http\Client\Request $request) use ($cases) {
            $url = $request->url();

            if (str_contains($url, '/invoices/create')) {
                $method = $request['paymentMethod'] ?? '';
                if (! isset($cases[$method])) {
                    return Http::response(['statusCode' => 400, 'messages' => 'invalid method'], 400);
                }
                $case = $cases[$method];
                $invId = "inv-fallback-{$case['idx']}";
                $trxId = "trx-fallback-{$case['idx']}";

                return Http::response([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => [
                        'id' => $invId,
                        'transactionId' => $trxId,
                        'link' => "https://vexahostcloud.myr.id/invoices/{$case['slug']}",
                        'paymentDetail' => [
                            'error_code' => $case['errorCode'],
                            'message' => $case['errorMsg'],
                        ],
                    ],
                ], 200);
            }

            if (preg_match('#/transactions/(trx-fallback-\d+)#', $url, $matches)) {
                return Http::response([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => ['id' => $matches[1], 'status' => 'created'],
                ], 200);
            }

            return Http::response(['statusCode' => 404, 'messages' => 'not found'], 404);
        });

        foreach ($cases as $case) {
            $user = $this->createFreeUser($case['wa'], 'Fallback '.$case['label']);
            $this->actingAs($user)->post('/app/langganan/qris', [
                'payment_method' => $case['method'],
            ])->assertRedirect();

            $sub = Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
            $this->assertSame(SubscriptionStatus::Pending, $sub->status);
            $this->assertSame($case['method'], $sub->payment_method);
            $this->assertSame("https://rinciin.myr.id/invoices/{$case['slug']}", $sub->qris_payload);
            $this->assertNull($sub->parsedPaymentDetail());

            $page = $this->actingAs($user)->get("/app/langganan/qris/{$sub->id}");
            $page->assertOk()
                ->assertSee("Lanjutkan Pembayaran {$case['label']}")
                ->assertSee("https://rinciin.myr.id/invoices/{$case['slug']}", false)
                ->assertDontSee('vexahostcloud.myr.id', false)
                ->assertSee($case['logo'], false);
        }
    }
}
