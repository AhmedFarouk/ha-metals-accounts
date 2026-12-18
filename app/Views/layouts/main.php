<?php
use App\Core\{Auth,I18n,Util};
use App\Models\SystemSettings;
$loggedIn=Auth::user()!==null;$lang=I18n::lang();$dir=$lang==='ar'?'rtl':'ltr';$theme=($_SESSION['theme']??'light')==='dark'?'dark':'light';
$uri=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)??'/';
$system=SystemSettings::all();$systemName=$lang==='en'?$system['system_name_en']:$system['system_name_ar'];
?>
<!doctype html>
<html lang="<?=h($lang)?>" dir="<?=h($dir)?>" data-theme="<?=h($theme)?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark"><meta name="robots" content="noindex,nofollow,noarchive">
<title><?=h($title??'الحسابات')?> | <?=h($systemName)?></title>
<link rel="stylesheet" href="<?=h(url('assets/app.css?v=1.5.0'))?>">
</head>
<body>
<?php if($loggedIn): ?>
<div class="app-shell">
<input id="nav-open" class="nav-checkbox" type="checkbox" aria-label="قائمة التنقل">
<label for="nav-open" class="nav-shade"></label>
<aside class="sidebar">
<a class="brand" href="<?=h(url('dashboard'))?>"><?php if($system['logo_filename']!==''):?><img class="brand-logo" src="<?=h(url('brand/logo?v='.substr(hash('sha256',$system['logo_filename']),0,12)))?>" alt="<?=h($systemName)?>"><?php else:?><span class="brand-icon">EB</span><?php endif;?><span><strong><?=h($systemName)?></strong><small><?=h($system['system_description'])?></small></span></a>
<div class="nav-heading">WORKSPACE / النظام</div>
<nav class="nav-list" aria-label="التنقل الرئيسي">
<?php foreach([['dashboard','layout-dashboard','dashboard'],['customers','users-round','customers'],['entries','receipt-text','entries'],['reports','chart-no-axes-combined','reports']] as [$key,$unused,$label]): ?>
<a class="nav-item <?=str_contains($uri,'/'.$key)?'selected':''?>" href="<?=h(url($key))?>"><span class="nav-symbol"><?=['dashboard'=>'◫','customers'=>'♧','entries'=>'⇄','reports'=>'▥'][$key]?></span><?=h(t($label))?></a>
<?php endforeach; ?>
<?php if(Auth::can('admin')): ?>
<div class="nav-heading minor">الإدارة / ADMIN</div>
<?php foreach(['settings'=>'⚙','users'=>'♙','audit'=>'☷'] as $key=>$symbol): ?><a class="nav-item <?=str_contains($uri,'/'.$key)?'selected':''?>" href="<?=h(url($key))?>"><span class="nav-symbol"><?=$symbol?></span><?=h(t($key))?></a><?php endforeach; ?>
<?php endif; ?>
</nav>
<div class="side-bottom"><span class="online-dot"></span> نظام حسابات مستقل <small>Gold • Silver • Cash</small></div>
</aside>
<div class="work-area">
<header class="topbar">
<div class="top-start"><label class="hamburger" for="nav-open" aria-label="فتح القائمة">☰</label><span class="breadcrumb">HA / <strong><?=h($title??'الحسابات')?></strong></span></div>
<div class="top-actions">
<form action="<?=h(url('preferences'))?>" method="post" class="inline-form"><input type="hidden" name="_csrf" value="<?=h(Util::csrf())?>"><input type="hidden" name="return_to" value="<?=h($_SERVER['REQUEST_URI']??url('dashboard'))?>"><input type="hidden" name="mode" value="<?=h($theme==='dark'?'light':'dark')?>"><button title="Theme" class="icon-btn" type="submit"><?= $theme==='dark'?'☀':'☾' ?></button></form>

<a class="user-chip" href="<?=h(url('profile'))?>" title="الملف الشخصي وتغيير كلمة المرور"><span class="avatar"><?=h(mb_substr(Auth::user()['name'],0,1))?></span><span class="user-text"><strong><?=h(Auth::user()['name'])?></strong><small><?=h(Auth::user()['role'])?></small></span></a>
<form action="<?=h(url('logout'))?>" method="post" class="inline-form"><input type="hidden" name="_csrf" value="<?=h(Util::csrf())?>"><button class="icon-btn" title="<?=h(t('logout'))?>" type="submit">↪</button></form>
</div>
</header>
<?php require __DIR__.'/price_header.php'; ?>
<main class="page">
<?php if($flash): ?><div role="alert" class="alert <?=h($flash['type'])?>"><span><?=($flash['type']==='success'?'✓':'!')?></span> <?=h($flash['message'])?></div><?php endif; ?>
<?php require $currentView; ?>
</main>
<footer class="footer"><span><?=h($systemName)?> · <?=h($system['phone']!==''?$system['phone']:'Gold • Silver • Cash')?></span><span>Native PHP MVC · <?=date('Y')?></span></footer>
</div></div>
<?php else: ?>
<div class="auth-shell"><?php if($flash): ?><div role="alert" class="alert <?=h($flash['type'])?>"><?=h($flash['message'])?></div><?php endif; ?><?php require $currentView; ?></div>
<?php endif; ?>
<script src="<?=h(url('assets/app.js?v=1.5.0'))?>" defer></script>
</body></html>
