<?php
declare(strict_types=1);
use App\Core\{Util,I18n,Auth};
function h(mixed $x):string{return Util::h($x);}
function url(string $p=''):string{return Util::url($p);}
function t(string $k):string{return I18n::t($k);}
function fmt(mixed $n,int $digits=2):string{return Util::money($n,$digits);}
function signed(mixed $n,int $digits=2):string{$f=(float)$n;return ($f>0?'+':'').fmt($f,$digits);}
function tone(mixed $n):string {return (float)$n<0?'minus':((float)$n>0?'plus':'neutral');}
function paginate(int $count,int $page,int $size,string $path,array $filters=[]):void {
 $pages=(int)ceil($count/$size);if($pages<=1)return;
 echo '<nav class="pager" aria-label="Pagination">';
 $start=max(1,$page-2);$end=min($pages,$page+2);
 if($page>1)echo '<a href="'.h(url($path.'?'.http_build_query(array_merge($filters,['page'=>$page-1])))).'">السابق</a>';
 for($i=$start;$i<=$end;$i++)echo '<a class="'.($i===$page?'current':'').'" href="'.h(url($path.'?'.http_build_query(array_merge($filters,['page'=>$i])))).'">'.$i.'</a>';
 if($page<$pages)echo '<a href="'.h(url($path.'?'.http_build_query(array_merge($filters,['page'=>$page+1])))).'">التالي</a>';
 echo '</nav>';
}
