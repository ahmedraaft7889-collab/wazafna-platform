<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // مفيش اختبار يكلم الإنترنت بجد
        Http::preventStrayRequests();
    }

    /** المتصفح الحقيقي بيملا _h بالـ JavaScript (SpamGuard)، فالاختبارات بتبعته تلقائي إلا لو الاختبار حدد قيمته */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if (strtoupper($method) === 'POST' && ! array_key_exists('_h', $parameters)) {
            $parameters['_h'] = \App\Support\SpamGuard::token();
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
