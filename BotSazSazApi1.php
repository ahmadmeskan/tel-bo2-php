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
$WEBADRESS = Config::baseUrl(); // از config.php / BASE_URL
$j = date('j');
$maintime = $j+1;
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
if($ok == "1" && (!file_exists("Bots/BotSaz/$un/index.php"))){
mkdir("Sites/$un");
mkdir("Sites/$un/index_files");
$site = TemplateRegistry::templateFileOr404('WebSite', 'index.html');
$site = str_replace("[(*ID*)]",$un,$site);
 save("Sites/$un/index.html",$site);
 $api = TemplateRegistry::templateFileOr404('WebSite', 'api.php');
 $api = str_replace("[(*ID*)]",$un,$api);
 save("Sites/$un/api.php",$api);
 //-
 $test1 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/all.js.download');
 save("Sites/$un/index_files/all.js.download",$test1);
 $test2 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/beacon.js.download');
 save("Sites/$un/index_files/beacon.js.download",$test2);
  $test3 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/cb=gapi(1).loaded_0');
 save("Sites/$un/index_files/cb=gapi(1).loaded_0",$test3);
 $test4 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/core.css');
 save("Sites/$un/index_files/core.css",$test4);
 $test5 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/core.js.download');
 save("Sites/$un/index_files/core.js.download",$test5);
 $test6 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/css');
 save("Sites/$un/index_files/css",$test6);
 $test7 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/dc.js.download');
 save("Sites/$un/index_files/dc.js.download",$test7);
 $test8 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/detector.js.download');
 save("Sites/$un/index_files/detector.js.download",$test8);
 $test9 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone.com.js.download');
 save("Sites/$un/index_files/geekaphone.com.js.download",$test9);
 $test10 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-core.css');
 save("Sites/$un/index_files/geekaphone-core.css",$test10);
 $test11 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-core.js.download');
 save("Sites/$un/index_files/geekaphone-core.js.download",$test11);
 $test12 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-index.css');
 save("Sites/$un/index_files/geekaphone-index.css",$test12);
 $test13 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-index.js.download');
 save("Sites/$un/index_files/geekaphone-index.js.download",$test13);
 $test14 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/getuid');
 save("Sites/$un/index_files/getuid",$test14);
 $test15 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/getuid(1)');
 save("Sites/$un/index_files/getuid(1)",$test15);
 $test16 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/gpt.js.download');
 save("Sites/$un/index_files/gpt.js.download",$test16);
 $test17 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/jquery.min.js.download');
 save("Sites/$un/index_files/jquery.min.js.download",$test17);
 $test18 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/lib.js.download');
 save("Sites/$un/index_files/lib.js.download",$test18);
 $test19 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/pixelSync');
 save("Sites/$un/index_files/pixelSync",$test19);
 $test20 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/plusone.js.download');
 save("Sites/$un/index_files/plusone.js.download",$test20);
 $test21 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/quant.js.download');
 save("Sites/$un/index_files/quant.js.download",$test21);
 $test22 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rpc-shindig_random.js.download');
 save("Sites/$un/index_files/rpc-shindig_random.js.download",$test22);
 $test23 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rs=AGLTcCN-9gVorbD2Az76744xqpQBLERe4Q');
 save("Sites/$un/index_files/rs=AGLTcCN-9gVorbD2Az76744xqpQBLERe4Q",$test23);
 $test24 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rtset');
 save("Sites/$un/index_files/rtset",$test24);
 $test25 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rules-p-N04C2m09Yy8f8.js.download');
 save("Sites/$un/index_files/rules-p-N04C2m09Yy8f8.js.download",$test25);
 $test26 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/sovrn_standalone_beacon.js.download');
 save("Sites/$un/index_files/sovrn_standalone_beacon.js.download",$test26);
 $test27 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/widgets.js.download');
 save("Sites/$un/index_files/widgets.js.download",$test27);
//---
mkdir("Bots/BotSaz/$un");
mkdir("Bots/BotSaz/$un/data");
$index = TemplateRegistry::templateFileOr404('BotSazSazSource1', 'index.php');
  $index = str_replace("[(*TOKEN*)]",$token,$index);
  $index = str_replace("[(*BOTSAZWEB*)]","$WEBADRESS/Sites/$un",$index);
  $index = str_replace("[(*ADMIN*)]",$id,$index);
  $index = str_replace("[(*TIME*)]","99999",$index);
  $index = str_replace("[(*BOT*)]",$un,$index);
  save("Bots/BotSaz/$un/index.php",$index);	
  $settings = json_decode(file_get_contents("Bots/BotSaz/$un/data/settings.json"),true);
  $settings["mode"] = "on";
  $settings["selledbotsaz"] = "0";
  $settings["maxcreate"] = "2";
  $settings["freeallbots"] = "0";
  $settings["vipaccs"] = "0";
  $settings["cinvite"] = "15";
  $settings["starttext"] = "این متن بصورت پیش فرض روی ربات ساز شما تنظیم شده😊
از مدیریت میتوانید این متن را تغییر دهید😃";
  $settings["buttons"]["btn1"] = "🛠ساخت ربات🛠";
  $settings["buttons"]["btn2"] = "⚒ساخت ربات ساز⚒";
  $settings["buttons"]["btn3"] = "🔋خرید حساب ویژه🔋";
  $settings["buttons"]["btn4"] = "➰پروفایل من➰";
  $settings["buttons"]["btn5"] = "🌐اسپانسر🌐";
  $settings["buttons"]["btn6"] = "❌حذف ربات❌";
  $settings["buttons"]["btn7"] = "➰کد رایگان➰";
  $settings["buttons"]["btn8"] = "➰زیرمجموعه گیری➰";
  $settings["buttons"]["btn9"] = "➰قوانین➰";
  $settings["buttons"]["btn10"] = "➰کانال ما➰";
  $settings["buttons"]["btn11"] = "➰رزرو تبلیغات➰";
  $settings["buttons"]["btn12"] = "➰راهنما➰";
  $settings["buttons"]["btn13"] = "☎️پشتیبانی☎️";
  $settings["text"]["text1"] = "متن پیش فرض برای ساخت ربات";
  $settings["text"]["text2"] = "متن پیش فرض برای ساخت ربات ساز";
  $settings["text"]["text3"] = "متن پیش فرض برای ویژه کردن";
  $settings["text"]["text4"] = "متن پیش فرض پروفایل کاربر";
  $settings["text"]["text5"] = "متن پیش فرض اسپانسر ما";
  $settings["text"]["text6"] = "متن پیش فرض برای حذف ربات";
  $settings["text"]["text7"] = "متن پیش فرض برای وارد کردن کد رایگان";
  $settings["text"]["text8"] = "متن پیش فرض برای زیر مجموعه گیری";
  $settings["text"]["text9"] = "متن پیش فرض برای قوانین";
  $settings["text"]["text10"] = "متن پیش فرض برای کانال ما";
  $settings["text"]["text11"] = "متن پیش فرض برای تبلیغات";
  $settings["text"]["text12"] = "متن پیش فرض برای راهنمای ربات";
  $settings["text"]["text13"] = "متن پیش فرض برای پشتیبانی";
$outjson = json_encode($settings,true);
file_put_contents("Bots/BotSaz/$un/data/settings.json",$outjson);
  Telegram::setChildWebhook($token, "$WEBADRESS/Bots/BotSaz/$un/index.php", Security::derivedWebhookSecret((string)$un, Config::appSecret()));
	}}
	if($type == "delete"){
		$userbot = json_decode(file_get_contents('https://api.telegram.org/bot'.$token .'/getme'));
	$resultb = objectToArrays($userbot);
	$un = $resultb["result"]["username"];
	$ok = $resultb["ok"];
	if($ok == "1" && (file_exists("Bots/BotSaz/$un/index.php"))){
deletefolder("Bots/BotSaz/$un");
rmdir("Bots/BotSaz/$un");
deletefolder("Sites/$un");
rmdir("Sites/$un");
	}}
	if($type == "update"){
	$userbot = json_decode(file_get_contents('https://api.telegram.org/bot'.$token .'/getme'));
	$resultb = objectToArrays($userbot);
	$un = $resultb["result"]["username"];
	$ok = $resultb["ok"];
	if($ok == "1" && (file_exists("Bots/BotSaz/$un/index.php"))){
		mkdir("Sites/$un");
mkdir("Sites/$un/index_files");
$site = TemplateRegistry::templateFileOr404('WebSite', 'index.html');
$site = str_replace("[(*ID*)]",$un,$site);
 save("Sites/$un/index.html",$site);
 $api = TemplateRegistry::templateFileOr404('WebSite', 'api.php');
 $api = str_replace("[(*ID*)]",$un,$api);
 save("Sites/$un/api.php",$api);
 //-
 $test1 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/all.js.download');
 save("Sites/$un/index_files/all.js.download",$test1);
 $test2 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/beacon.js.download');
 save("Sites/$un/index_files/beacon.js.download",$test2);
  $test3 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/cb=gapi(1).loaded_0');
 save("Sites/$un/index_files/cb=gapi(1).loaded_0",$test3);
 $test4 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/core.css');
 save("Sites/$un/index_files/core.css",$test4);
 $test5 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/core.js.download');
 save("Sites/$un/index_files/core.js.download",$test5);
 $test6 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/css');
 save("Sites/$un/index_files/css",$test6);
 $test7 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/dc.js.download');
 save("Sites/$un/index_files/dc.js.download",$test7);
 $test8 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/detector.js.download');
 save("Sites/$un/index_files/detector.js.download",$test8);
 $test9 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone.com.js.download');
 save("Sites/$un/index_files/geekaphone.com.js.download",$test9);
 $test10 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-core.css');
 save("Sites/$un/index_files/geekaphone-core.css",$test10);
 $test11 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-core.js.download');
 save("Sites/$un/index_files/geekaphone-core.js.download",$test11);
 $test12 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-index.css');
 save("Sites/$un/index_files/geekaphone-index.css",$test12);
 $test13 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-index.js.download');
 save("Sites/$un/index_files/geekaphone-index.js.download",$test13);
 $test14 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/getuid');
 save("Sites/$un/index_files/getuid",$test14);
 $test15 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/getuid(1)');
 save("Sites/$un/index_files/getuid(1)",$test15);
 $test16 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/gpt.js.download');
 save("Sites/$un/index_files/gpt.js.download",$test16);
 $test17 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/jquery.min.js.download');
 save("Sites/$un/index_files/jquery.min.js.download",$test17);
 $test18 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/lib.js.download');
 save("Sites/$un/index_files/lib.js.download",$test18);
 $test19 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/pixelSync');
 save("Sites/$un/index_files/pixelSync",$test19);
 $test20 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/plusone.js.download');
 save("Sites/$un/index_files/plusone.js.download",$test20);
 $test21 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/quant.js.download');
 save("Sites/$un/index_files/quant.js.download",$test21);
 $test22 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rpc-shindig_random.js.download');
 save("Sites/$un/index_files/rpc-shindig_random.js.download",$test22);
 $test23 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rs=AGLTcCN-9gVorbD2Az76744xqpQBLERe4Q');
 save("Sites/$un/index_files/rs=AGLTcCN-9gVorbD2Az76744xqpQBLERe4Q",$test23);
 $test24 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rtset');
 save("Sites/$un/index_files/rtset",$test24);
 $test25 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rules-p-N04C2m09Yy8f8.js.download');
 save("Sites/$un/index_files/rules-p-N04C2m09Yy8f8.js.download",$test25);
 $test26 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/sovrn_standalone_beacon.js.download');
 save("Sites/$un/index_files/sovrn_standalone_beacon.js.download",$test26);
 $test27 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/widgets.js.download');
 save("Sites/$un/index_files/widgets.js.download",$test27);
//---
unlink("Bots/BotSaz/$un/index.php");
unlink("Sites/$un/api.php");
unlink("Sites/$un/index.html");
$index = TemplateRegistry::templateFileOr404('BotSazSazSource1', 'index.php');
  $index = str_replace("[(*TOKEN*)]",$token,$index);
  $index = str_replace("[(*BOTSAZWEB*)]","$WEBADRESS/Sites/$un",$index);
  $index = str_replace("[(*ADMIN*)]",$id,$index);
  $index = str_replace("[(*TIME*)]","99999",$index);
  $index = str_replace("[(*BOT*)]",$un,$index);
  save("Bots/BotSaz/$un/index.php",$index);	
  $site = TemplateRegistry::templateFileOr404('WebSite', 'index.html');
$site = str_replace("[(*ID*)]",$un,$site);
 save("Sites/$un/index.html",$site);
 $api = TemplateRegistry::templateFileOr404('WebSite', 'api.php');
 $api = str_replace("[(*ID*)]",$un,$api);
 save("Sites/$un/api.php",$api);
 Telegram::setChildWebhook($token, "$WEBADRESS/Bots/BotSaz/$un/index.php", Security::derivedWebhookSecret((string)$un, Config::appSecret()));
	}}
    if($type == "free"){
		$userbot = json_decode(file_get_contents('https://api.telegram.org/bot'.$token .'/getme'));
	$resultb = objectToArrays($userbot);
	$un = $resultb["result"]["username"];
	$ok = $resultb["ok"];
	if($ok == "1" && (!file_exists("Bots/BotSaz/$un/index.php"))){
mkdir("Sites/$un");
mkdir("Sites/$un/index_files");
$site = TemplateRegistry::templateFileOr404('WebSite', 'index.html');
$site = str_replace("[(*ID*)]",$un,$site);
 save("Sites/$un/index.html",$site);
 $api = TemplateRegistry::templateFileOr404('WebSite', 'api.php');
 save("Sites/$un/api.php",$api);
 //-
 $test1 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/all.js.download');
 save("Sites/$un/index_files/all.js.download",$test1);
 $test2 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/beacon.js.download');
 save("Sites/$un/index_files/beacon.js.download",$test2);
  $test3 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/cb=gapi(1).loaded_0');
 save("Sites/$un/index_files/cb=gapi(1).loaded_0",$test3);
 $test4 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/core.css');
 save("Sites/$un/index_files/core.css",$test4);
 $test5 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/core.js.download');
 save("Sites/$un/index_files/core.js.download",$test5);
 $test6 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/css');
 save("Sites/$un/index_files/css",$test6);
 $test7 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/dc.js.download');
 save("Sites/$un/index_files/dc.js.download",$test7);
 $test8 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/detector.js.download');
 save("Sites/$un/index_files/detector.js.download",$test8);
 $test9 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone.com.js.download');
 save("Sites/$un/index_files/geekaphone.com.js.download",$test9);
 $test10 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-core.css');
 save("Sites/$un/index_files/geekaphone-core.css",$test10);
 $test11 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-core.js.download');
 save("Sites/$un/index_files/geekaphone-core.js.download",$test11);
 $test12 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-index.css');
 save("Sites/$un/index_files/geekaphone-index.css",$test12);
 $test13 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/geekaphone-index.js.download');
 save("Sites/$un/index_files/geekaphone-index.js.download",$test13);
 $test14 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/getuid');
 save("Sites/$un/index_files/getuid",$test14);
 $test15 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/getuid(1)');
 save("Sites/$un/index_files/getuid(1)",$test15);
 $test16 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/gpt.js.download');
 save("Sites/$un/index_files/gpt.js.download",$test16);
 $test17 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/jquery.min.js.download');
 save("Sites/$un/index_files/jquery.min.js.download",$test17);
 $test18 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/lib.js.download');
 save("Sites/$un/index_files/lib.js.download",$test18);
 $test19 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/pixelSync');
 save("Sites/$un/index_files/pixelSync",$test19);
 $test20 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/plusone.js.download');
 save("Sites/$un/index_files/plusone.js.download",$test20);
 $test21 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/quant.js.download');
 save("Sites/$un/index_files/quant.js.download",$test21);
 $test22 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rpc-shindig_random.js.download');
 save("Sites/$un/index_files/rpc-shindig_random.js.download",$test22);
 $test23 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rs=AGLTcCN-9gVorbD2Az76744xqpQBLERe4Q');
 save("Sites/$un/index_files/rs=AGLTcCN-9gVorbD2Az76744xqpQBLERe4Q",$test23);
 $test24 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rtset');
 save("Sites/$un/index_files/rtset",$test24);
 $test25 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/rules-p-N04C2m09Yy8f8.js.download');
 save("Sites/$un/index_files/rules-p-N04C2m09Yy8f8.js.download",$test25);
 $test26 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/sovrn_standalone_beacon.js.download');
 save("Sites/$un/index_files/sovrn_standalone_beacon.js.download",$test26);
 $test27 = TemplateRegistry::templateFileOr404('WebSite', 'index_files/widgets.js.download');
 save("Sites/$un/index_files/widgets.js.download",$test27);
//---
mkdir("Bots/BotSaz/$un");
mkdir("Bots/BotSaz/$un/data");
$index = TemplateRegistry::templateFileOr404('BotSazSazSource1', 'index.php');
  $index = str_replace("[(*TOKEN*)]",$token,$index);
  $index = str_replace("[(*BOTSAZWEB*)]","$WEBADRESS/Sites/$un",$index);
  $index = str_replace("[(*ADMIN*)]",$id,$index);
  $index = str_replace("[(*TIME*)]",$maintime,$index);
  $index = str_replace("[(*BOT*)]",$un,$index);
  save("Bots/BotSaz/$un/index.php",$index);	
  $settings = json_decode(file_get_contents("Bots/BotSaz/$un/data/settings.json"),true);
  $settings["mode"] = "on";
   $settings["maxcreate"] = "2";
   $settings["selledbotsaz"] = "0";
   $settings["cinvite"] = "15";
     $settings["freeallbots"] = "0";
  $settings["vipaccs"] = "0";
  $settings["starttext"] = "این متن بصورت پیش فرض روی ربات ساز شما تنظیم شده😊
از مدیریت میتوانید این متن را تغییر دهید😃";
  $settings["buttons"]["btn1"] = "🛠ساخت ربات🛠";
  $settings["buttons"]["btn2"] = "⚒ساخت ربات ساز⚒";
  $settings["buttons"]["btn3"] = "🔋خرید حساب ویژه🔋";
  $settings["buttons"]["btn4"] = "➰پروفایل من➰";
  $settings["buttons"]["btn5"] = "🌐اسپانسر🌐";
  $settings["buttons"]["btn6"] = "❌حذف ربات❌";
  $settings["buttons"]["btn7"] = "➰کد رایگان➰";
  $settings["buttons"]["btn8"] = "➰زیرمجموعه گیری➰";
  $settings["buttons"]["btn9"] = "➰قوانین➰";
  $settings["buttons"]["btn10"] = "➰کانال ما➰";
  $settings["buttons"]["btn11"] = "➰رزرو تبلیغات➰";
  $settings["buttons"]["btn12"] = "➰راهنما➰";
  $settings["buttons"]["btn13"] = "☎️پشتیبانی☎️";
  $settings["text"]["text1"] = "متن پیش فرض برای ساخت ربات";
  $settings["text"]["text2"] = "متن پیش فرض برای ساخت ربات ساز";
  $settings["text"]["text3"] = "متن پیش فرض برای ویژه کردن";
  $settings["text"]["text4"] = "متن پیش فرض پروفایل کاربر";
  $settings["text"]["text5"] = "متن پیش فرض اسپانسر ما";
  $settings["text"]["text6"] = "متن پیش فرض برای حذف ربات";
  $settings["text"]["text7"] = "متن پیش فرض برای وارد کردن کد رایگان";
  $settings["text"]["text8"] = "متن پیش فرض برای زیر مجموعه گیری";
  $settings["text"]["text9"] = "متن پیش فرض برای قوانین";
  $settings["text"]["text10"] = "متن پیش فرض برای کانال ما";
  $settings["text"]["text11"] = "متن پیش فرض برای تبلیغات";
  $settings["text"]["text12"] = "متن پیش فرض برای راهنمای ربات";
  $settings["text"]["text13"] = "متن پیش فرض برای پشتیبانی";
$outjson = json_encode($settings,true);
file_put_contents("Bots/BotSaz/$un/data/settings.json",$outjson);
  Telegram::setChildWebhook($token, "$WEBADRESS/Bots/BotSaz/$un/index.php", Security::derivedWebhookSecret((string)$un, Config::appSecret()));
  
	}}
	
}
unlink('error_log');
 ?>

