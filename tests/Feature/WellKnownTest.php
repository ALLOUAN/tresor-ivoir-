<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Android App Links : /.well-known/assetlinks.json déclare l'application qui peut ouvrir les liens du site. */
class WellKnownTest extends TestCase
{
    private const A = '51:18:FE:6A:B8:53:A8:4E:29:93:D6:C2:A8:2D:A5:97:17:F8:F1:C3:13:27:5A:75:8A:CE:6A:58:20:9F:42:D1';

    public function test_asset_links_list_the_app_and_valid_fingerprints(): void
    {
        config(['services.android.package' => 'ci.tresorsivoire.app', 'services.android.sha256_fingerprints' => strtolower(self::A).', pas-une-empreinte ,AB:CD']);

        $this->get('/.well-known/assetlinks.json')->assertOk()->assertHeader('Content-Type', 'application/json')
            ->assertExactJson([[
                'relation' => ['delegate_permission/common.handle_all_urls'],
                'target' => ['namespace' => 'android_app', 'package_name' => 'ci.tresorsivoire.app', 'sha256_cert_fingerprints' => [self::A]],
            ]]);

        config(['services.android.sha256_fingerprints' => '']);
        $this->get('/.well-known/assetlinks.json')->assertOk()->assertExactJson([]);
    }
}
