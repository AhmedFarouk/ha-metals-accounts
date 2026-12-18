<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\DatabaseCharset;
$expect = [
 ['latin1_swedish_ci',3,'convert'],
 ['utf8mb4_unicode_ci',1,'convert'],
 ['latin1_swedish_ci',0,'default'],
 ['utf8mb4_0900_ai_ci',0,'default'],
 ['utf8mb4_unicode_ci',0,'none'],
];
foreach($expect as [$tableCollation,$badColumns,$action]) {
 if(DatabaseCharset::conversionRequired($tableCollation,$badColumns)!==$action)
  throw new RuntimeException('Unexpected charset migration decision');
}
$schema=file_get_contents(dirname(__DIR__).'/database/schema.sql');
if(substr_count($schema,'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;')!==7)
 throw new RuntimeException('Not all CREATE TABLE statements specify utf8mb4');
$installer=file_get_contents(dirname(__DIR__).'/app/Core/DeploymentInstaller.php');
if(strpos($installer,"self::\$phase='charset_migration'") >= strpos($installer,"self::\$phase='admin_user'"))
 throw new RuntimeException('Admin creation must follow charset migration');
echo "Charset migration plan, explicit schema collation, installer ordering: PASS\n";
