<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap/session.php';
if(isset($_GET['lang'])&&in_array($_GET['lang'],['ar','en'],true))$_SESSION['lang']=$_GET['lang'];
$lang=$_SESSION['lang']??'ar';
$translations=require dirname(__DIR__,2).'/resources/lang/'.$lang.'.php';
function t(string $key):string{global $translations;return $translations[$key]??$key;}
function e(string $value):string{return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
