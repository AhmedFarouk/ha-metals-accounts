<?php
declare(strict_types=1);
namespace App\Core;

use PDOException;
use Throwable;

/** Only safe, categorical information is exposed to HTTP clients. */
final class DeploymentDiagnostics {
    public static function classify(Throwable $error, string $phase): array {
        $state = $error instanceof PDOException ? (string)$error->getCode() : '';
        $vendor = $error instanceof PDOException ? (int)($error->errorInfo[1] ?? 0) : 0;
        $message = $error->getMessage();

        if ($message === 'ELBIADY_PDO_MYSQL_MISSING' ||
            ($error instanceof PDOException && stripos($message, 'could not find driver') !== false)) {
            return ['code'=>'ACC-DB-DRIVER','title'=>'امتداد MySQL غير مفعّل',
                'hint'=>'قم بتفعيل pdo_mysql من Select PHP Version أو PHP Extensions في لوحة الاستضافة.'];
        }
        if ($message === 'ELBIADY_DB_CONFIG_MISSING') {
            return ['code'=>'ACC-DB-CONFIG','title'=>'إعدادات الاتصال غير مكتملة',
                'hint'=>'تأكد من وجود ملف .env داخل المجلد acc ومن صحة أسماء متغيرات DB_HOST وDB_NAME وDB_USER وDB_PASS.'];
        }
        if ($vendor === 1045 || $state === '28000') {
            return ['code'=>'ACC-DB-AUTH','title'=>'رفض قاعدة البيانات لبيانات الدخول',
                'hint'=>'تأكد من كلمة مرور مستخدم MySQL، ثم من ربط المستخدم بقاعدة البيانات من cPanel.'];
        }
        if ($vendor === 1049) {
            return ['code'=>'ACC-DB-NAME','title'=>'قاعدة البيانات غير موجودة',
                'hint'=>'أنشئ قاعدة البيانات بالاسم المحدد في .env من cPanel → MySQL Databases.'];
        }
        if (in_array($vendor, [1044,1142,1143,1227,1370], true) || $state === '42000' && $vendor === 0 && str_starts_with($phase,'schema')) {
            return ['code'=>'ACC-DB-GRANTS','title'=>'صلاحيات قاعدة البيانات غير كافية',
                'hint'=>'اربط مستخدم MySQL بقاعدة البيانات، وامنحه ALL PRIVILEGES بما فيها ALTER أثناء ترقية ترميز الجداول، ثم راجع صلاحيات التشغيل.'];
        }
        if ($vendor === 1366 && in_array($phase, ['admin_user','excel_import'],true)) {
            return ['code'=>'ACC-DB-CHARSET','title'=>'مشكلة في ترميز البيانات العربية',
                'hint'=>'تأكد من اكتمال ترقية الجداول إلى utf8mb4. استخدم إصدار 1.3.0 أو أحدث؛ ولا تحذف بيانات الحسابات.'];
        }
        if (str_starts_with($phase, 'charset_')) {
            return ['code'=>'ACC-DB-CHARSET','title'=>'تعذر إصلاح ترميز جداول قاعدة البيانات',
                'hint'=>'تأكد من امتلاك مستخدم MySQL صلاحية ALTER وSELECT، ثم راجع سجل أخطاء PHP. لن يتم إسقاط الجداول أو حذف السجلات.'];
        }
        if (in_array($vendor, [2002,2003,2005,2006,2013,1040,1203], true)) {
            return ['code'=>'ACC-DB-CONNECT','title'=>'تعذر الوصول إلى خادم MySQL',
                'hint'=>'راجع DB_HOST وDB_PORT، وأن خدمة MySQL تعمل. بعض الاستضافات تستخدم Socket مختلفًا.'];
        }
        if (str_starts_with($phase, 'schema')) {
            return ['code'=>'ACC-SCHEMA','title'=>'تعذر إنشاء جداول النظام',
                'hint'=>'افحص إصدار MySQL/MariaDB وتعارض أي جداول قديمة، وتأكد من صلاحيات CREATE وINDEX وREFERENCES.'];
        }
        if ($phase === 'excel_import') {
            return ['code'=>'ACC-IMPORT','title'=>'تعذر استيراد حسابات Excel',
                'hint'=>'راجع سجل أخطاء PHP والقيود الموجودة في الجداول. لن يتم حذف السجلات السابقة أو استبدالها تلقائيًا.'];
        }
        if ($phase === 'lock') {
            return ['code'=>'ACC-DB-LOCK','title'=>'تعذر بدء التهيئة المتزامنة',
                'hint'=>'قد توجد محاولة تثبيت أخرى جارية. أعد تحميل الصفحة بعد قليل.'];
        }
        if ($phase === 'admin_user') {
            return ['code'=>'ACC-ADMIN','title'=>'تعذر تجهيز حساب المدير',
                'hint'=>'راجع سجل أخطاء PHP وتأكد من اكتمال جداول النظام وصحة إعدادات مدير النظام.'];
        }
        if ($phase === 'configuration') {
            return ['code'=>'ACC-DB-CONFIG','title'=>'إعدادات التهيئة غير مكتملة',
                'hint'=>'تأكد من وجود ملف .env وإعداداته داخل المجلد acc.'];
        }
        return ['code'=>'ACC-INSTALL','title'=>'تعذر إكمال تهيئة قاعدة البيانات',
            'hint'=>'راجع سجل أخطاء PHP في cPanel باستخدام رمز التشخيص أدناه.'];
    }

