<div class="page-header"><div><div class="section-kicker">SYSTEM ADMINISTRATION</div><h1>إعدادات النظام</h1><p class="muted">بيانات المنشأة والهوية البصرية وبيانات التواصل وأسعار التقييم. التعديل متاح للمدير فقط.</p></div><div class="header-actions"><a class="btn outline" href="<?=h(url('reports'))?>">عرض التقارير</a></div></div>
<div class="settings-jump"><a href="#identity">بيانات النظام</a><a href="#branding">الشعار والهوية</a><a href="#contact">التواصل والعناوين</a><a href="#price-api">ربط API</a><a href="#rates">أسعار التقييم</a><a href="#rate-history">سجل الأسعار</a></div>
<div class="content-grid">
<section class="panel span-8" id="identity">
 <div class="panel-head"><div><h2>الهوية وبيانات المنشأة</h2><p class="muted">تظهر بيانات النظام في القوائم والتقارير المطبوعة.</p></div><span class="count-pill">SYSTEM PROFILE</span></div>
 <form action="<?=h(url('settings/profile'))?>" method="post" class="form-stack">
 <input type="hidden" name="_csrf" value="<?=h(\App\Core\Util::csrf())?>">
 <div class="form-grid">
 <label>اسم النظام بالعربية <span class="required">*</span><input name="system_name_ar" maxlength="150" required value="<?=h($profile['system_name_ar'])?>" autocomplete="organization"></label>
 <label>اسم النظام بالإنجليزية <span class="required">*</span><input name="system_name_en" maxlength="150" dir="ltr" required value="<?=h($profile['system_name_en'])?>"></label>
 <label>الاسم التجاري<input name="trade_name" maxlength="150" value="<?=h($profile['trade_name'])?>"></label>
 <label>طبيعة النشاط<input name="business_activity" maxlength="150" value="<?=h($profile['business_activity'])?>" placeholder="تجارة ذهب وفضة"></label>
 <label>اسم المالك / المسؤول<input name="owner_name" maxlength="150" value="<?=h($profile['owner_name'])?>"></label>
 <label>السجل التجاري<input name="commercial_register" maxlength="80" value="<?=h($profile['commercial_register'])?>"></label>
 <label>الرقم الضريبي<input name="tax_number" maxlength="80" value="<?=h($profile['tax_number'])?>"></label>
 <label>وصف النظام<input name="system_description" maxlength="240" value="<?=h($profile['system_description'])?>"></label>
 </div>
 <hr class="soft-line" id="contact">
 <h2>بيانات الاتصال والعنوان</h2>
 <div class="form-grid">
 <label>هاتف المنشأة<input name="phone" type="tel" maxlength="60" value="<?=h($profile['phone'])?>"></label>
 <label>رقم الهاتف المحمول<input name="mobile" type="tel" maxlength="60" value="<?=h($profile['mobile'])?>"></label>
 <label>واتساب<input name="whatsapp" type="tel" maxlength="60" value="<?=h($profile['whatsapp'])?>"></label>
 <label>البريد الإلكتروني<input name="email" type="email" dir="ltr" maxlength="190" value="<?=h($profile['email'])?>"></label>
 <label class="span-two">الموقع الإلكتروني<input name="website" type="url" dir="ltr" maxlength="220" placeholder="https://example.com" value="<?=h($profile['website'])?>"></label>
 <label class="span-two">العنوان بالتفصيل<input name="address" maxlength="240" value="<?=h($profile['address'])?>"></label>
 <label>المدينة<input name="city" maxlength="100" value="<?=h($profile['city'])?>"></label>
 <label>المحافظة<input name="governorate" maxlength="100" value="<?=h($profile['governorate'])?>"></label>
 <label>الدولة<input name="country" maxlength="100" value="<?=h($profile['country'])?>"></label>
 <label class="span-two">عبارة تذييل التقارير<input name="report_footer" maxlength="240" value="<?=h($profile['report_footer'])?>"></label>
 </div>
 <div class="form-actions"><button type="submit" class="btn primary">حفظ جميع بيانات النظام</button><span class="help-text">يتم تسجيل التغييرات في Audit Log.</span></div>
 </form>
</section>
<section class="panel span-4" id="branding">
 <div class="panel-head"><div><h2>شعار المنشأة</h2><p class="muted">يظهر في القائمة وصفحة الدخول والتقارير.</p></div></div>
 <div class="logo-preview"><?php if($profile['logo_filename']!==''):?><img src="<?=h(url('brand/logo?v='.substr(hash('sha256',$profile['logo_filename']),0,12)))?>" alt="شعار <?=h($profile['system_name_ar'])?>"><?php else:?><span>EB</span><small>لم يتم رفع شعار بعد</small><?php endif;?></div>
 <form method="post" action="<?=h(url('settings/logo'))?>" enctype="multipart/form-data" class="form-stack">
 <input type="hidden" name="_csrf" value="<?=h(\App\Core\Util::csrf())?>">
 <label>ارفع شعارًا جديدًا<input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required><small class="help-text">PNG / JPEG / WebP — بحد أقصى 2MB؛ مقاس 16–4000px.</small></label>
 <button type="submit" class="btn primary">رفع وتحديث الشعار</button>
 </form>
 <?php if($profile['logo_filename']!==''):?><form method="post" action="<?=h(url('settings/logo'))?>" class="logo-remove-form"><input type="hidden" name="_csrf" value="<?=h(\App\Core\Util::csrf())?>"><input type="hidden" name="remove_logo" value="1"><button type="submit" class="btn danger-outline" data-confirm="هل تريد حذف شعار المنشأة؟">إزالة الشعار الحالي</button></form><?php endif; ?>
 <div class="help-box">يُحفظ الشعار داخل مجلد محمي ولا يمكن رفع SVG أو PHP أو أي ملفات تنفيذية.</div>
