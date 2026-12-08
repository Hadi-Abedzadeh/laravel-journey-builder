<?php

namespace OpenJourney\LaravelJourneyBuilder\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenJourney\LaravelJourneyBuilder\Services\OnsiteMongoService;
use Throwable;

/**
 * Read-only diagnostics. The HTML endpoint must remain usable when a database is down.
 * Do not disclose raw database exceptions, connection URIs, hostnames or credentials.
 */
final class ReadinessController extends Controller
{
    public function index(Request $request)
    {
        $checks = [];
        try {
            $checks['runtime'] = $this->runtimeCheck();
            $checks['sqlsrv'] = $this->checkSql();
            $checks['mongodb'] = $this->checkMongo();
        } catch (Throwable $e) {
            $checks['diagnostics'] = $this->failure('Readiness', $e, 0);
        }

        $ok = count($checks) > 0 && !array_filter($checks, static fn ($row) => $row['status'] !== 'ok');
        if ($request->boolean('json')) {
            return response()->json(['ready' => $ok, 'checks' => $checks], $ok ? 200 : 503)
                ->header('Cache-Control', 'no-store, private');
        }

        // The dashboard page should always render a useful status, even on DB failure.
        try {
            return response()->view('journey-builder::readiness', compact('checks', 'ok'), 200)
                ->header('Cache-Control', 'no-store, private');
        } catch (Throwable $e) {
            $checks['render'] = $this->failure('نمایش صفحه', $e, 0);
            return response($this->fallbackHtml($checks), 200)
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('Cache-Control', 'no-store, private');
        }
    }

    /** Safe runtime details; never expose secrets, hostnames or raw connection URIs. */
    private function runtimeCheck(): array
    {
        return $this->result('ok', 'PHP / Laravel',
            'PHP ' . PHP_VERSION
            . '؛ pdo_sqlsrv: ' . (extension_loaded('pdo_sqlsrv') ? 'فعال' : 'غیرفعال')
            . '؛ mongodb: ' . (extension_loaded('mongodb') ? 'فعال' : 'غیرفعال')
            . '؛ MongoDB library: ' . (class_exists(\MongoDB\Client::class) ? 'نصب' : 'نصب نیست')
            . '؛ اتصال انتخاب‌شده: ' . (preg_match('/^[a-zA-Z0-9_-]{1,60}$/', (string) config('journey_builder.connection','')) ? config('journey_builder.connection') : '(نامعتبر)'),
            0);
    }

    private function checkSql(): array
    {
        $start = microtime(true);
        try {
            $connection = (string) config('journey_builder.connection', 'sqlsrv');
            if ($connection === '') {
                return $this->result('error', 'SQL Server', 'نام اتصال دیتابیس در تنظیمات پکیج خالی است.', $start);
            }
            $driver = config("database.connections.{$connection}.driver");
            if (!$driver) {
                return $this->result('error', 'SQL Server', 'اتصال انتخاب‌شده در config/database.php تعریف نشده است.', $start);
            }
            if ($driver === 'sqlsrv' && !extension_loaded('pdo_sqlsrv')) {
                return $this->result('error', 'SQL Server', 'افزونه PHP pdo_sqlsrv روی سرور نصب یا فعال نیست.', $start);
            }
            DB::connection($connection)->select('SELECT 1 AS health_check');
            return $this->result('ok', 'SQL Server', 'اتصال و اجرای کوئری آزمایشی موفق بود.', $start);
        } catch (Throwable $e) {
            return $this->failure('SQL Server', $e, $start);
        }
    }

