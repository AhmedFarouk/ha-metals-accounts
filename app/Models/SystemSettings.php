<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{DB,Util};
use InvalidArgumentException;
use RuntimeException;

/** One-row-like system profile in the existing settings key/value table; no destructive migration. */
final class SystemSettings {
    private const FIELDS = [
        'system_name_ar'=>['اسم النظام بالعربية',150],
        'system_name_en'=>['اسم النظام بالإنجليزية',150],
        'trade_name'=>['الاسم التجاري',150],
        'business_activity'=>['النشاط التجاري',150],
        'owner_name'=>['اسم المسؤول',150],
        'commercial_register'=>['رقم السجل التجاري',80],
        'tax_number'=>['الرقم الضريبي',80],
        'phone'=>['رقم الهاتف',60],
        'mobile'=>['الهاتف المحمول',60],
        'whatsapp'=>['واتساب',60],
        'email'=>['البريد الإلكتروني',190],
        'website'=>['الموقع الإلكتروني',220],
        'address'=>['عنوان المنشأة',240],
        'city'=>['المدينة',100],
        'governorate'=>['المحافظة',100],
        'country'=>['الدولة',100],
        'report_footer'=>['تذييل التقارير',240],
        'system_description'=>['وصف النظام',240]
    ];
    public const DEFAULTS = [
        'system_name_ar'=>'HA حسابات المعادن',
        'system_name_en'=>'HA Metals Accounts',
        'trade_name'=>'', 'business_activity'=>'', 'owner_name'=>'',
        'commercial_register'=>'','tax_number'=>'', 'phone'=>'', 'mobile'=>'',
        'whatsapp'=>'','email'=>'', 'website'=>'', 'address'=>'',
        'city'=>'','governorate'=>'','country'=>'مصر',
        'report_footer'=>'تم إصدار هذا التقرير إلكترونيًا من النظام.',
        'system_description'=>'إدارة حسابات الذهب والفضة والنقدية',
        'logo_filename'=>'',
    ];
    private static ?array $cache=null;
    public static function all():array {
        if(self::$cache!==null)return self::$cache;
        $values=self::DEFAULTS;
        $rows=DB::rows('SELECT setting_key,setting_value FROM settings WHERE setting_key LIKE ?', ['profile_%']);
        foreach($rows as $r){$key=substr((string)$r['setting_key'],8);if(array_key_exists($key,$values))$values[$key]=(string)$r['setting_value'];}
        return self::$cache=$values;
    }
    public static function resetCache():void {self::$cache=null;}
    public static function save(array $input):array {
        $clean=[];
        foreach(self::FIELDS as $key=>[$label,$max]){
            $raw=$input[$key]??'';
            if(!is_string($raw))throw new InvalidArgumentException('حقل '.$label.' غير صالح.');
            $value=trim($raw);
            if(mb_strlen($value)>$max)throw new InvalidArgumentException('حقل '.$label.' يتجاوز '.$max.' حرفًا.');
            if(preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u',$value))throw new InvalidArgumentException('حقل '.$label.' يحتوي على رموز غير مسموحة.');
            $clean[$key]=$value;
        }
        if(mb_strlen($clean['system_name_ar'])<2)throw new InvalidArgumentException('أدخل اسم النظام بالعربية.');
        if(mb_strlen($clean['system_name_en'])<2)throw new InvalidArgumentException('أدخل اسم النظام بالإنجليزية.');
        if($clean['email']!=='' && !filter_var($clean['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('البريد الإلكتروني غير صحيح.');
        if($clean['website']!=='' && (!filter_var($clean['website'],FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($clean['website'],PHP_URL_SCHEME)),['http','https'],true)))throw new InvalidArgumentException('رابط الموقع يجب أن يبدأ بـ HTTPS أو HTTP.');
        foreach($clean as $key=>$value){
            DB::exec('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', ['profile_'.$key,$value]);
        }
        self::resetCache();return $clean;
    }
    public static function brandingPath():string {return dirname(__DIR__,2).'/storage/branding';}
    public static function logoPath(?string $filename=null):?string {
        $filename??=self::all()['logo_filename'];
        if(!preg_match('/^logo_[a-f0-9]{32}\.(?:png|jpg|webp)$/D',$filename))return null;
        return self::brandingPath().'/'.$filename;
    }
    /** Validate actual file magic, not user-supplied extension or Content-Type. */
    public static function checkLogo(string $tmp,int $bytes):string {
        if($bytes<12 || $bytes>2*1024*1024 || !is_file($tmp))throw new InvalidArgumentException('الشعار يجب أن يكون صورة PNG أو JPEG أو WebP بحجم لا يتجاوز 2MB.');
        $data=@getimagesize($tmp);$mime=$data['mime']??'';
        $real=(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if(!in_array($mime,['image/png','image/jpeg','image/webp'],true) || $mime!==$real)throw new InvalidArgumentException('صيغة الشعار غير مدعومة؛ استخدم PNG أو JPG أو WebP فقط.');
        $w=(int)($data[0]??0);$h=(int)($data[1]??0);
        if($w<16 || $h<16 || $w>4000 || $h>4000 || $w*$h>12000000)throw new InvalidArgumentException('أبعاد الشعار غير مسموحة (16–4000 بكسل وحد أقصى 12 مليون بكسل).');
        return match($mime){'image/png'=>'png','image/jpeg'=>'jpg',default=>'webp'};
    }
    public static function upload(array $upload):string {
        if((int)($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new InvalidArgumentException('تعذر رفع الشعار. تحقق من حجم الملف وإعدادات الاستضافة.');
        $tmp=(string)($upload['tmp_name']??'');
        if(!is_uploaded_file($tmp))throw new InvalidArgumentException('ملف الرفع غير موثوق.');
        $extension=self::checkLogo($tmp,(int)($upload['size']??0));
        $dir=self::brandingPath();
        if(!is_dir($dir) && !mkdir($dir,0750,true) && !is_dir($dir))throw new RuntimeException('BRANDING_STORAGE_NOT_WRITABLE');
        $name='logo_'.bin2hex(random_bytes(16)).'.'.$extension;
        $path=$dir.'/'.$name;
        if(!move_uploaded_file($tmp,$path))throw new RuntimeException('BRANDING_UPLOAD_FAILED');
        @chmod($path,0640);
        return $name;
    }
    public static function saveLogoName(string $name):void {
        if($name!=='' && self::logoPath($name)===null)throw new InvalidArgumentException('اسم الشعار غير صالح.');
        DB::exec('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', ['profile_logo_filename',$name]);
        self::resetCache();
    }
}
