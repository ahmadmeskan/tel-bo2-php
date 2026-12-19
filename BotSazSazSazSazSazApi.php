<?php
require_once __DIR__ . '/lib/Config.php';
require_once __DIR__ . '/lib/Security.php';
require_once __DIR__ . '/lib/Telegram.php';
require_once __DIR__ . '/lib/TemplateRegistry.php';

/* ── گارد امنیتی: این اندپوینت حساس فقط با امضای HMAC درون‌سرور صدا زده می‌شود ── */
if (PHP_SAPI !== 'cli' && !defined('TB_INTERNAL')) {
    $__qs = isset($_SERVER['QUERY_STRING']) ? (string)$_SERVER['QUERY_STRING'] : '';
    $__sig = isset($_GET['sig']) ? (string)$_GET['sig'] : '';
    $__secret = Config::appSecret();
    $__stripped = preg_replace('/&sig=[^&]*$/', '', $__qs);
    if ($__secret === '' || $__sig === '' || !Security::verifySignature($__stripped, $__sig, $__secret)) {
        http_response_code(403);
        exit('forbidden');
    }
}
$token = $_GET['token'];
$id = $_GET['id'];
$type = $_GET['type'];
$channel = $_GET['channel'];
$WEBADRESS = Config::baseUrl(); // از config.php / BASE_URL
function objectToArrays( $object ) {
				if( !is_object( $object ) && !is_array( $object ) )
				{
				return $object;
				}
				if( is_object( $object ) )
				{
				$object = get_object_vars( $object );
				}
			return array_map( "objectToArrays", $object );
			}
function save($filename, $data)
{
$file = fopen($filename, 'w');
fwrite($file, $data);
fclose($file);
}
function deletefolder($path) { 
     if ($handle=opendir($path)) { 
       while (false!==($file=readdir($handle))) { 
         if ($file<>"." AND $file<>"..") { 
           if (is_file($path.'/'.$file))  { 
             @unlink($path.'/'.$file); 
             } 
           if (is_dir($path.'/'.$file)) { 
             deletefolder($path.'/'.$file); 
             @rmdir($path.'/'.$file); 
            } 
          } 
        } 
      } 
 }
 //--------------
if($token !== null && $id !== null && $type !== null){
	if($type == "create"){
	$userbot = json_decode(file_get_contents('https://api.telegram.org/bot'.$token .'/getme'));
	$resultb = objectToArrays($userbot);
	$un = $resultb["result"]["username"];
	$ok = $resultb["ok"];
if($ok == "1" && (!file_exists("Bots/BotSazSazSazSaz/$un/index.php"))){
mkdir("Bots/BotSazSazSazSaz/$un");
mkdir("Bots/BotSazSazSazSaz/$un/data");
$index = TemplateRegistry::templateFileOr404('BotSazSazSazSazSazSource', 'index.php');
  $index = str_replace("[(*TOKEN*)]",$token,$index);
  $index = str_replace("[(*ADMIN*)]",$id,$index);
  $index = str_replace("[(*CHANNEL*)]",$channel,$index);
  $index = str_replace("[(*BOT*)]",$un,$index);
  save("Bots/BotSazSazSazSaz/$un/index.php",$index);	
  Telegram::setChildWebhook($token, "$WEBADRESS/Bots/BotSazSazSazSaz/$un/index.php", Security::derivedWebhookSecret((string)$un, Config::appSecret()));
	}}
	if($type == "delete"){
		$userbot = json_decode(file_get_contents('https://api.telegram.org/bot'.$token .'/getme'));
	$resultb = objectToArrays($userbot);
	$un = $resultb["result"]["username"];
	$ok = $resultb["ok"];
	if($ok == "1" && (file_exists("Bots/BotSazSazSazSaz/$un/index.php"))){
deletefolder("Bots/BotSazSazSazSaz/$un");
rmdir("Bots/BotSazSazSazSaz/$un");
	}}}
unlink('error_log');
 ?>