</section>
<section class="panel span-12" id="price-api"><div class="panel-head"><div><h2>التحديث التلقائي للأسعار</h2><p class="muted">مصدر أسعار التقييم والهيدر، لا يغير القيود أو الأوزان السابقة.</p></div></div>
<form method="post" action="<?=h(url('settings/price-api'))?>" class="form-stack"><input type="hidden" name="_csrf" value="<?=h(\App\Core\Util::csrf())?>">
<div class="form-grid"><label>حالة الخدمة<select name="enabled"><option value="1" <?=$priceApi['enabled']==='1'?'selected':''?>>تفعيل</option><option value="0" <?=$priceApi['enabled']==='0'?'selected':''?>>إيقاف</option></select></label>
<label>الفترة بين التحديثات<select name="interval"><?php foreach([60,120,300,600,900] as $sec):?><option value="<?=$sec?>" <?=(int)$priceApi['interval']===$sec?'selected':''?>><?=$sec/60?> دقيقة</option><?php endforeach;?></select></label>
<label class="span-two">رابط API (HTTPS)<input type="url" dir="ltr" name="api_url" maxlength="255" required value="<?=h($priceApi['url'])?>"></label>
<label>مؤشر تسعير المعادن<select name="metric"><?php foreach(['average_buy'=>'متوسط الشراء','average_sell'=>'متوسط البيع','highest_sell'=>'أعلى بيع'] as $key=>$label):?><option value="<?=h($key)?>" <?=$priceApi['metric']===$key?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></label><label>الدولار<input readonly value="متوسط السعر الرسمي (USD / EGP)"></label></div>
<div class="header-actions"><button class="btn primary" type="submit">حفظ إعدادات الخدمة</button><button class="btn" type="button" id="price-refresh-now" data-enabled="<?=h($priceApi['enabled'])?>" <?=$priceApi['enabled']!=='1'?'disabled':''?>>تحديث الآن</button></div>
<p class="help-text" id="price-refresh-result" role="status">آخر محاولة: <?=(int)$priceApi['attempt']>0?h(date('Y-m-d H:i:s',(int)$priceApi['attempt'])):'لم يتم الاتصال بعد'?> · عند انقطاع المصدر يحتفظ النظام بآخر سعر صالح لكل أصل.</p></form>
<div class="help-box">التحديث يعمل أثناء فتح النظام، ويمكن تشغيل Cron كل دقيقة للاستمرار عند إغلاق المتصفح. أوقف الخدمة لاستخدام الأسعار اليدوية دون استبدال تلقائي. الرابط البديل يجب أن يعيد نفس بنية JSON وبنفس وحدات القياس.</div></section>
<section class="panel span-6" id="rates"><div class="panel-head"><div><h2>أسعار التحويل الحالية</h2><p class="muted">مرجعية للتقييم فقط؛ لا تغيّر تاريخ الحركات أو الأوزان. عند تفعيل API قد يحل السعر التلقائي محل اليدوي.</p></div></div>
<form method="post" action="<?=h(url('settings'))?>" class="form-stack"><input name="_csrf" type="hidden" value="<?=h(\App\Core\Util::csrf())?>"><label>جرام الذهب عيار 21 — جنيه<input type="number" name="gold21" step="0.0001" min="0.0001" required value="<?=h($rates['gold21'])?>"></label><label>جرام الفضة 999 — جنيه<input type="number" name="silver999" step="0.0001" min="0.0001" required value="<?=h($rates['silver999'])?>"></label><label>سعر الدولار — جنيه<input type="number" name="usd_egp" step="0.0001" min="0.0001" required value="<?=h($rates['usd_egp'])?>"></label><button class="btn primary" type="submit">تحديث أسعار التحويل</button></form></section>
<section class="panel span-6"><div class="panel-head"><h2>أسعار الذهب المشتقة</h2></div><p class="muted">الحسابات تتم على أساس مكافئ عيار 21 دون مصنعية.</p><div class="karat-list"><?php foreach([24,22,21,18,14] as $k):?><div class="karat-line"><span>جرام ذهب عيار <?=$k?></span><strong><?= $rates['gold21']>0?fmt($rates['gold21']*$k/21):'—' ?> جنيه</strong></div><?php endforeach;?></div></section>
<section class="panel span-12" id="rate-history"><div class="panel-head"><h2>سجل تغييرات الأسعار</h2><span class="count-pill">آخر 20 تحديث</span></div><div class="table-wrap"><table><thead><tr><th>التاريخ</th><th>الذهب ع21</th><th>الفضة</th><th>الدولار</th><th>المستخدم</th></tr></thead><tbody><?php foreach($history as $r):?><tr><td><?=h($r['created_at'])?></td><td class="num"><?=fmt($r['gold21'],4)?></td><td class="num"><?=fmt($r['silver999'],4)?></td><td class="num"><?=fmt($r['usd_egp'],4)?></td><td><?=h($r['actor']?:'تحديث آلي / استيراد')?></td></tr><?php endforeach;?><?php if(!$history):?><tr><td colspan="5" class="empty-cell">لا يوجد سجل أسعار حتى الآن.</td></tr><?php endif;?></tbody></table></div></section>
</div>
