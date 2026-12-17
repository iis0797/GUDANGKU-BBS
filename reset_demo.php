<?php
declare(strict_types=1);
require __DIR__.'/config.php';
header('Content-Type: application/json; charset=utf-8');
if(!loggedIn()||!DEMO_MODE||DB_NAME!=='gudangku_staging'||$_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(403);echo '{"error":"Reset hanya untuk staging yang sudah login"}';exit;}
$p=db();$p->beginTransaction();
try{
 $p->exec('DELETE FROM detail_pengeluaran');$p->exec('DELETE FROM pengeluaran');$p->exec('DELETE FROM bahan_baku');
 $sql=file_get_contents(__DIR__.'/database.sql');$pos=strpos($sql,'INSERT IGNORE INTO bahan_baku');$p->exec(substr($sql,$pos));$p->commit();echo '{"ok":true}';
}catch(Throwable $e){$p->rollBack();http_response_code(500);echo json_encode(['error'=>'Reset gagal; pastikan database.sql telah diimpor.']);}
