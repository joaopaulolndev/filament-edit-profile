<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Joaopaulolndev\FilamentEditProfile\Livewire\BrowserSessionsForm;

/**
 * The browser sessions list on the database session driver: each row of the
 * sessions table is described from the user agent stored with it, not from
 * the request that renders the list.
 */
describe('Browser sessions on the database session driver', function () {
    beforeEach(function () {
        config()->set('session.driver', 'database');

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Auth::setUser(new GenericUser(['id' => 1]));
        request()->setLaravelSession(app('session')->driver());
        request()->headers->set('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64; rv:143.0) Gecko/20100101 Firefox/143.0');
    });

    it('describes each session from its own user agent', function () {
        $userAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.0 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (iPad; CPU OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.0 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Linux; Android 15; SM-S938B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/28.0 Chrome/130.0.0.0 Mobile Safari/537.36',
        ];

        foreach ($userAgents as $i => $userAgent) {
            DB::table('sessions')->insert([
                'id' => $i === 0 ? request()->session()->getId() : "session-{$i}",
                'user_id' => 1,
                'ip_address' => '127.0.0.1',
                'user_agent' => $userAgent,
                'payload' => '',
                'last_activity' => now()->subMinutes($i)->getTimestamp(),
            ]);
        }

        $sessions = BrowserSessionsForm::getSessions();

        expect(array_column($sessions, 'device'))->toBe([
            ['browser' => 'Chrome', 'desktop' => true, 'mobile' => false, 'tablet' => false, 'platform' => 'Windows'],
            ['browser' => 'Safari', 'desktop' => false, 'mobile' => true, 'tablet' => false, 'platform' => 'iOS'],
            ['browser' => 'Safari', 'desktop' => false, 'mobile' => true, 'tablet' => true, 'platform' => 'iOS'],
            ['browser' => 'Samsung Internet', 'desktop' => false, 'mobile' => true, 'tablet' => false, 'platform' => 'AndroidOS'],
        ])->and(array_column($sessions, 'is_current_device'))->toBe([true, false, false, false]);
    });
});