    public static function report(Throwable $error, string $phase): void {
        $diagnosis = self::classify($error, $phase);
        $reference = strtoupper(bin2hex(random_bytes(4)));
        $state = $error instanceof PDOException ? (string)$error->getCode() : '-';
        $vendor = $error instanceof PDOException ? (int)($error->errorInfo[1] ?? 0) : 0;
        // Do not log raw exception messages: they can include database names, SQL data, or server details.
        error_log(sprintf('[ELBIADY ACC][%s] code=%s phase=%s sqlstate=%s mysql_errno=%d exception=%s at=%s:%d',
            $reference, $diagnosis['code'], preg_replace('/[^a-zA-Z0-9_\-]/','',$phase),
            preg_replace('/[^a-zA-Z0-9]/','',$state),$vendor,get_class($error),
            basename($error->getFile()),$error->getLine()));
        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        header('Retry-After: 120');
        $h = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<meta name="robots" content="noindex,nofollow">'
            .'<title>تهيئة النظام | ELBIADY</title>'
            .'<style>*{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#192334;font-family:system-ui,Tahoma,sans-serif;min-height:100vh;display:grid;place-items:center;padding:16px}.panel{background:#fff;max-width:650px;width:100%;padding:clamp(20px,5vw,38px);border:1px solid #e5eaf1;border-radius:18px;box-shadow:0 8px 32px #14213d0c}h1{margin:0 0 12px;font-size:clamp(21px,4vw,28px)}p{line-height:1.9}.muted{color:#516074}.diagnostic{border:1px solid #dfe5ec;padding:14px;border-radius:12px;background:#f9fafc;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}code{font-size:14px;direction:ltr;unicode-bidi:isolate;font-weight:700}.help{background:#f1f5fa;border-radius:12px;padding:15px;margin-top:18px}.small{font-size:13px}</style></head>'
            .'<body><main class="panel"><h1>'.$h($diagnosis['title']).'</h1>'
            .'<p class="muted">تم إيقاف التهيئة لحماية بيانات الحسابات. لم تُعرض تفاصيل الاتصال أو كلمة المرور.</p>'
            .'<div class="diagnostic"><span>كود المشكلة: <code>'.$h($diagnosis['code']).'</code></span><span>مرجع السجل: <code>'.$h($reference).'</code></span></div>'
            .'<div class="help"><strong>الإجراء المطلوب</strong><p>'.$h($diagnosis['hint']).'</p></div>'
            .'<p class="muted small">يمكن مراجعة Error Log في cPanel والبحث عن مرجع السجل. بعد إصلاح السبب، أعد تحميل الصفحة لإكمال التهيئة تلقائيًا دون حذف البيانات.</p>'
            .'</main></body></html>';
    }
}
