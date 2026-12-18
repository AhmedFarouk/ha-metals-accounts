<?php
$priceSnapshot=\App\Services\PriceSync::snapshot();
$priceLabels=['gold21'=>['ذهب عيار 21','Gold 21K'],'silver999'=>['فضة 999','Silver 999'],'usd_egp'=>['الدولار الرسمي','Official USD']];
$priceStates=['live'=>['حديث','Live'],'degraded'=>['متأخر جزئيًا','Delayed'],'stale'=>['سعر سابق','Stale'],'manual'=>['يدوي','Manual'],'retained'=>['آخر سعر محفوظ','Retained'],'saved'=>['محفوظ','Saved']];
$priceStatuses=['ok'=>['متصل','Connected'],'partial'=>['تحديث جزئي','Partial update'],'unavailable'=>['الأسعار غير متاحة','Prices unavailable'],'pending'=>['بانتظار التحديث','Pending'],'curl_missing'=>['امتداد cURL غير مفعّل','cURL missing']];
$li=$lang==='en'?1:0;
?>
<section class="header-prices" id="header-prices" data-endpoint="<?=h(url('prices/refresh'))?>" data-csrf="<?=h(\App\Core\Util::csrf())?>" data-interval="<?=h($priceSnapshot['interval'])?>" aria-label="<?= $li?'Reference prices':'الأسعار المرجعية' ?>">
<div class="header-prices-meta"><strong><?=$li?'Reference prices':'الأسعار المرجعية'?></strong><small id="price-feed-status"><?=h(!$priceSnapshot['enabled']?($li?'Manual mode':'التحديث الآلي متوقف'):($priceStatuses[$priceSnapshot['status']][$li]??($li?'Connection error':'تعذر الاتصال بالمصدر')))?></small></div>
<?php foreach($priceLabels as $key=>$label):$item=$priceSnapshot['items'][$key];?>
<div class="header-price-item price-<?=h($key)?>" data-price-key="<?=h($key)?>"><span class="header-price-label"><?=h($label[$li])?></span><strong class="header-price-value" dir="ltr"><?= $item['value']===null?'—':fmt($item['value'],4) ?> <small>EGP</small></strong><small class="header-price-state" title="<?=h($item['updated']??'')?>"><?=h($item['value']===null?($li?'Unavailable':'غير متاح'):($priceStates[$item['state']][$li]??$priceStates['saved'][$li]))?><?= $item['updated']!==null?' · '.h(substr($item['updated'],11,5)):'' ?></small></div>
<?php endforeach;?>
</section>
