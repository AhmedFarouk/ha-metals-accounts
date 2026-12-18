<?php
declare(strict_types=1);
namespace App\Core;
final class I18n {
 private static array $dict=[
 'dashboard'=>['لوحة التحكم','Dashboard'], 'customers'=>['العملاء','Customers'], 'entries'=>['القيود والحركات','Transactions'],
 'reports'=>['التقارير','Reports'],'settings'=>['الأسعار والإعدادات','Rates & settings'],'users'=>['المستخدمون','Users'],'audit'=>['سجل التدقيق','Audit log'],
 'logout'=>['تسجيل الخروج','Sign out'],'search'=>['بحث','Search'],'new_customer'=>['إضافة عميل','New customer'],
 'new_entry'=>['إضافة حركة','New transaction'],'gold'=>['الذهب عيار 21','Gold 21K'],'silver'=>['الفضة','Silver'],
 'cash'=>['النقدية','Cash'],'account'=>['الحساب','Account'],'actions'=>['الإجراءات','Actions'],'date'=>['التاريخ','Date'],
 'description'=>['البيان','Description'],'name'=>['الاسم','Name'],'phone'=>['الهاتف','Phone'], 'save'=>['حفظ','Save'],
 'cancel'=>['إلغاء','Cancel'],'total'=>['الإجمالي','Total'],'login'=>['تسجيل الدخول','Sign in'],
 'welcome'=>['ملخص الحسابات','Accounts overview'],'all'=>['الكل','All'],'filter'=>['تصفية','Filter'],
 'balance'=>['الرصيد','Balance'],'status'=>['الحالة','Status'],'active'=>['نشط','Active'],
 'archived'=>['مؤرشف','Archived'],'details'=>['التفاصيل','Details'],'print'=>['طباعة','Print'],
 'export'=>['تصدير CSV','Export CSV'],'empty'=>['لا توجد بيانات مطابقة','No matching records'],
 'gold_unit'=>['جرام عيار 21','grams 21K'],'silver_unit'=>['جرام فضة','silver grams'],
 'cash_unit'=>['جنيه مصري','EGP'],'currency'=>['جنيه','EGP'],'edit'=>['تعديل','Edit']
 ];
 public static function lang():string{return ($_SESSION['lang']??'ar')==='en'?'en':'ar';}
 public static function t(string $key):string {return self::$dict[$key][self::lang()==='en'?1:0]??$key;}
}
