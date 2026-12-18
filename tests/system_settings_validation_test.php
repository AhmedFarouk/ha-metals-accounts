<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Models\SystemSettings;
$bad=[
 ['system_name_ar'=>'','system_name_en'=>'Valid'],
 ['system_name_ar'=>'اسم النظام','system_name_en'=>'Valid','email'=>'not-email'],
 ['system_name_ar'=>'اسم النظام','system_name_en'=>'Valid','website'=>'javascript:alert(1)'],
 ['system_name_ar'=>'اسم النظام','system_name_en'=>'Valid','system_description'=>str_repeat('a',241)],
];
foreach($bad as $case){
 try{SystemSettings::save($case);throw new RuntimeException('Invalid company profile accepted');}
 catch(InvalidArgumentException $expected){}
}
$tmp=tempnam(sys_get_temp_dir(),'elbiady_img');file_put_contents($tmp,'<?php echo "execute";');
try{SystemSettings::checkLogo($tmp,filesize($tmp));throw new RuntimeException('Invalid uploaded content accepted');}
catch(InvalidArgumentException $expected){}finally{@unlink($tmp);}
assert(SystemSettings::logoPath('../../.env')===null);
assert(SystemSettings::logoPath('logo_'.str_repeat('a',32).'.jpg')!==null);
echo "System profile validation and upload rejection: PASS\n";