    private function checkMongo(): array
    {
        $start = microtime(true);
        try {
            $uri = (string) config('journey_builder.onsite.mongo.uri', '');
            if ($uri === '') {
                return $this->result('not_configured', 'MongoDB', 'JOURNEY_BUILDER_MONGODB_URI در تنظیمات بارگذاری‌شده وجود ندارد.', $start);
            }
            if (!extension_loaded('mongodb')) {
                return $this->result('error', 'MongoDB', 'افزونه PHP mongodb نصب یا فعال نیست.', $start);
            }
            if (!class_exists(\MongoDB\Client::class)) {
                return $this->result('error', 'MongoDB', 'کتابخانه Composer با نام mongodb/mongodb نصب نشده است.', $start);
            }
            $db = app(OnsiteMongoService::class)->database();
            $db->command(['ping' => 1])->toArray();
            $collections = iterator_to_array($db->listCollectionNames(), false);
            $missing = array_values(array_diff(['onsites', 'users'], $collections));
            return $this->result(
                $missing ? 'warning' : 'ok',
                'MongoDB',
                $missing ? ('اتصال برقرار است؛ کالکشن‌های یافت‌نشده: ' . implode(', ', $missing)) : 'Ping موفق بود و کالکشن‌های موردنیاز وجود دارند.',
                $start
            );
        } catch (Throwable $e) {
            return $this->failure('MongoDB', $e, $start);
        }
    }

    private function result(string $status, string $label, string $detail, float $start): array
    {
        return [
            'status' => $status,
            'label' => $label,
            'detail' => $detail,
            'elapsed_ms' => $start > 0 ? (int) round((microtime(true) - $start) * 1000) : 0,
        ];
    }

    private function failure(string $label, Throwable $e, float $start): array
    {
        $id = bin2hex(random_bytes(5));
        // Never log raw exception messages: drivers can embed credentials and connection URIs.
        try {
            Log::warning('Journey Builder readiness check failed', [
                'diagnostic_id' => $id,
                'check' => $label,
                'exception_type' => get_class($e),
                'error_code' => (string) $e->getCode(),
            ]);
        } catch (Throwable $ignored) {
            // Logging failure must not mask the original diagnostic.
        }
        $message = strtolower($e->getMessage());
        $hint = 'اتصال یا اجرای بررسی ناموفق بود. تنظیمات اتصال، مجوز کاربر و شبکه سرور را بررسی کنید.';
        if (str_contains($message, 'could not find driver')) {
            $hint = 'درایور PDO موردنیاز PHP نصب یا فعال نیست.';
        } elseif (str_contains($message, 'login failed') || str_contains($message, 'authentication failed') || str_contains($message, 'authentication exception')) {
            $hint = 'احراز هویت دیتابیس ناموفق است؛ نام کاربری، رمز و authSource را بررسی کنید.';
        } elseif (str_contains($message, 'timeout') || str_contains($message, 'timed out') || str_contains($message, 'server selection') || str_contains($message, 'connection refused') || str_contains($message, 'network')) {
            $hint = 'ارتباط شبکه یا پورت دیتابیس برقرار نیست، یا زمان اتصال پایان یافته است.';
        } elseif (str_contains($message, 'permission') || str_contains($message, 'not authorized') || str_contains($message, 'access denied')) {
            $hint = 'کاربر دیتابیس مجوز لازم برای اجرای این بررسی را ندارد.';
        }
        return $this->result('error', $label, $hint . ' شناسه پیگیری: ' . $id, $start);
    }

    private function fallbackHtml(array $checks): string
    {
        $html = '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Journey Builder - Readiness</title>'
            . '<style>body{font-family:Tahoma,Arial,sans-serif;background:#f6f7fb;color:#202633;margin:32px auto;max-width:850px;padding:0 16px}article{background:#fff;border:1px solid #ddd;border-radius:12px;padding:18px;margin:12px 0}p{line-height:2}small{color:#667}</style></head><body><h1>وضعیت اتصال‌های Journey Builder</h1>'
            . '<p>نمایش اصلی صفحه با خطا مواجه شد؛ گزارش ایمن جایگزین نمایش داده می‌شود.</p>';
        foreach ($checks as $check) {
            $label = htmlspecialchars((string) $check['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $status = htmlspecialchars((string) $check['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $detail = htmlspecialchars((string) $check['detail'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html .= "<article><strong>{$label} — {$status}</strong><p>{$detail}</p></article>";
        }
        return $html . '</body></html>';
    }
}
